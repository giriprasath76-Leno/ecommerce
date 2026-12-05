<?php

namespace App\Services\Commerce;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\Pricing\PriceUnavailable;
use App\Services\Pricing\PricingService;
use Brick\Math\BigDecimal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CartService
{
    public const SESSION_GUEST_KEY = 'commerce.guest_cart_token';

    public const MAX_LINE_QUANTITY = 20;

    public function __construct(private PricingService $pricing) {}

    public function guestToken(Request $request, bool $createIfMissing = true): ?string
    {
        $token = $request->session()->get(self::SESSION_GUEST_KEY);
        if (is_string($token) && strlen($token) >= 32) {
            return $token;
        }
        if (! $createIfMissing) {
            return null;
        }

        $token = Str::random(48);
        $request->session()->put(self::SESSION_GUEST_KEY, $token);

        return $token;
    }

    public function hashToken(?string $token): ?string
    {
        return $token === null || $token === '' ? null : hash('sha256', $token);
    }

    public function current(?User $user, ?string $guestToken, bool $create = true): ?Cart
    {
        if ($user !== null) {
            $cart = Cart::query()->where('user_id', $user->id)->where('status', 'active')->latest('id')->first();
            if ($cart !== null || ! $create) {
                return $cart;
            }

            return Cart::create([
                'user_id' => $user->id,
                'status' => 'active',
                'version' => 1,
                'expires_at' => now()->addDays(30),
            ]);
        }

        $hash = $this->hashToken($guestToken);
        if ($hash === null) {
            return null;
        }

        $cart = Cart::query()->where('guest_token_hash', $hash)->where('status', 'active')->first();
        if ($cart !== null || ! $create) {
            return $cart;
        }

        return Cart::create([
            'guest_token_hash' => $hash,
            'status' => 'active',
            'version' => 1,
            'expires_at' => now()->addDays(14),
        ]);
    }

    public function addItem(Cart $cart, ProductVariant $variant, int $quantity = 1): CartItem
    {
        if ($quantity < 1 || $quantity > self::MAX_LINE_QUANTITY) {
            throw new CommerceException('invalid_quantity', 'Quantity must be between 1 and '.self::MAX_LINE_QUANTITY.'.');
        }

        if (! $variant->is_active || ! $variant->product()->published()->exists()) {
            throw new CommerceException('variant_unavailable', 'This jewellery variant is not available for purchase.', 409);
        }

        $available = (int) ($variant->inventoryBalance?->available ?? 0);
        if ($available < 1) {
            throw new CommerceException('out_of_stock', 'This variant is currently out of stock and cannot be added to your bag.', 409);
        }

        return DB::transaction(function () use ($cart, $variant, $quantity, $available): CartItem {
            $lockedCart = Cart::query()->lockForUpdate()->findOrFail($cart->id);
            if ($lockedCart->status !== 'active') {
                throw new CommerceException('cart_inactive', 'This shopping bag is no longer active.', 409);
            }

            $item = CartItem::query()
                ->where('cart_id', $lockedCart->id)
                ->where('variant_id', $variant->id)
                ->lockForUpdate()
                ->first();

            $newQuantity = ($item?->quantity ?? 0) + $quantity;
            if ($newQuantity > self::MAX_LINE_QUANTITY) {
                throw new CommerceException('quantity_limit_exceeded', 'Maximum quantity per item is '.self::MAX_LINE_QUANTITY.'.');
            }
            if ($newQuantity > $available) {
                throw new CommerceException('insufficient_stock', 'Only '.$available.' piece(s) currently available for this variant.', 409);
            }

            if ($item === null) {
                $item = CartItem::create([
                    'cart_id' => $lockedCart->id,
                    'variant_id' => $variant->id,
                    'quantity' => $newQuantity,
                ]);
            } else {
                $item->quantity = $newQuantity;
                $item->save();
            }

            $lockedCart->increment('version');

            return $item->fresh();
        });
    }

    public function updateItem(Cart $cart, CartItem $item, int $quantity): ?CartItem
    {
        if ($item->cart_id !== $cart->id) {
            throw new CommerceException('forbidden_cart_item', 'This item does not belong to your shopping bag.', 403);
        }
        if ($quantity < 0 || $quantity > self::MAX_LINE_QUANTITY) {
            throw new CommerceException('invalid_quantity', 'Quantity must be between 0 and '.self::MAX_LINE_QUANTITY.'.');
        }

        return DB::transaction(function () use ($cart, $item, $quantity): ?CartItem {
            $lockedCart = Cart::query()->lockForUpdate()->findOrFail($cart->id);
            $lockedItem = CartItem::query()->where('cart_id', $lockedCart->id)->lockForUpdate()->findOrFail($item->id);

            if ($quantity === 0) {
                $lockedItem->delete();
                $lockedCart->increment('version');

                return null;
            }

            $variant = $lockedItem->variant()->with('inventoryBalance')->firstOrFail();
            if (! $variant->is_active || ! $variant->product()->published()->exists()) {
                throw new CommerceException('variant_unavailable', 'This jewellery variant is no longer available.', 409);
            }
            $available = (int) ($variant->inventoryBalance?->available ?? 0);
            if ($quantity > $available) {
                throw new CommerceException('insufficient_stock', 'Only '.$available.' piece(s) currently available.', 409);
            }

            $lockedItem->quantity = $quantity;
            $lockedItem->save();
            $lockedCart->increment('version');

            return $lockedItem->fresh();
        });
    }

    public function removeItem(Cart $cart, CartItem $item): void
    {
        $this->updateItem($cart, $item, 0);
    }

    public function mergeGuestCart(User $user, ?string $guestToken): ?Cart
    {
        $hash = $this->hashToken($guestToken);
        if ($hash === null) {
            return $this->current($user, null, create: false);
        }

        return DB::transaction(function () use ($user, $hash): ?Cart {
            $guestCart = Cart::query()
                ->where('guest_token_hash', $hash)
                ->where('status', 'active')
                ->with(['items.variant.inventoryBalance', 'items.variant.product'])
                ->lockForUpdate()
                ->first();

            if ($guestCart === null) {
                return $this->current($user, null, create: false);
            }

            $userCart = Cart::query()
                ->where('user_id', $user->id)
                ->where('status', 'active')
                ->lockForUpdate()
                ->latest('id')
                ->first();

            if ($userCart === null) {
                $userCart = Cart::create([
                    'user_id' => $user->id,
                    'status' => 'active',
                    'version' => 1,
                    'expires_at' => now()->addDays(30),
                ]);
            }

            $mergedAny = false;
            foreach ($guestCart->items as $guestItem) {
                $variant = $guestItem->variant;
                if ($variant === null || ! $variant->is_active || ! $variant->product()->published()->exists()) {
                    continue;
                }
                $available = (int) ($variant->inventoryBalance?->available ?? 0);
                if ($available < 1) {
                    continue;
                }

                $existing = CartItem::query()
                    ->where('cart_id', $userCart->id)
                    ->where('variant_id', $variant->id)
                    ->lockForUpdate()
                    ->first();

                $combined = min(self::MAX_LINE_QUANTITY, $available, ($existing?->quantity ?? 0) + $guestItem->quantity);
                if ($combined < 1) {
                    continue;
                }

                if ($existing === null) {
                    CartItem::create([
                        'cart_id' => $userCart->id,
                        'variant_id' => $variant->id,
                        'quantity' => $combined,
                    ]);
                } else {
                    $existing->quantity = $combined;
                    $existing->save();
                }
                $mergedAny = true;
            }

            $guestCart->status = 'merged';
            $guestCart->save();
            if ($mergedAny) {
                $userCart->increment('version');
            }

            return $userCart->fresh('items');
        });
    }

    /** @return array<string, mixed> */
    public function summarize(?Cart $cart): array
    {
        if ($cart === null) {
            return [
                'cart_id' => null,
                'version' => 0,
                'item_count' => 0,
                'currency' => 'INR',
                'estimated_subtotal' => '0.00',
                'estimated_payable' => '0.00',
                'has_unavailable_items' => false,
                'items' => [],
            ];
        }

        $cart->load(['items.variant.product.category', 'items.variant.metalGrade.metal', 'items.variant.inventoryBalance']);
        $at = now();
        $subtotal = BigDecimal::zero();
        $payable = BigDecimal::zero();
        $itemCount = 0;
        $hasUnavailable = false;
        $lines = [];

        foreach ($cart->items as $item) {
            $variant = $item->variant;
            $available = (int) ($variant->inventoryBalance?->available ?? 0);
            $published = $variant->is_active && $variant->product()->published()->exists();
            $inStock = $published && $available >= $item->quantity;
            $price = null;

            if ($published) {
                try {
                    $price = $this->pricing->calculate($variant, $item->quantity, $at);
                } catch (PriceUnavailable) {
                    $price = null;
                }
            }

            if (! $inStock || $price === null) {
                $hasUnavailable = true;
            } else {
                $subtotal = $subtotal->plus($price['subtotal']);
                $payable = $payable->plus($price['payable']);
            }

            $itemCount += $item->quantity;
            $lines[] = [
                'id' => $item->id,
                'variant_id' => $variant->id,
                'sku' => $variant->sku,
                'product_slug' => $variant->product->slug,
                'product_title' => $variant->product->title,
                'variant_label' => $variant->label,
                'size' => $variant->size,
                'purity' => $variant->metalGrade?->label,
                'net_weight' => $variant->net_weight,
                'stock_mode' => $variant->stock_mode,
                'quantity' => $item->quantity,
                'available' => $available,
                'in_stock' => $inStock,
                'price' => $price,
            ];
        }

        return [
            'cart_id' => $cart->id,
            'version' => $cart->version,
            'item_count' => $itemCount,
            'currency' => 'INR',
            'estimated_subtotal' => (string) $subtotal->toScale(2),
            'estimated_payable' => (string) $payable->toScale(2),
            'has_unavailable_items' => $hasUnavailable,
            'items' => $lines,
        ];
    }
}
