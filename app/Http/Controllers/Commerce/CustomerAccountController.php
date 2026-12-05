<?php

namespace App\Http\Controllers\Commerce;

use App\Models\ConsentEvent;
use App\Models\CustomerAddress;
use App\Models\ProductVariant;
use App\Services\Commerce\CommerceException;
use App\Services\Commerce\WishlistService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerAccountController
{
    public function __construct(private WishlistService $wishlist) {}

    public function show(Request $request): View
    {
        $user = $request->user();
        $addresses = $user->addresses()->latest('id')->get();
        $wishlist = $this->wishlist->list($user);
        $orders = $user->orders()->with('items')->latest('id')->limit(20)->get();
        $consents = $user->consentEvents()
            ->orderByDesc('id')
            ->get()
            ->unique('purpose')
            ->keyBy('purpose');

        return view('account.index', compact('addresses', 'wishlist', 'orders', 'consents'));
    }

    public function addresses(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $request->user()->addresses()->latest('id')->get(),
        ]);
    }

    public function storeAddress(Request $request): JsonResponse|RedirectResponse
    {
        $data = $this->validateAddress($request);
        $user = $request->user();

        $address = DB::transaction(function () use ($user, $data): CustomerAddress {
            if (! empty($data['is_default_shipping'])) {
                $user->addresses()->update(['is_default_shipping' => false]);
            }
            if (! empty($data['is_default_billing'])) {
                $user->addresses()->update(['is_default_billing' => false]);
            }

            return $user->addresses()->create($data);
        });

        if ($request->expectsJson()) {
            return response()->json(['data' => $address], 201);
        }

        return redirect()->route('account')->with('status', 'Address saved.');
    }

    public function updateAddress(Request $request, CustomerAddress $address): JsonResponse|RedirectResponse
    {
        abort_unless($address->user_id === $request->user()->id, 403);
        $data = $this->validateAddress($request);
        $user = $request->user();

        DB::transaction(function () use ($user, $address, $data): void {
            if (! empty($data['is_default_shipping'])) {
                $user->addresses()->whereKeyNot($address->id)->update(['is_default_shipping' => false]);
            }
            if (! empty($data['is_default_billing'])) {
                $user->addresses()->whereKeyNot($address->id)->update(['is_default_billing' => false]);
            }
            $address->update($data);
        });

        if ($request->expectsJson()) {
            return response()->json(['data' => $address->fresh()]);
        }

        return redirect()->route('account')->with('status', 'Address updated.');
    }

    public function deleteAddress(Request $request, CustomerAddress $address): JsonResponse|RedirectResponse
    {
        abort_unless($address->user_id === $request->user()->id, 403);
        $address->delete();

        if ($request->expectsJson()) {
            return response()->json(['status' => 'deleted']);
        }

        return redirect()->route('account')->with('status', 'Address removed.');
    }

    public function consents(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $request->user()->consentEvents()->orderByDesc('id')->get(),
        ]);
    }

    public function recordConsent(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'purpose' => ['required', 'in:marketing_email,marketing_sms,transactional'],
            'granted' => ['required', 'boolean'],
            'notice_version' => ['nullable', 'string', 'max:32'],
        ]);

        $event = ConsentEvent::create([
            'user_id' => $request->user()->id,
            'purpose' => $data['purpose'],
            'granted' => (bool) $data['granted'],
            'notice_version' => $data['notice_version'] ?? 'v1.0-local',
            'source' => $request->expectsJson() ? 'api' : 'account',
            'created_at' => now()->utc(),
        ]);

        if ($request->expectsJson()) {
            return response()->json(['data' => $event], 201);
        }

        return redirect()->route('account')->with('status', 'Consent preference recorded.');
    }

    public function wishlist(Request $request): JsonResponse|View
    {
        $items = $this->wishlist->list($request->user());
        if ($request->expectsJson()) {
            return response()->json(['data' => $items]);
        }

        return redirect()->route('account');
    }

    public function addToWishlist(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'variant_id' => ['required', 'integer', 'exists:product_variants,id'],
        ]);

        try {
            $item = $this->wishlist->add($request->user(), ProductVariant::findOrFail($data['variant_id']));
        } catch (CommerceException $error) {
            if ($request->expectsJson()) {
                return response()->json(['reason' => $error->reason, 'message' => $error->getMessage()], $error->status);
            }

            return back()->withErrors(['wishlist' => $error->getMessage()]);
        }

        if ($request->expectsJson()) {
            return response()->json(['data' => $item], 201);
        }

        return back()->with('status', 'Saved to your wishlist.');
    }

    public function removeFromWishlist(Request $request, ProductVariant $variant): JsonResponse|RedirectResponse
    {
        $this->wishlist->remove($request->user(), $variant);

        if ($request->expectsJson()) {
            return response()->json(['status' => 'removed']);
        }

        return back()->with('status', 'Removed from your wishlist.');
    }

    /** @return array<string, mixed> */
    private function validateAddress(Request $request): array
    {
        $data = $request->validate([
            'label' => ['nullable', 'string', 'max:60'],
            'recipient_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:24', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'line1' => ['required', 'string', 'max:180'],
            'line2' => ['nullable', 'string', 'max:180'],
            'city' => ['required', 'string', 'max:80'],
            'state' => ['required', 'string', 'max:80'],
            'postcode' => ['required', 'regex:/^\d{6}$/'],
            'country' => ['nullable', 'in:IN'],
            'is_default_shipping' => ['nullable', 'boolean'],
            'is_default_billing' => ['nullable', 'boolean'],
        ]);

        return [
            'label' => trim((string) ($data['label'] ?? 'Home')) ?: 'Home',
            'recipient_name' => trim($data['recipient_name']),
            'phone' => trim($data['phone']),
            'line1' => trim($data['line1']),
            'line2' => isset($data['line2']) && trim($data['line2']) !== '' ? trim($data['line2']) : null,
            'city' => trim($data['city']),
            'state' => trim($data['state']),
            'postcode' => trim($data['postcode']),
            'country' => $data['country'] ?? 'IN',
            'is_default_shipping' => (bool) ($data['is_default_shipping'] ?? false),
            'is_default_billing' => (bool) ($data['is_default_billing'] ?? false),
        ];
    }
}
