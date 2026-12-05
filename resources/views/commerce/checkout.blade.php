@extends('layouts.storefront')

@section('title', 'Checkout · Jewellery Studio')
@section('robots', 'noindex, nofollow')

@push('styles')
    @vite('resources/css/catalogue.css')
@endpush

@section('content')
    <div class="catalogue-shell commerce-shell">
        <x-storefront-breadcrumbs :items="[['label' => 'Shopping bag', 'url' => route('cart.show')], ['label' => 'Checkout']]" />
        <h1>Checkout</h1>
        <p class="catalogue-note">Guest and registered account checkout are both supported. Final totals, rates, shipping, coupons and stock reservations are validated on the server.</p>
        @include('partials.messages')

        @if(empty($summary['items']))
            <div class="catalogue-empty">
                <h2>No items to check out</h2>
                <a class="catalogue-button" href="{{ route('collections.index') }}">Browse collections</a>
            </div>
        @else
            <section class="commerce-panel" aria-labelledby="step-quote-heading">
                <h2 id="step-quote-heading">1. Delivery postcode, shipping &amp; server price quote</h2>
                <form class="catalogue-filters catalogue-filters--expanded" action="{{ route('checkout.quotes.create') }}" method="post">
                    @csrf
                    <div class="catalogue-filter-field">
                        <label for="quote-postcode">Delivery postcode</label>
                        <input id="quote-postcode" name="postcode" required pattern="\d{6}" maxlength="6" value="{{ old('postcode', $quote?->postcode ?? $addresses->first()?->postcode ?? '400001') }}" placeholder="e.g. 400001">
                    </div>
                    <div class="catalogue-filter-field">
                        <label for="quote-shipping">Insured shipping method</label>
                        <select id="quote-shipping" name="shipping_method">
                            <option value="insured_express" @selected(old('shipping_method', $quote?->shipping_method) === 'insured_express')>Insured jewellery courier</option>
                            <option value="standard_insured" @selected(old('shipping_method', $quote?->shipping_method) === 'standard_insured')>Standard insured delivery</option>
                        </select>
                    </div>
                    <div class="catalogue-filter-field">
                        <label for="quote-coupon">Coupon code (optional)</label>
                        <input id="quote-coupon" name="coupon_code" maxlength="64" value="{{ old('coupon_code', $quote?->coupon_code) }}" placeholder="Optional code">
                    </div>
                    <div class="catalogue-filter-actions">
                        <button class="catalogue-button">Calculate &amp; lock quote</button>
                    </div>
                </form>
            </section>

            @if($quote)
                <section class="commerce-panel" aria-labelledby="step-review-heading">
                    <h2 id="step-review-heading">2. Locked server quote review</h2>
                    <x-product-specifications :specifications="[
                        'Quote ID' => $quote->public_id,
                        'Postcode' => $quote->postcode.' ('.($quote->snapshot['shipping']['city'] ?? '').')',
                        'Shipping method' => $quote->snapshot['shipping']['label'] ?? $quote->shipping_method,
                        'Subtotal' => $quote->currency.' '.$quote->subtotal,
                        'Discount' => $quote->currency.' '.$quote->discount_total,
                        'Shipping' => $quote->currency.' '.$quote->shipping_total,
                        'Tax' => $quote->currency.' '.$quote->tax_total,
                        'Final payable' => $quote->currency.' '.$quote->payable_total,
                    ]" />
                    <p class="catalogue-note">Quote valid until <time datetime="{{ $quote->expires_at->toISOString() }}">{{ $quote->expires_at->utc()->format('j M Y, H:i') }} UTC</time>. Expired quotes or metal-rate changes require explicit reconfirmation.</p>
                </section>

                <section class="commerce-panel" aria-labelledby="step-place-heading">
                    <h2 id="step-place-heading">3. Contact, delivery address &amp; place order</h2>
                    @php($defaultAddress = $addresses->first())
                    <form class="catalogue-filters catalogue-filters--expanded" action="{{ route('checkout.place') }}" method="post">
                        @csrf
                        <input type="hidden" name="quote_id" value="{{ $quote->public_id }}">
                        <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">

                        <div class="catalogue-filter-field">
                            <label for="checkout-email">Email address</label>
                            <input id="checkout-email" type="email" name="customer_email" required value="{{ old('customer_email', auth()->user()?->email) }}">
                        </div>
                        <div class="catalogue-filter-field">
                            <label for="checkout-phone">Phone number</label>
                            <input id="checkout-phone" name="customer_phone" required value="{{ old('customer_phone', $defaultAddress?->phone) }}" placeholder="+91 9876543210">
                        </div>
                        <div class="catalogue-filter-field">
                            <label for="ship-name">Recipient name</label>
                            <input id="ship-name" name="shipping_address[recipient_name]" required value="{{ old('shipping_address.recipient_name', $defaultAddress?->recipient_name ?? auth()->user()?->name) }}">
                        </div>
                        <div class="catalogue-filter-field">
                            <label for="ship-phone">Delivery phone</label>
                            <input id="ship-phone" name="shipping_address[phone]" required value="{{ old('shipping_address.phone', $defaultAddress?->phone) }}">
                        </div>
                        <div class="catalogue-filter-field">
                            <label for="ship-line1">Address line 1</label>
                            <input id="ship-line1" name="shipping_address[line1]" required value="{{ old('shipping_address.line1', $defaultAddress?->line1) }}">
                        </div>
                        <div class="catalogue-filter-field">
                            <label for="ship-line2">Address line 2</label>
                            <input id="ship-line2" name="shipping_address[line2]" value="{{ old('shipping_address.line2', $defaultAddress?->line2) }}">
                        </div>
                        <div class="catalogue-filter-field">
                            <label for="ship-city">City</label>
                            <input id="ship-city" name="shipping_address[city]" required value="{{ old('shipping_address.city', $defaultAddress?->city ?? ($quote->snapshot['shipping']['city'] ?? '')) }}">
                        </div>
                        <div class="catalogue-filter-field">
                            <label for="ship-state">State</label>
                            <input id="ship-state" name="shipping_address[state]" required value="{{ old('shipping_address.state', $defaultAddress?->state ?? ($quote->snapshot['shipping']['state'] ?? '')) }}">
                        </div>
                        <div class="catalogue-filter-field">
                            <label for="ship-postcode">Postcode</label>
                            <input id="ship-postcode" name="shipping_address[postcode]" required readonly value="{{ $quote->postcode }}">
                        </div>
                        <div class="catalogue-filter-actions">
                            <button class="catalogue-button">Place order &amp; proceed to hosted payment</button>
                        </div>
                    </form>
                </section>
            @endif
        @endif
    </div>
@endsection
