<?php

namespace App\Services\Commerce;

use App\Models\Cart;
use App\Models\CheckoutQuote;
use App\Models\Coupon;
use App\Models\GuestOrderAccess;
use App\Models\Order;
use App\Models\OrderEvent;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\InventoryConflict;
use App\Services\InventoryService;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderCheckoutService
{
    public const SESSION_GUEST_ORDERS_KEY = 'commerce.guest_order_tokens';

    public function __construct(
        private CheckoutQuoteService $quotes,
        private InventoryService $inventory,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     * @return array{order: Order, guest_token: ?string, replayed: bool}
     */
    public function placeOrder(
        ?Cart $cart,
        ?CheckoutQuote $quote,
        array $input,
        string $idempotencyKey,
        ?User $user,
        ?string $guestTokenHash,
        ?CarbonInterface $at = null,
    ): array {
        $now = Carbon::parse($at ?? now())->utc();
        if (strlen(trim($idempotencyKey)) < 12 || strlen(trim($idempotencyKey)) > 128) {
            throw new CommerceException('invalid_idempotency_key', 'A valid checkout idempotency key is required.');
        }

        $ownerScope = $user !== null ? 'user:'.$user->id : 'guest:'.($guestTokenHash ?? 'anonymous');
        $idempotencyHash = hash('sha256', $ownerScope.'|'.trim($idempotencyKey));
        $shippingAddress = $this->normalizeAddress($input['shipping_address']);
        $billingAddress = isset($input['billing_address']) && is_array($input['billing_address'])
            ? $this->normalizeAddress($input['billing_address'])
            : $shippingAddress;
        $quoteId = $quote?->public_id ?? (string) ($input['quote_id'] ?? '');
        $requestDigest = hash('sha256', json_encode([
            'quote' => $quoteId,
            'email' => Str::lower(trim((string) $input['customer_email'])),
            'phone' => trim((string) $input['customer_phone']),
            'shipping' => $shippingAddress,
            'billing' => $billingAddress,
        ], JSON_THROW_ON_ERROR));

        return DB::transaction(function () use (
            $cart,
            $quote,
            $input,
            $idempotencyHash,
            $requestDigest,
            $shippingAddress,
            $billingAddress,
            $user,
            $guestTokenHash,
            $now,
        ): array {
            $existing = Order::query()->where('idempotency_key_hash', $idempotencyHash)->lockForUpdate()->first();
            if ($existing !== null) {
                if ($existing->request_digest !== $requestDigest) {
                    throw new CommerceException('idempotency_conflict', 'This checkout key was already used with different order details.', 409);
                }

                return ['order' => $existing->load(['items', 'stockReservation']), 'guest_token' => null, 'replayed' => true];
            }

            if ($cart === null) {
                throw new CommerceException('empty_cart', 'Your shopping bag is empty.');
            }
            if ($quote === null) {
                throw new CommerceException('quote_not_found', 'Quote not found. Please calculate a fresh quote.', 404);
            }

            $lockedCart = Cart::query()->lockForUpdate()->findOrFail($cart->id);
            $lockedQuote = CheckoutQuote::query()->lockForUpdate()->findOrFail($quote->id);

            if ($user !== null && $lockedQuote->user_id !== $user->id) {
                throw new CommerceException('forbidden_quote', 'This quote does not belong to your account.', 403);
            }
            if ($user === null && ($guestTokenHash === null || $lockedQuote->guest_token_hash !== $guestTokenHash)) {
                throw new CommerceException('forbidden_quote', 'This quote does not belong to your guest session.', 403);
            }

            if ($shippingAddress['postcode'] !== $lockedQuote->postcode) {
                throw new CommerceException(
                    'postcode_mismatch',
                    'Shipping postcode does not match the quoted postcode. Refresh your quote for the updated address.',
                    409,
                );
            }

            $this->quotes->revalidateForAcceptance($lockedQuote, $lockedCart, $now);

            if ($lockedQuote->coupon_code !== null) {
                $coupon = Coupon::query()->where('code', $lockedQuote->coupon_code)->lockForUpdate()->first();
                if ($coupon === null || ! $coupon->is_active
                    || ($coupon->usage_limit !== null && $coupon->usage_count >= $coupon->usage_limit)) {
                    throw new CommerceException('invalid_coupon', 'Coupon '.$lockedQuote->coupon_code.' is no longer available.', 409);
                }
                $coupon->increment('usage_count');
            }

            $quantities = [];
            foreach ($lockedQuote->snapshot['lines'] as $line) {
                $quantities[(int) $line['variant_id']] = (int) $line['quantity'];
            }

            $orderNumber = 'JW-'.$now->format('Ymd').'-'.Str::upper(Str::random(6));
            $reservationReference = 'order:'.$orderNumber.':'.Str::lower(Str::random(16));
            $reservationExpiry = $now->copy()->addSeconds((int) config('payments.reservation_ttl_seconds', 600));

            try {
                $reservation = $this->inventory->reserve($reservationReference, $quantities, $reservationExpiry);
            } catch (InventoryConflict $conflict) {
                throw new CommerceException('stock_unavailable', $conflict->getMessage(), 409);
            }

            $order = Order::create([
                'order_number' => $orderNumber,
                'user_id' => $user?->id,
                'checkout_quote_id' => $lockedQuote->id,
                'stock_reservation_id' => $reservation->id,
                'reservation_reference' => $reservationReference,
                'customer_email' => Str::lower(trim((string) $input['customer_email'])),
                'customer_phone' => trim((string) $input['customer_phone']),
                'status' => 'pending_payment',
                'payment_status' => 'unpaid',
                'shipment_status' => 'pending',
                'currency' => $lockedQuote->currency,
                'shipping_method' => $lockedQuote->shipping_method,
                'coupon_code' => $lockedQuote->coupon_code,
                'subtotal' => $lockedQuote->subtotal,
                'discount_total' => $lockedQuote->discount_total,
                'shipping_total' => $lockedQuote->shipping_total,
                'tax_total' => $lockedQuote->tax_total,
                'payable_total' => $lockedQuote->payable_total,
                'shipping_address' => $shippingAddress,
                'billing_address' => $billingAddress,
                'pricing_snapshot' => $lockedQuote->snapshot,
                'idempotency_key_hash' => $idempotencyHash,
                'request_digest' => $requestDigest,
            ]);

            foreach ($lockedQuote->snapshot['lines'] as $line) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'variant_id' => $line['variant_id'],
                    'sku' => $line['sku'],
                    'product_title' => $line['product_title'],
                    'variant_label' => $line['variant_label'],
                    'purity_label' => $line['purity_label'],
                    'gross_weight' => $line['gross_weight'],
                    'net_weight' => $line['net_weight'],
                    'stock_mode' => $line['stock_mode'],
                    'quantity' => $line['quantity'],
                    'line_subtotal' => $line['price']['subtotal'],
                    'line_discount' => $line['price']['discount'],
                    'line_tax' => $line['price']['tax'],
                    'line_total' => $line['price']['payable'],
                    'price_snapshot' => $line['price'],
                ]);
            }

            OrderEvent::create([
                'order_id' => $order->id,
                'actor_id' => $user?->id,
                'event_type' => 'order_created',
                'from_status' => null,
                'to_status' => 'pending_payment',
                'reason' => 'Order placed with accepted quote snapshot and reserved stock.',
                'metadata' => ['quote_id' => $lockedQuote->public_id, 'reservation_id' => $reservation->id],
                'created_at' => $now,
            ]);

            $guestAccessToken = null;
            if ($user === null) {
                $guestAccessToken = Str::random(48);
                GuestOrderAccess::create([
                    'order_id' => $order->id,
                    'token_hash' => hash('sha256', $guestAccessToken),
                    'expires_at' => $now->copy()->addDays(30),
                ]);
            }

            $lockedQuote->state = 'accepted';
            $lockedQuote->accepted_at = $now;
            $lockedQuote->save();

            $lockedCart->status = 'converted';
            $lockedCart->save();

            return [
                'order' => $order->load(['items', 'stockReservation']),
                'guest_token' => $guestAccessToken,
                'replayed' => false,
            ];
        }, attempts: 3);
    }

    public function cancelBeforePayment(Order $order, ?User $actor, string $reason = 'Cancelled before payment'): Order
    {
        return DB::transaction(function () use ($order, $actor, $reason): Order {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            if ($locked->status === 'cancelled') {
                return $locked;
            }
            if ($locked->status !== 'pending_payment' || $locked->payment_status === 'captured') {
                throw new CommerceException('invalid_order_transition', 'Only unpaid pending orders can be cancelled directly.', 409);
            }

            $this->inventory->release($locked->reservation_reference);
            $previous = $locked->status;
            $locked->status = 'cancelled';
            $locked->cancelled_at = now()->utc();
            $locked->save();

            OrderEvent::create([
                'order_id' => $locked->id,
                'actor_id' => $actor?->id,
                'event_type' => 'order_cancelled',
                'from_status' => $previous,
                'to_status' => 'cancelled',
                'reason' => trim($reason) !== '' ? trim($reason) : 'Cancelled before payment',
                'created_at' => now()->utc(),
            ]);

            return $locked->fresh(['items', 'events', 'stockReservation']);
        });
    }

    public function canViewOrder(Order $order, ?User $user, ?string $guestToken): bool
    {
        if ($user !== null && $order->user_id !== null && $order->user_id === $user->id) {
            return true;
        }

        if ($guestToken !== null && $guestToken !== '') {
            return GuestOrderAccess::query()
                ->where('order_id', $order->id)
                ->where('token_hash', hash('sha256', $guestToken))
                ->whereNull('revoked_at')
                ->where('expires_at', '>', now())
                ->exists();
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $address
     * @return array<string, string|null>
     */
    private function normalizeAddress(array $address): array
    {
        return [
            'recipient_name' => trim((string) ($address['recipient_name'] ?? '')),
            'phone' => trim((string) ($address['phone'] ?? '')),
            'line1' => trim((string) ($address['line1'] ?? '')),
            'line2' => isset($address['line2']) && trim((string) $address['line2']) !== '' ? trim((string) $address['line2']) : null,
            'city' => trim((string) ($address['city'] ?? '')),
            'state' => trim((string) ($address['state'] ?? '')),
            'postcode' => preg_replace('/\s+/', '', trim((string) ($address['postcode'] ?? ''))) ?? '',
            'country' => Str::upper(trim((string) ($address['country'] ?? 'IN'))),
        ];
    }
}
