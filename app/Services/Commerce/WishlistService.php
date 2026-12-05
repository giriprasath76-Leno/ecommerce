<?php

namespace App\Services\Commerce;

use App\Models\ProductVariant;
use App\Models\User;
use App\Models\WishlistItem;
use Illuminate\Support\Collection;

class WishlistService
{
    public function add(User $user, ProductVariant $variant): WishlistItem
    {
        if (! $variant->is_active || ! $variant->product()->published()->exists()) {
            throw new CommerceException('variant_unavailable', 'This jewellery variant cannot be saved to wishlist.', 409);
        }

        return WishlistItem::query()->firstOrCreate([
            'user_id' => $user->id,
            'variant_id' => $variant->id,
        ]);
    }

    public function remove(User $user, ProductVariant $variant): bool
    {
        return WishlistItem::query()
            ->where('user_id', $user->id)
            ->where('variant_id', $variant->id)
            ->delete() > 0;
    }

    /** @return Collection<int, WishlistItem> */
    public function list(User $user): Collection
    {
        return WishlistItem::query()
            ->where('user_id', $user->id)
            ->with(['variant.product', 'variant.metalGrade', 'variant.inventoryBalance'])
            ->latest('id')
            ->get();
    }
}
