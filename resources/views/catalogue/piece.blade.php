@extends('layouts.storefront')

@php
    $first = $images->first();
    $price = $selected['price'] ?? null;
    $privatePreview = !app()->isProduction() || $product->is_synthetic;

    $specifications = array_filter([
        'Product code' => $product->code,
        'SKU' => $selected['sku'] ?? null,
        'Collection' => $product->category->label,
        'Metal' => $selected['metal'] ?? null,
        'Purity' => $selected['purity'] ?? null,
        'Estimated gross weight' => isset($selected['gross_weight']) ? $selected['gross_weight'].' g' : null,
        'Estimated net metal weight' => isset($selected['net_weight']) ? $selected['net_weight'].' g' : null,
        'Weight basis' => isset($selected['net_weight'])
            ? (($selected['stock_mode'] ?? 'quantity') === 'serialized'
                ? 'Estimated catalogue weight (actual serialized piece weight verified on certificate/invoice)'
                : 'Estimated catalogue weight (actual weight verified on final invoice)')
            : null,
        'Size' => $selected['size'] ?? null,
        'Dimensions' => $product->dimensions,
        'Hallmark information' => $product->hallmark_reference,
    ]);

    foreach($product->attributeValues as $attributeValue) {
        if($attributeValue->attribute?->is_active) {
            $specifications[$attributeValue->attribute->name] = $attributeValue->value;
        }
    }
@endphp

@section('title', ($product->seo_title ?? $product->title).' | Jewellery Studio')
@section('description', $product->seo_description ?? Str::limit($product->description, 155))
@section('robots', $privatePreview ? 'noindex, follow' : 'index, follow')
@if($first)
    @section('social-image', $first['full_src'])
@endif

@push('styles')
    @vite('resources/css/catalogue.css')
@endpush

@if(!$privatePreview)
    @push('metadata')
        @php
            $structuredData = array_filter([
                '@context' => 'https://schema.org',
                '@type' => 'Product',
                'name' => $product->title,
                'sku' => $selected['sku'] ?? null,
                'description' => $product->description,
                'image' => $first['full_src'] ?? null,
                'offers' => $price ? [
                    '@type' => 'Offer',
                    'price' => $price['payable'],
                    'priceCurrency' => $price['currency'],
                    'availability' => 'https://schema.org/'.($selected['in_stock'] ? 'InStock' : 'OutOfStock'),
                    'url' => route('pieces.show', ['slug' => $product->slug, 'variant' => $selected['sku']]),
                ] : null,
            ]);
        @endphp
        <script type="application/ld+json">{!! json_encode($structuredData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) !!}</script>
    @endpush
@endif

@section('content')
    <div class="catalogue-shell">
        <x-storefront-breadcrumbs :items="[
            ['label' => 'Collections', 'url' => route('collections.index')],
            ['label' => $product->category->label, 'url' => route('collections.show', $product->category->slug)],
            ['label' => $product->title],
        ]" />

        <article class="piece-detail">
            <div>
                @if($first)
                    <x-product-gallery :images="$images" />
                @else
                    <div class="catalogue-image-unavailable">Image unavailable</div>
                @endif
                @foreach($videos as $video)
                    <video class="piece-video" controls preload="none"
                        @if($video->poster_path) poster="{{ asset(ltrim($video->poster_path, '/')) }}" @endif
                        aria-label="{{ $video->alt }}">
                        <source src="{{ asset(ltrim($video->path, '/')) }}" type="video/mp4">
                    </video>
                @endforeach
            </div>
            <div class="piece-detail__content">
                <p class="piece-detail__category">{{ $product->category->label }}</p>
                <h1>{{ $product->title }}</h1>
                <p>{{ $product->description }}</p>
                @if($product->is_synthetic)
                    <p class="catalogue-note">Design sample shown for browsing. Product data, inventory and prices are synthetic.</p>
                @endif
                <div class="piece-price" aria-label="Price">
                    <strong>{{ $price ? $price['currency'].' '.$price['payable'] : 'Price unavailable' }}</strong>
                    <span>{{ ($selected['in_stock'] ?? false) ? 'In stock' : 'Out of stock' }}</span>
                </div>
                @if(!($selected['in_stock'] ?? false))
                    <p class="catalogue-note" role="status">This variant is currently out of stock and cannot be ordered.</p>
                @else
                    <p class="catalogue-note">Delivery estimate: insured dispatch and transit timeline are confirmed by serviceable postcode at checkout.</p>
                    @if($selected && $price)
                        <div class="piece-actions">
                            <form action="{{ route('cart.items.add') }}" method="post">
                                @csrf
                                <input type="hidden" name="variant_id" value="{{ $selected['id'] }}">
                                <input type="hidden" name="quantity" value="1">
                                <button class="catalogue-button">Add to bag</button>
                            </form>
                            @auth
                                <form action="{{ route('wishlist.add') }}" method="post">
                                    @csrf
                                    <input type="hidden" name="variant_id" value="{{ $selected['id'] }}">
                                    <button class="catalogue-button catalogue-button--secondary">Save to wishlist</button>
                                </form>
                            @endauth
                        </div>
                    @endif
                @endif
                @include('partials.messages')
                @if($variants->isNotEmpty())
                    <form action="{{ route('pieces.show', $product->slug) }}" method="get" class="catalogue-filters">
                        <label for="piece-variant">Variant</label>
                        <select id="piece-variant" name="variant">
                            @foreach($variants as $variant)
                                <option value="{{ $variant['sku'] }}" @selected($selected && $selected['sku'] === $variant['sku'])>
                                    {{ $variant['label'] }}{{ $variant['size'] ? ' · '.$variant['size'] : '' }}{{ $variant['in_stock'] ? '' : ' · Out of stock' }}
                                </option>
                            @endforeach
                        </select>
                        <button class="catalogue-button">View variant</button>
                    </form>
                @endif
                <x-product-specifications :specifications="$specifications" />
                @if($price)
                    <details class="catalogue-filter-panel">
                        <summary>Price breakdown</summary>
                        <x-product-specifications :specifications="[
                            'Fixed value' => $price['fixed_value'],
                            'Metal value' => $price['metal_value'],
                            'Making charge' => $price['making_charge'],
                            'Wastage charge' => $price['wastage_charge'],
                            'Stone charge' => $price['stone_charge'],
                            'Other charges' => $price['other_charge'],
                            'Subtotal' => $price['subtotal'],
                            'Discount' => $price['discount'],
                            'Tax' => $price['tax'],
                            'Payable' => $price['currency'].' '.$price['payable'],
                        ]" />
                        <p>Refresh for an updated price after <time datetime="{{ $price['expires_at'] }}">{{ \Illuminate\Support\Carbon::parse($price['expires_at'])->utc()->format('j M Y, H:i') }} UTC</time>.</p>
                    </details>
                @endif
                <details class="catalogue-filter-panel">
                    <summary>Size guide</summary>
                    <x-product-specifications :specifications="[
                        'Ring US 6' => '16.5 mm inner diameter (51.9 mm circumference)',
                        'Ring US 7' => '17.3 mm inner diameter (54.4 mm circumference)',
                        'Standard / Large' => 'Standard studio fit or extended length; confirm exact measurements with the jeweller for bespoke sizing',
                    ]" />
                </details>
                @foreach($product->stones->where(fn($stone) => $stone->variant_id === null || $stone->variant_id === ($selected['id'] ?? null)) as $stone)
                    <x-product-specifications :specifications="array_filter([
                        'Stone' => $stone->gemstone->name,
                        'Quantity' => $stone->quantity,
                        'Cut' => $stone->cut,
                        'Colour' => $stone->colour,
                        'Clarity' => $stone->clarity,
                        'Carat weight' => $stone->weight_carat,
                    ])" />
                @endforeach
                @foreach($product->certificates->where(fn($certificate) => $certificate->variant_id === null || $certificate->variant_id === ($selected['id'] ?? null)) as $certificate)
                    <x-product-specifications :specifications="array_filter([
                        'Certificate' => $certificate->label,
                        'Reference' => $certificate->reference,
                        'Issuer' => $certificate->issuer,
                    ])" />
                @endforeach
                <a class="catalogue-button" href="{{ route('collections.show', $product->category->slug) }}">Browse {{ $product->category->label }}</a>
            </div>
        </article>

        @if($related->isNotEmpty())
            <section class="piece-related" aria-labelledby="related-title">
                <h2 id="related-title">Related pieces</h2>
                <ul>
                    @foreach($related as $item)
                        <li><a href="{{ route('pieces.show', $item->slug) }}">{{ $item->title }}</a></li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
@endsection
