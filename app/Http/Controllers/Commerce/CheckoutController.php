<?php

namespace App\Http\Controllers\Commerce;

use App\Models\CheckoutQuote;
use App\Models\Order;
use App\Models\PaymentAttempt;
use App\Services\Commerce\CartService;
use App\Services\Commerce\CheckoutQuoteService;
use App\Services\Commerce\CommerceException;
use App\Services\Commerce\OrderCheckoutService;
use App\Services\Commerce\PaymentSandboxService;
use App\Services\Commerce\PaymentWebhookService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CheckoutController
{
    public function __construct(
        private CartService $carts,
        private CheckoutQuoteService $quotes,
        private OrderCheckoutService $orders,
        private PaymentSandboxService $payments,
        private PaymentWebhookService $webhooks,
    ) {}

    public function show(Request $request): View
    {
        $guestToken = $this->carts->guestToken($request, createIfMissing: false);
        $cart = $this->carts->current($request->user(), $guestToken, create: false);
        $summary = $this->carts->summarize($cart);
        $addresses = $request->user()?->addresses()->latest('id')->get() ?? collect();

        $activeQuote = null;
        if ($cart !== null) {
            $activeQuote = CheckoutQuote::query()
                ->where('cart_id', $cart->id)
                ->where('cart_version', $cart->version)
                ->where('state', 'valid')
                ->where('expires_at', '>', now())
                ->latest('id')
                ->first();
        }

        return view('commerce.checkout', [
            'summary' => $summary,
            'addresses' => $addresses,
            'quote' => $activeQuote,
            'idempotencyKey' => (string) Str::uuid(),
        ]);
    }

    public function createQuote(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'postcode' => ['required', 'string', 'max:16'],
            'shipping_method' => ['required', 'in:insured_express,standard_insured'],
            'coupon_code' => ['nullable', 'string', 'max:64'],
        ]);

        $guestToken = $request->user() === null ? $this->carts->guestToken($request, createIfMissing: false) : null;
        $cart = $this->carts->current($request->user(), $guestToken, create: false);
        if ($cart === null) {
            return $this->errorResponse($request, new CommerceException('empty_cart', 'Your shopping bag is empty.'));
        }

        try {
            $quote = $this->quotes->create(
                $cart,
                $request->user(),
                $this->carts->hashToken($guestToken),
                $data['postcode'],
                $data['shipping_method'],
                $data['coupon_code'] ?? null,
            );
        } catch (CommerceException $error) {
            return $this->errorResponse($request, $error);
        }

        if ($request->expectsJson()) {
            return response()->json(['data' => $this->quotePayload($quote)], 201);
        }

        return redirect()->route('checkout.show')->with('status', 'Price quote locked until '.$quote->expires_at->utc()->format('H:i').' UTC.');
    }

    public function placeOrder(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'quote_id' => ['required', 'uuid'],
            'idempotency_key' => ['required', 'string', 'min:12', 'max:128'],
            'customer_email' => ['required', 'email', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:24', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'shipping_address' => ['required', 'array'],
            'shipping_address.recipient_name' => ['required', 'string', 'max:120'],
            'shipping_address.phone' => ['required', 'string', 'max:24', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'shipping_address.line1' => ['required', 'string', 'max:180'],
            'shipping_address.line2' => ['nullable', 'string', 'max:180'],
            'shipping_address.city' => ['required', 'string', 'max:80'],
            'shipping_address.state' => ['required', 'string', 'max:80'],
            'shipping_address.postcode' => ['required', 'regex:/^\d{6}$/'],
            'shipping_address.country' => ['nullable', 'in:IN'],
            'billing_address' => ['nullable', 'array'],
        ]);

        $guestToken = $request->user() === null ? $this->carts->guestToken($request, createIfMissing: false) : null;
        $cart = $this->carts->current($request->user(), $guestToken, create: false);
        $quote = CheckoutQuote::query()->where('public_id', $data['quote_id'])->first();

        try {
            $result = $this->orders->placeOrder(
                $cart,
                $quote,
                $data,
                $data['idempotency_key'],
                $request->user(),
                $this->carts->hashToken($guestToken),
            );
        } catch (CommerceException $error) {
            return $this->errorResponse($request, $error);
        }

        $order = $result['order'];
        if ($result['guest_token'] !== null) {
            $tokens = $request->session()->get(OrderCheckoutService::SESSION_GUEST_ORDERS_KEY, []);
            $tokens[$order->order_number] = $result['guest_token'];
            $request->session()->put(OrderCheckoutService::SESSION_GUEST_ORDERS_KEY, $tokens);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'data' => $this->orderPayload($order),
                'guest_access_token' => $result['guest_token'],
                'replayed' => $result['replayed'],
            ], $result['replayed'] ? 200 : 201);
        }

        $attempt = $this->payments->createAttempt($order, 'web-attempt-'.$order->order_number);

        return redirect($attempt->checkout_url);
    }

    public function listOrders(Request $request): JsonResponse
    {
        $orders = $request->user()->orders()->with('items')->latest('id')->paginate(20);

        return response()->json($orders);
    }

    public function showOrder(Request $request, string $orderNumber): JsonResponse|View
    {
        $order = $this->authorizeOrder($request, $orderNumber);
        $order->load(['items', 'events', 'paymentAttempts', 'stockReservation', 'invoices']);

        if ($request->expectsJson()) {
            return response()->json(['data' => $this->orderPayload($order)]);
        }

        return view('commerce.order', [
            'order' => $order,
            'pendingNotice' => $request->query('payment') === 'pending',
        ]);
    }

    public function paymentReturn(Request $request, string $orderNumber): RedirectResponse
    {
        $this->authorizeOrder($request, $orderNumber);

        // Browser redirect never confirms payment; only the signed webhook has settlement authority.
        return redirect()->route('orders.show', ['orderNumber' => $orderNumber, 'payment' => 'pending'])
            ->with('status', 'Returned from payment gateway. Payment confirmation is pending verified webhook settlement.');
    }

    public function cancelOrder(Request $request, string $orderNumber): JsonResponse|RedirectResponse
    {
        $order = $this->authorizeOrder($request, $orderNumber);
        $reason = (string) $request->input('reason', 'Customer cancelled before payment');

        try {
            $cancelled = $this->orders->cancelBeforePayment($order, $request->user(), $reason);
        } catch (CommerceException $error) {
            return $this->errorResponse($request, $error);
        }

        if ($request->expectsJson()) {
            return response()->json(['data' => $this->orderPayload($cancelled)]);
        }

        return redirect()->route('orders.show', $cancelled->order_number)->with('status', 'Order cancelled and reserved stock released.');
    }

    public function createPaymentAttempt(Request $request, string $orderNumber): JsonResponse|RedirectResponse
    {
        $order = $this->authorizeOrder($request, $orderNumber);
        $data = $request->validate([
            'idempotency_key' => ['required', 'string', 'min:12', 'max:128'],
        ]);

        try {
            $attempt = $this->payments->createAttempt($order, $data['idempotency_key']);
        } catch (CommerceException $error) {
            return $this->errorResponse($request, $error);
        }

        if ($request->expectsJson()) {
            return response()->json(['data' => [
                'attempt_id' => $attempt->public_id,
                'provider' => $attempt->provider,
                'provider_order_id' => $attempt->provider_order_id,
                'expected_amount' => $attempt->expected_amount,
                'currency' => $attempt->currency,
                'status' => $attempt->status,
                'checkout_url' => $attempt->checkout_url,
            ]], 201);
        }

        return redirect($attempt->checkout_url);
    }

    public function showSandboxGateway(Request $request, string $attempt): View
    {
        abort_if(app()->isProduction() || config('payments.mode') !== 'sandbox', 404);
        $paymentAttempt = PaymentAttempt::query()->with('order.stockReservation')->where('public_id', $attempt)->firstOrFail();
        $this->authorizeOrder($request, $paymentAttempt->order->order_number);

        return view('commerce.sandbox-payment', ['attempt' => $paymentAttempt, 'order' => $paymentAttempt->order]);
    }

    public function simulateSandboxEvent(Request $request, string $attempt): RedirectResponse
    {
        abort_if(app()->isProduction() || config('payments.mode') !== 'sandbox', 404);
        $paymentAttempt = PaymentAttempt::query()->with('order')->where('public_id', $attempt)->firstOrFail();
        $this->authorizeOrder($request, $paymentAttempt->order->order_number);

        $data = $request->validate([
            'outcome' => ['required', 'in:captured,failed,redirect_only'],
        ]);

        if ($data['outcome'] === 'redirect_only') {
            return redirect()->route('orders.payment-return', $paymentAttempt->order->order_number);
        }

        $payload = json_encode([
            'event_id' => 'sbx_evt_'.Str::lower(Str::random(16)),
            'event_type' => $data['outcome'] === 'captured' ? 'payment.captured' : 'payment.failed',
            'provider_order_id' => $paymentAttempt->provider_order_id,
            'provider_payment_id' => 'sbx_pay_'.Str::lower(Str::random(16)),
            'amount' => $paymentAttempt->expected_amount,
            'currency' => $paymentAttempt->currency,
        ], JSON_THROW_ON_ERROR);

        $signature = $this->payments->signPayload($payload);
        $result = $this->webhooks->handle($payload, $signature);

        return redirect()->route('orders.show', $paymentAttempt->order->order_number)
            ->with('status', 'Sandbox webhook result: '.$result['message']);
    }

    private function authorizeOrder(Request $request, string $orderNumber): Order
    {
        $order = Order::query()->where('order_number', $orderNumber)->firstOrFail();
        $sessionTokens = $request->user() === null
            ? $request->session()->get(OrderCheckoutService::SESSION_GUEST_ORDERS_KEY, [])
            : [];
        $guestToken = $request->header('X-Guest-Order-Token')
            ?? $request->query('guest_token')
            ?? ($sessionTokens[$orderNumber] ?? null);

        abort_unless(
            $this->orders->canViewOrder($order, $request->user(), is_string($guestToken) ? $guestToken : null),
            403,
        );

        return $order;
    }

    private function errorResponse(Request $request, CommerceException $error): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'reason' => $error->reason,
                'message' => $error->getMessage(),
                'details' => $error->details,
            ], $error->status);
        }

        return back()->withInput()->withErrors(['checkout' => $error->getMessage()]);
    }

    /** @return array<string, mixed> */
    private function quotePayload(CheckoutQuote $quote): array
    {
        return [
            'quote_id' => $quote->public_id,
            'cart_version' => $quote->cart_version,
            'state' => $quote->state,
            'currency' => $quote->currency,
            'postcode' => $quote->postcode,
            'shipping_method' => $quote->shipping_method,
            'coupon_code' => $quote->coupon_code,
            'subtotal' => $quote->subtotal,
            'discount_total' => $quote->discount_total,
            'shipping_total' => $quote->shipping_total,
            'tax_total' => $quote->tax_total,
            'payable_total' => $quote->payable_total,
            'issued_at' => $quote->issued_at->toISOString(),
            'expires_at' => $quote->expires_at->toISOString(),
            'snapshot' => $quote->snapshot,
        ];
    }

    /** @return array<string, mixed> */
    private function orderPayload(Order $order): array
    {
        return [
            'order_number' => $order->order_number,
            'status' => $order->status,
            'payment_status' => $order->payment_status,
            'shipment_status' => $order->shipment_status,
            'currency' => $order->currency,
            'subtotal' => $order->subtotal,
            'discount_total' => $order->discount_total,
            'shipping_total' => $order->shipping_total,
            'tax_total' => $order->tax_total,
            'payable_total' => $order->payable_total,
            'shipping_method' => $order->shipping_method,
            'coupon_code' => $order->coupon_code,
            'shipping_address' => $order->shipping_address,
            'billing_address' => $order->billing_address,
            'reservation_state' => $order->stockReservation?->state,
            'reservation_expires_at' => $order->stockReservation?->expires_at?->toISOString(),
            'items' => $order->items->map(fn ($item) => [
                'sku' => $item->sku,
                'product_title' => $item->product_title,
                'variant_label' => $item->variant_label,
                'purity_label' => $item->purity_label,
                'net_weight' => $item->net_weight,
                'quantity' => $item->quantity,
                'line_total' => $item->line_total,
            ])->values()->all(),
        ];
    }
}
