<?php

namespace App\Services\Commerce;

use App\Models\Order;
use App\Models\PaymentAttempt;
use App\Services\InventoryService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PaymentSandboxService
{
    public function __construct(private InventoryService $inventory) {}

    public function createAttempt(Order $order, string $idempotencyKey): PaymentAttempt
    {
        if (strlen(trim($idempotencyKey)) < 12 || strlen(trim($idempotencyKey)) > 128) {
            throw new CommerceException('invalid_idempotency_key', 'A valid payment attempt idempotency key is required.');
        }

        $keyHash = hash('sha256', $order->id.'|'.trim($idempotencyKey));

        return DB::transaction(function () use ($order, $keyHash): PaymentAttempt {
            $lockedOrder = Order::query()->with('stockReservation')->lockForUpdate()->findOrFail($order->id);

            $existing = PaymentAttempt::query()->where('idempotency_key_hash', $keyHash)->lockForUpdate()->first();
            if ($existing !== null) {
                return $existing;
            }

            if ($lockedOrder->status !== 'pending_payment' || $lockedOrder->payment_status === 'captured') {
                throw new CommerceException('order_not_payable', 'This order is not eligible for a new payment attempt.', 409);
            }

            $reservation = $lockedOrder->stockReservation;
            if ($reservation === null || $reservation->state !== 'active' || $reservation->expires_at->lessThanOrEqualTo(now())) {
                if ($reservation !== null && $reservation->state === 'active') {
                    $this->inventory->expire(100);
                }

                throw new CommerceException(
                    'reservation_expired',
                    'Your stock reservation has expired. Please refresh your quote and place a new order.',
                    409,
                );
            }

            $publicId = (string) Str::uuid();
            $providerOrderId = 'sbx_ord_'.Str::lower(Str::random(16));

            $attempt = PaymentAttempt::create([
                'public_id' => $publicId,
                'order_id' => $lockedOrder->id,
                'provider' => (string) config('payments.provider', 'razorpay_sandbox'),
                'provider_order_id' => $providerOrderId,
                'expected_amount' => $lockedOrder->payable_total,
                'currency' => $lockedOrder->currency,
                'status' => 'initiated',
                'checkout_url' => route('payments.sandbox.show', ['attempt' => $publicId], absolute: false),
                'idempotency_key_hash' => $keyHash,
                'metadata' => [
                    'mode' => (string) config('payments.mode', 'sandbox'),
                    'order_number' => $lockedOrder->order_number,
                ],
            ]);

            $lockedOrder->payment_status = 'pending';
            $lockedOrder->save();

            return $attempt;
        });
    }

    public function signPayload(string $rawBody): string
    {
        return hash_hmac('sha256', $rawBody, (string) config('payments.webhook_secret'));
    }
}
