<?php

namespace App\Http\Controllers\Commerce;

use App\Models\CartItem;
use App\Models\ProductVariant;
use App\Services\Commerce\CartService;
use App\Services\Commerce\CommerceException;
use App\Services\Commerce\ShippingService;
use Brick\Math\BigDecimal;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CartController
{
    public function __construct(
        private CartService $carts,
        private ShippingService $shipping,
    ) {}

    public function show(Request $request): View
    {
        $cart = $this->carts->current($request->user(), $this->carts->guestToken($request, createIfMissing: false), create: false);
        $summary = $this->carts->summarize($cart);

        return view('commerce.cart', ['summary' => $summary]);
    }

    public function apiShow(Request $request): JsonResponse
    {
        $cart = $this->carts->current($request->user(), $this->carts->guestToken($request, createIfMissing: false), create: false);

        return response()->json(['data' => $this->carts->summarize($cart)]);
    }

    public function addItem(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:20'],
        ]);

        $guestToken = $request->user() === null ? $this->carts->guestToken($request, createIfMissing: true) : null;
        $cart = $this->carts->current($request->user(), $guestToken, create: true);

        try {
            $item = $this->carts->addItem($cart, ProductVariant::findOrFail($data['variant_id']), (int) ($data['quantity'] ?? 1));
        } catch (CommerceException $error) {
            if ($request->expectsJson()) {
                return response()->json(['reason' => $error->reason, 'message' => $error->getMessage()], $error->status);
            }

            return back()->withErrors(['cart' => $error->getMessage()]);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'data' => $this->carts->summarize($cart->fresh()),
                'item_id' => $item->id,
            ], 201);
        }

        return redirect()->route('cart.show')->with('status', 'Added to your shopping bag.');
    }

    public function updateItem(Request $request, CartItem $item): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:0', 'max:20'],
        ]);

        $cart = $this->carts->current($request->user(), $this->carts->guestToken($request, createIfMissing: false), create: false);
        if ($cart === null) {
            abort(404);
        }

        try {
            $this->carts->updateItem($cart, $item, (int) $data['quantity']);
        } catch (CommerceException $error) {
            if ($request->expectsJson()) {
                return response()->json(['reason' => $error->reason, 'message' => $error->getMessage()], $error->status);
            }

            return back()->withErrors(['cart' => $error->getMessage()]);
        }

        if ($request->expectsJson()) {
            return response()->json(['data' => $this->carts->summarize($cart->fresh())]);
        }

        return redirect()->route('cart.show')->with('status', 'Shopping bag updated.');
    }

    public function removeItem(Request $request, CartItem $item): JsonResponse|RedirectResponse
    {
        $cart = $this->carts->current($request->user(), $this->carts->guestToken($request, createIfMissing: false), create: false);
        if ($cart === null) {
            abort(404);
        }

        try {
            $this->carts->removeItem($cart, $item);
        } catch (CommerceException $error) {
            if ($request->expectsJson()) {
                return response()->json(['reason' => $error->reason, 'message' => $error->getMessage()], $error->status);
            }

            return back()->withErrors(['cart' => $error->getMessage()]);
        }

        if ($request->expectsJson()) {
            return response()->json(['data' => $this->carts->summarize($cart->fresh())]);
        }

        return redirect()->route('cart.show')->with('status', 'Item removed from shopping bag.');
    }

    public function shippingOptions(Request $request): JsonResponse
    {
        $data = $request->validate([
            'postcode' => ['required', 'string', 'max:16'],
            'order_value' => ['nullable', 'regex:/^\d{1,16}(?:\.\d{1,2})?$/'],
        ]);

        try {
            $value = isset($data['order_value']) ? BigDecimal::of($data['order_value']) : null;
            $options = $this->shipping->options($data['postcode'], $value);
        } catch (CommerceException $error) {
            return response()->json(['reason' => $error->reason, 'message' => $error->getMessage()], $error->status);
        }

        return response()->json(['data' => $options]);
    }
}
