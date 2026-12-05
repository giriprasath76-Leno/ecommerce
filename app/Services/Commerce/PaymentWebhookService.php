<?php

namespace App\Services\Commerce;

use App\Models\Order;
use App\Models\OrderCapture;
use App\Models\OrderEvent;
use App\Models\PaymentAttempt;
use App\Models\PaymentEvent;
use App\Models\PaymentException;
use App\Services\InventoryConflict;
use App\Services\InventoryService;
use App\Services\Operations\InvoiceService;
use App\Services\Operations\SupportAndNotificationService;
use Brick\Math\BigDecimal;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class PaymentWebhookService
{
    public function __construct(
        private InventoryService $inventory,
        private PaymentSandboxService $sandbox,
        private InvoiceService $invoices,
        private SupportAndNotificationService $notifications,
    ) {}

    /** @return array{http_status: int, status: string, message: string, event_id: ?int} */
    public function handle(string $rawBody, ?string $signatureHeader, ?string $provider = null): array
    {
        $provider = $provider ?? (string) config('payments.provider', 'razorpay_sandbox');
        $expectedSignature = $this->sandbox->signPayload($rawBody);
        $signatureValid = is_string($signatureHeader) && $signatureHeader !== '' && hash_equals($expectedSignature, trim($signatureHeader));
        $digest = hash('sha256', $rawBody);

        $decoded = json_decode($rawBody, true);
        if (! is_array($decoded)) {
            $decoded = [];
        }

        // Never persist card PAN/CVV or raw sensitive payment fields.
        $sanitized = Arr::except($decoded, ['card', 'pan', 'cvv', 'card_number', 'expiry', 'secret']);
        $providerEventId = is_string($decoded['event_id'] ?? null) && trim($decoded['event_id']) !== ''
            ? trim($decoded['event_id'])
            : 'unidentified-'.Str::uuid();
        $eventType = is_string($decoded['event_type'] ?? null) ? trim($decoded['event_type']) : 'unknown';

        if (! $signatureValid) {
            $event = PaymentEvent::create([
                'provider' => $provider,
                'provider_event_id' => 'invalid-'.Str::uuid(),
                'event_type' => $eventType,
                'signature_valid' => false,
                'payload_digest' => $digest,
                'sanitized_payload' => $sanitized,
                'processing_status' => 'rejected',
                'error_reason' => 'Invalid webhook signature.',
                'processed_at' => now()->utc(),
            ]);

            return [
                'http_status' => 401,
                'status' => 'rejected',
                'message' => 'Invalid webhook signature.',
                'event_id' => $event->id,
            ];
        }

        if (! in_array($eventType, ['payment.captured', 'payment.failed', 'payment.pending'], true)
            || ! is_string($decoded['provider_order_id'] ?? null)
            || ! isset($decoded['amount'])
            || ! is_string($decoded['currency'] ?? null)) {
            return [
                'http_status' => 422,
                'status' => 'rejected',
                'message' => 'Malformed webhook payload.',
                'event_id' => null,
            ];
        }

        return DB::transaction(function () use ($provider, $providerEventId, $eventType, $digest, $sanitized, $decoded): array {
            $existing = PaymentEvent::query()
                ->where('provider', $provider)
                ->where('provider_event_id', $providerEventId)
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                return [
                    'http_status' => 200,
                    'status' => 'duplicate',
                    'message' => 'Duplicate provider event ignored idempotently.',
                    'event_id' => $existing->id,
                ];
            }

            try {
                $event = PaymentEvent::create([
                    'provider' => $provider,
                    'provider_event_id' => $providerEventId,
                    'event_type' => $eventType,
                    'signature_valid' => true,
                    'payload_digest' => $digest,
                    'sanitized_payload' => $sanitized,
                    'processing_status' => 'received',
                ]);
            } catch (UniqueConstraintViolationException) {
                return [
                    'http_status' => 200,
                    'status' => 'duplicate',
                    'message' => 'Duplicate provider event ignored idempotently.',
                    'event_id' => null,
                ];
            }

            $attempt = PaymentAttempt::query()
                ->where('provider_order_id', trim((string) $decoded['provider_order_id']))
                ->lockForUpdate()
                ->first();

            if ($attempt === null) {
                $this->recordException($event, null, null, 'unknown_payment_attempt', 'No matching payment attempt for provider order reference.');

                return [
                    'http_status' => 422,
                    'status' => 'rejected',
                    'message' => 'Unknown payment attempt reference.',
                    'event_id' => $event->id,
                ];
            }

            $order = Order::query()->with('stockReservation')->lockForUpdate()->findOrFail($attempt->order_id);
            $event->payment_attempt_id = $attempt->id;
            $event->order_id = $order->id;

            $incomingCurrency = Str::upper(trim((string) $decoded['currency']));
            $incomingAmountRaw = (string) $decoded['amount'];
            if (! preg_match('/^\d{1,16}(?:\.\d{1,2})?$/', $incomingAmountRaw)) {
                $this->recordException($event, $order, $attempt, 'invalid_amount_format', 'Malformed payment amount in webhook.');

                return [
                    'http_status' => 422,
                    'status' => 'rejected',
                    'message' => 'Invalid payment amount format.',
                    'event_id' => $event->id,
                ];
            }

            $incomingAmount = BigDecimal::of($incomingAmountRaw)->toScale(2);
            if ($incomingCurrency !== $attempt->currency || $incomingCurrency !== $order->currency) {
                $this->recordException(
                    $event,
                    $order,
                    $attempt,
                    'currency_mismatch',
                    'Expected '.$order->currency.' but received '.$incomingCurrency.'.',
                );

                return [
                    'http_status' => 422,
                    'status' => 'rejected',
                    'message' => 'Webhook currency does not match order currency.',
                    'event_id' => $event->id,
                ];
            }

            if ($incomingAmount->compareTo($attempt->expected_amount) !== 0
                || $incomingAmount->compareTo($order->payable_total) !== 0) {
                $this->recordException(
                    $event,
                    $order,
                    $attempt,
                    'amount_mismatch',
                    'Expected '.$order->payable_total.' but received '.$incomingAmount.'.',
                );

                return [
                    'http_status' => 422,
                    'status' => 'rejected',
                    'message' => 'Webhook amount does not match expected order payable.',
                    'event_id' => $event->id,
                ];
            }

            $providerPaymentId = is_string($decoded['provider_payment_id'] ?? null) && trim($decoded['provider_payment_id']) !== ''
                ? trim($decoded['provider_payment_id'])
                : null;

            if ($eventType === 'payment.captured') {
                return $this->processCapture($event, $order, $attempt, $incomingAmount, $incomingCurrency, $providerPaymentId);
            }

            if ($eventType === 'payment.failed') {
                if ($order->payment_status === 'captured' || $attempt->status === 'captured') {
                    // Never regress a captured payment on out-of-order failure callbacks.
                    $event->processing_status = 'processed';
                    $event->error_reason = 'Ignored failure callback for already captured order.';
                    $event->processed_at = now()->utc();
                    $event->save();

                    return [
                        'http_status' => 200,
                        'status' => 'ignored',
                        'message' => 'Captured order state cannot regress.',
                        'event_id' => $event->id,
                    ];
                }

                $attempt->status = 'failed';
                $attempt->provider_payment_id = $providerPaymentId ?? $attempt->provider_payment_id;
                $attempt->save();

                $order->payment_status = 'failed';
                $order->save();

                OrderEvent::create([
                    'order_id' => $order->id,
                    'event_type' => 'payment_failed',
                    'from_status' => $order->status,
                    'to_status' => $order->status,
                    'reason' => 'Payment gateway reported failure for attempt '.$attempt->provider_order_id.'.',
                    'metadata' => ['payment_event_id' => $event->id],
                    'created_at' => now()->utc(),
                ]);

                $event->processing_status = 'processed';
                $event->processed_at = now()->utc();
                $event->save();

                return [
                    'http_status' => 200,
                    'status' => 'processed',
                    'message' => 'Payment failure recorded.',
                    'event_id' => $event->id,
                ];
            }

            // payment.pending: never regress captured state.
            if ($order->payment_status === 'unpaid') {
                $order->payment_status = 'pending';
                $order->save();
            }
            if ($attempt->status === 'initiated') {
                $attempt->status = 'pending';
                $attempt->save();
            }
            $event->processing_status = 'processed';
            $event->processed_at = now()->utc();
            $event->save();

            return [
                'http_status' => 200,
                'status' => 'processed',
                'message' => 'Pending payment update recorded.',
                'event_id' => $event->id,
            ];
        }, attempts: 3);
    }

    /** @return array{http_status: int, status: string, message: string, event_id: int} */
    private function processCapture(
        PaymentEvent $event,
        Order $order,
        PaymentAttempt $attempt,
        BigDecimal $amount,
        string $currency,
        ?string $providerPaymentId,
    ): array {
        if ($order->payment_status === 'captured' || OrderCapture::query()->where('order_id', $order->id)->exists()) {
            $this->recordException(
                $event,
                $order,
                $attempt,
                'duplicate_capture',
                'A capture already exists for order '.$order->order_number.'; routed to reconciliation without committing extra stock.',
                eventStatus: 'exception',
            );

            return [
                'http_status' => 200,
                'status' => 'exception',
                'message' => 'Duplicate capture routed to manual exception queue.',
                'event_id' => $event->id,
            ];
        }

        $reservation = $order->stockReservation;
        $isLate = $order->status !== 'pending_payment'
            || $reservation === null
            || $reservation->state !== 'active'
            || $reservation->expires_at->lessThanOrEqualTo(now());

        if ($isLate) {
            $attempt->status = 'exception';
            $attempt->provider_payment_id = $providerPaymentId ?? $attempt->provider_payment_id;
            $attempt->captured_amount = (string) $amount;
            $attempt->save();

            $order->payment_status = 'exception';
            $order->save();

            OrderEvent::create([
                'order_id' => $order->id,
                'event_type' => 'payment_late_exception',
                'from_status' => $order->status,
                'to_status' => $order->status,
                'reason' => 'Late capture received after reservation expiry or cancellation; flagged for manual reconciliation.',
                'metadata' => ['payment_event_id' => $event->id],
                'created_at' => now()->utc(),
            ]);

            $this->recordException(
                $event,
                $order,
                $attempt,
                'late_capture_after_expiry',
                'Payment captured after reservation expiry or order cancellation; stock not committed automatically.',
                eventStatus: 'exception',
            );

            return [
                'http_status' => 200,
                'status' => 'exception',
                'message' => 'Late payment flagged in manual exception queue.',
                'event_id' => $event->id,
            ];
        }

        try {
            $this->inventory->commit($order->reservation_reference);
        } catch (InventoryConflict $conflict) {
            $attempt->status = 'exception';
            $attempt->captured_amount = (string) $amount;
            $attempt->save();
            $order->payment_status = 'exception';
            $order->save();

            $this->recordException(
                $event,
                $order,
                $attempt,
                'late_capture_after_expiry',
                $conflict->getMessage(),
                eventStatus: 'exception',
            );

            return [
                'http_status' => 200,
                'status' => 'exception',
                'message' => 'Stock commit conflict flagged in manual exception queue.',
                'event_id' => $event->id,
            ];
        }

        $now = now()->utc();
        OrderCapture::create([
            'order_id' => $order->id,
            'payment_attempt_id' => $attempt->id,
            'payment_event_id' => $event->id,
            'captured_amount' => (string) $amount,
            'currency' => $currency,
            'captured_at' => $now,
        ]);

        $attempt->status = 'captured';
        $attempt->provider_payment_id = $providerPaymentId ?? $attempt->provider_payment_id;
        $attempt->captured_amount = (string) $amount;
        $attempt->save();

        $previousStatus = $order->status;
        $order->payment_status = 'captured';
        $order->status = 'confirmed';
        $order->confirmed_at = $now;
        $order->save();

        OrderEvent::create([
            'order_id' => $order->id,
            'event_type' => 'payment_captured',
            'from_status' => $previousStatus,
            'to_status' => 'confirmed',
            'reason' => 'Verified signed webhook captured payment and committed reserved stock.',
            'metadata' => ['payment_event_id' => $event->id, 'provider_payment_id' => $attempt->provider_payment_id],
            'created_at' => $now,
        ]);

        $event->processing_status = 'processed';
        $event->processed_at = $now;
        $event->save();

        // Issue one immutable invoice on verified payment capture (FR-09).
        $this->invoices->issueForOrder($order, null, 'payment_captured');

        // Queue deduplicated order confirmation notification; failure must never reverse a valid order (FR-13).
        try {
            $this->notifications->enqueueNotification(
                eventKey: 'order-confirmed:'.$order->id,
                channel: 'email',
                template: 'order_confirmation',
                recipient: $order->customer_email,
                payload: ['order_number' => $order->order_number, 'payable_total' => $order->payable_total, 'currency' => $order->currency],
                order: $order,
            );
        } catch (Throwable) {
            // Order confirmation remains intact independently of notification outbox availability.
        }

        return [
            'http_status' => 200,
            'status' => 'processed',
            'message' => 'Payment captured and order confirmed.',
            'event_id' => $event->id,
        ];
    }

    private function recordException(
        PaymentEvent $event,
        ?Order $order,
        ?PaymentAttempt $attempt,
        string $reasonCode,
        string $details,
        string $eventStatus = 'rejected',
    ): void {
        $event->processing_status = $eventStatus;
        $event->error_reason = $details;
        $event->processed_at = now()->utc();
        $event->save();

        PaymentException::create([
            'order_id' => $order?->id,
            'payment_attempt_id' => $attempt?->id,
            'payment_event_id' => $event->id,
            'reason_code' => $reasonCode,
            'details' => $details,
            'status' => 'open',
        ]);
    }
}
