@extends('layouts.storefront')

@section('title', 'Shopping bag · Jewellery Studio')
@section('robots', 'noindex, nofollow')

@push('styles')
    @vite('resources/css/catalogue.css')
@endpush

@section('content')
    <div class="catalogue-shell commerce-shell">
        <x-storefront-breadcrumbs :items="[['label' => 'Collections', 'url' => route('collections.index')], ['label' => 'Shopping bag']]" />
        <h1>Shopping bag</h1>
        @include('partials.messages')

        @if(empty($summary['items']))
            <div class="catalogue-empty">
                <h2>Your shopping bag is empty</h2>
                <p>Explore the catalogue to add jewellery pieces before checkout.</p>
                <a class="catalogue-button" href="{{ route('collections.index') }}">Browse collections</a>
            </div>
        @else
            <section class="commerce-panel" aria-label="Bag items">
                @foreach($summary['items'] as $item)
                    <article class="commerce-row">
                        <div>
                            <p><strong><a href="{{ route('pieces.show', ['slug' => $item['product_slug'], 'variant' => $item['sku']]) }}">{{ $item['product_title'] }}</a></strong></p>
                            <p class="catalogue-note">{{ $item['sku'] }} · {{ $item['variant_label'] }}{{ $item['size'] ? ' · '.$item['size'] : '' }}{{ $item['purity'] ? ' · '.$item['purity'] : '' }}</p>
                            <p><strong>{{ $item['price'] ? $item['price']['currency'].' '.$item['price']['payable'] : 'Price unavailable' }}</strong></p>
                            @if(!$item['in_stock'])
                                <p class="catalogue-note" role="status">Currently unavailable in requested quantity (available: {{ $item['available'] }}).</p>
                            @endif
                        </div>
                        <div class="commerce-actions">
                            <form action="{{ route('cart.items.update', $item['id']) }}" method="post" class="commerce-qty-form">
                                @csrf
                                @method('PATCH')
                                <label for="qty-{{ $item['id'] }}">Qty</label>
                                <input id="qty-{{ $item['id'] }}" type="number" name="quantity" min="0" max="20" value="{{ $item['quantity'] }}">
                                <button class="catalogue-button catalogue-button--secondary">Update</button>
                            </form>
                            <form action="{{ route('cart.items.remove', $item['id']) }}" method="post">
                                @csrf
                                @method('DELETE')
                                <button class="catalogue-button catalogue-button--secondary">Remove</button>
                            </form>
                        </div>
                    </article>
                @endforeach
            </section>

            <section class="commerce-panel" aria-labelledby="bag-summary-heading">
                <h2 id="bag-summary-heading">Estimated summary</h2>
                <x-product-specifications :specifications="[
                    'Items' => $summary['item_count'],
                    'Estimated subtotal' => $summary['currency'].' '.$summary['estimated_subtotal'],
                    'Estimated payable (before shipping/coupon)' => $summary['currency'].' '.$summary['estimated_payable'],
                ]" />
                <div class="commerce-actions">
                    <a class="catalogue-button" href="{{ route('checkout.show') }}">Continue to checkout</a>
                    <a class="catalogue-button catalogue-button--secondary" href="{{ route('collections.index') }}">Continue browsing</a>
                </div>
            </section>
        @endif
    </div>
@endsection
