@extends('layouts.storefront')

@section('title', 'Your account · Jewellery Studio')
@section('robots', 'noindex, nofollow')

@push('styles')
    @vite('resources/css/catalogue.css')
@endpush

@section('content')
    <div class="catalogue-shell commerce-shell">
        <h1>Your account</h1>
        @include('partials.messages')
        <section class="commerce-panel" aria-labelledby="account-profile-heading">
            <h2 id="account-profile-heading">Profile</h2>
            <p>{{ auth()->user()->name }}</p>
            <p>{{ auth()->user()->email }}</p>
        </section>

        <section class="commerce-panel" aria-labelledby="account-orders-heading">
            <h2 id="account-orders-heading">Order history</h2>
            @forelse($orders as $order)
                <article class="commerce-row">
                    <div>
                        <p><strong><a href="{{ route('orders.show', $order->order_number) }}">{{ $order->order_number }}</a></strong></p>
                        <p class="catalogue-note">{{ ucfirst(str_replace('_', ' ', $order->status)) }} · Payment: {{ ucfirst($order->payment_status) }}</p>
                    </div>
                    <div>
                        <strong>{{ $order->currency }} {{ $order->payable_total }}</strong>
                    </div>
                </article>
            @empty
                <p>You have not placed any orders yet.</p>
            @endforelse
        </section>

        <section class="commerce-panel" aria-labelledby="account-wishlist-heading">
            <h2 id="account-wishlist-heading">Saved wishlist</h2>
            @forelse($wishlist as $saved)
                <article class="commerce-row">
                    <div>
                        <p><strong><a href="{{ route('pieces.show', ['slug' => $saved->variant->product->slug, 'variant' => $saved->variant->sku]) }}">{{ $saved->variant->product->title }}</a></strong></p>
                        <p class="catalogue-note">{{ $saved->variant->sku }} · {{ $saved->variant->label }}</p>
                    </div>
                    <div class="commerce-actions">
                        <form action="{{ route('cart.items.add') }}" method="post">
                            @csrf
                            <input type="hidden" name="variant_id" value="{{ $saved->variant_id }}">
                            <button class="catalogue-button">Add to bag</button>
                        </form>
                        <form action="{{ route('wishlist.remove', $saved->variant_id) }}" method="post">
                            @csrf
                            @method('DELETE')
                            <button class="catalogue-button catalogue-button--secondary">Remove</button>
                        </form>
                    </div>
                </article>
            @empty
                <p>No saved pieces yet.</p>
            @endforelse
        </section>

        <section class="commerce-panel" aria-labelledby="account-addresses-heading">
            <h2 id="account-addresses-heading">Saved addresses</h2>
            @forelse($addresses as $address)
                <article class="commerce-row">
                    <div>
                        <p><strong>{{ $address->label }} — {{ $address->recipient_name }}</strong></p>
                        <p>{{ $address->line1 }}{{ $address->line2 ? ', '.$address->line2 : '' }}, {{ $address->city }}, {{ $address->state }} {{ $address->postcode }}</p>
                        <p class="catalogue-note">{{ $address->phone }}</p>
                    </div>
                    <form action="{{ route('account.addresses.delete', $address) }}" method="post">
                        @csrf
                        @method('DELETE')
                        <button class="catalogue-button catalogue-button--secondary">Remove</button>
                    </form>
                </article>
            @empty
                <p>No saved addresses yet.</p>
            @endforelse

            <details class="catalogue-filter-panel">
                <summary>Add a new address</summary>
                <form class="catalogue-filters catalogue-filters--expanded" action="{{ route('account.addresses.store') }}" method="post">
                    @csrf
                    <div class="catalogue-filter-field"><label for="addr-label">Label</label><input id="addr-label" name="label" value="{{ old('label', 'Home') }}" maxlength="60"></div>
                    <div class="catalogue-filter-field"><label for="addr-name">Recipient name</label><input id="addr-name" name="recipient_name" required maxlength="120"></div>
                    <div class="catalogue-filter-field"><label for="addr-phone">Phone</label><input id="addr-phone" name="phone" required maxlength="24"></div>
                    <div class="catalogue-filter-field"><label for="addr-line1">Address line 1</label><input id="addr-line1" name="line1" required maxlength="180"></div>
                    <div class="catalogue-filter-field"><label for="addr-line2">Address line 2</label><input id="addr-line2" name="line2" maxlength="180"></div>
                    <div class="catalogue-filter-field"><label for="addr-city">City</label><input id="addr-city" name="city" required maxlength="80"></div>
                    <div class="catalogue-filter-field"><label for="addr-state">State</label><input id="addr-state" name="state" required maxlength="80"></div>
                    <div class="catalogue-filter-field"><label for="addr-postcode">Postcode</label><input id="addr-postcode" name="postcode" required pattern="\d{6}" maxlength="6"></div>
                    <div class="catalogue-filter-actions"><button class="catalogue-button">Save address</button></div>
                </form>
            </details>
        </section>

        <section class="commerce-panel" aria-labelledby="account-consent-heading">
            <h2 id="account-consent-heading">Communication preferences</h2>
            <p class="catalogue-note">Marketing consent is recorded separately from transactional order updates.</p>
            <form class="commerce-actions" action="{{ route('account.consents.store') }}" method="post">
                @csrf
                <input type="hidden" name="purpose" value="marketing_email">
                <input type="hidden" name="granted" value="{{ ($consents->get('marketing_email')?->granted ?? false) ? '0' : '1' }}">
                <button class="catalogue-button catalogue-button--secondary">
                    {{ ($consents->get('marketing_email')?->granted ?? false) ? 'Opt out of marketing emails' : 'Opt in to marketing emails' }}
                </button>
            </form>
        </section>
    </div>
@endsection
