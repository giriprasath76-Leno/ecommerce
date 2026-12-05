<?php

namespace App\Services\Operations;

use App\Models\NotificationOutbox;
use App\Models\Order;
use App\Models\SupportTicket;
use App\Models\User;
use App\Services\Commerce\CommerceException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class SupportAndNotificationService
{
    public function __construct(private OperationsAuditService $audit) {}

    /** @param array<string, mixed> $input */
    public function createTicket(array $input, ?User $user = null): SupportTicket
    {
        $order = null;
        if (! empty($input['order_number'])) {
            $order = Order::query()->where('order_number', trim((string) $input['order_number']))->first();
            if ($order !== null && $user !== null && $order->user_id !== null && $order->user_id !== $user->id) {
                $order = null;
            }
        }

        $ticket = SupportTicket::create([
            'reference' => 'SUP-'.now()->utc()->format('Ymd').'-'.Str::upper(Str::random(6)),
            'user_id' => $user?->id,
            'order_id' => $order?->id,
            'type' => $input['type'] ?? 'inquiry',
            'customer_name' => trim((string) $input['customer_name']),
            'customer_email' => Str::lower(trim((string) $input['customer_email'])),
            'customer_phone' => isset($input['customer_phone']) && trim((string) $input['customer_phone']) !== '' ? trim((string) $input['customer_phone']) : null,
            'subject' => trim((string) $input['subject']),
            'message' => trim((string) $input['message']),
            'status' => 'open',
        ]);

        $this->enqueueNotification(
            eventKey: 'support-ticket-created:'.$ticket->id,
            channel: 'email',
            template: 'support_acknowledgement',
            recipient: $ticket->customer_email,
            payload: ['reference' => $ticket->reference, 'type' => $ticket->type, 'subject' => $ticket->subject],
            supportTicket: $ticket,
        );

        return $ticket;
    }

    public function updateTicket(SupportTicket $ticket, array $input, User $actor, string $reason): SupportTicket
    {
        return DB::transaction(function () use ($ticket, $input, $actor, $reason): SupportTicket {
            $locked = SupportTicket::query()->lockForUpdate()->findOrFail($ticket->id);
            $before = ['status' => $locked->status, 'assigned_to' => $locked->assigned_to];
            if (isset($input['status'])) {
                $locked->status = $input['status'];
            }
            if (array_key_exists('assigned_to', $input)) {
                $locked->assigned_to = $input['assigned_to'];
            }
            $locked->save();

            $this->audit->record(
                $actor,
                'support_ticket_updated',
                'support_ticket',
                $locked->id,
                $before,
                ['status' => $locked->status, 'assigned_to' => $locked->assigned_to],
                $reason,
            );

            return $locked->fresh();
        });
    }

    /** @param array<string, mixed> $payload */
    public function enqueueNotification(
        string $eventKey,
        string $channel,
        string $template,
        string $recipient,
        array $payload,
        ?Order $order = null,
        ?SupportTicket $supportTicket = null,
    ): NotificationOutbox {
        $existing = NotificationOutbox::query()->where('event_key', $eventKey)->first();
        if ($existing !== null) {
            return $existing;
        }

        try {
            return NotificationOutbox::create([
                'event_key' => $eventKey,
                'channel' => $channel,
                'template' => $template,
                'recipient_masked' => $this->maskRecipient($recipient),
                'recipient_encrypted' => $recipient,
                'order_id' => $order?->id,
                'support_ticket_id' => $supportTicket?->id,
                'payload' => $payload,
                'status' => 'pending',
                'attempts' => 0,
                'max_attempts' => (int) config('operations.notification_max_attempts', 3),
                'next_retry_at' => now()->utc(),
            ]);
        } catch (UniqueConstraintViolationException) {
            return NotificationOutbox::query()->where('event_key', $eventKey)->firstOrFail();
        }
    }

    /** @return array{sent: int, failed: int} */
    public function dispatchPending(int $limit = 25, ?bool $simulateOutage = null): array
    {
        $outage = $simulateOutage ?? (bool) config('operations.simulate_notification_outage', false);
        $ids = NotificationOutbox::query()
            ->where('status', 'pending')
            ->where(fn ($q) => $q->whereNull('next_retry_at')->orWhere('next_retry_at', '<=', now()->utc()))
            ->orderBy('id')
            ->limit($limit)
            ->pluck('id');

        $sent = 0;
        $failed = 0;

        foreach ($ids as $id) {
            DB::transaction(function () use ($id, $outage, &$sent, &$failed): void {
                $item = NotificationOutbox::query()->lockForUpdate()->find($id);
                if ($item === null || $item->status !== 'pending') {
                    return;
                }

                $item->attempts += 1;
                try {
                    if ($outage) {
                        throw new \RuntimeException('Simulated SMTP/SMS provider outage.');
                    }

                    // Local transactional delivery writes redacted audit log without leaking PII.
                    Log::info('Transactional notification dispatched', [
                        'event_key' => $item->event_key,
                        'channel' => $item->channel,
                        'template' => $item->template,
                        'recipient_masked' => $item->recipient_masked,
                    ]);

                    $item->status = 'sent';
                    $item->sent_at = now()->utc();
                    $item->last_error = null;
                    $item->next_retry_at = null;
                    $item->save();
                    $sent++;
                } catch (Throwable $error) {
                    $item->last_error = mb_substr($error->getMessage(), 0, 500);
                    if ($item->attempts >= $item->max_attempts) {
                        $item->status = 'failed';
                        $item->next_retry_at = null;
                    } else {
                        $item->next_retry_at = now()->utc()->addMinutes($item->attempts * 2);
                    }
                    $item->save();
                    $failed++;
                }
            });
        }

        return ['sent' => $sent, 'failed' => $failed];
    }

    public function retryNotification(NotificationOutbox $notification, User $actor, string $reason = 'Manual staff retry'): NotificationOutbox
    {
        return DB::transaction(function () use ($notification, $actor, $reason): NotificationOutbox {
            $locked = NotificationOutbox::query()->lockForUpdate()->findOrFail($notification->id);
            if ($locked->status === 'sent') {
                throw new CommerceException('notification_already_sent', 'This notification has already been delivered.', 409);
            }

            $before = ['status' => $locked->status, 'attempts' => $locked->attempts];
            $locked->status = 'pending';
            $locked->max_attempts = max($locked->max_attempts, $locked->attempts + 1);
            $locked->next_retry_at = now()->utc();
            $locked->save();

            $this->audit->record(
                $actor,
                'notification_retry_queued',
                'notification_outbox',
                $locked->id,
                $before,
                ['status' => 'pending', 'max_attempts' => $locked->max_attempts],
                $reason,
            );

            return $locked->fresh();
        });
    }

    public function maskRecipient(string $recipient): string
    {
        $recipient = trim($recipient);
        if (str_contains($recipient, '@')) {
            [$local, $domain] = explode('@', $recipient, 2);

            return mb_substr($local, 0, 1).'***@'.$domain;
        }

        $digits = preg_replace('/\D+/', '', $recipient) ?? $recipient;

        return str_repeat('*', max(0, strlen($digits) - 4)).substr($digits, -4);
    }
}
