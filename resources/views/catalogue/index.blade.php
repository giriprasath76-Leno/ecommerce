@extends('layouts.storefront')

@php
    $area = $collection ?? $edit;
    $title = $area?->label ?? 'Collections';
    $summary = $area?->description ?? 'Explore the jewellery catalogue by collection, metal and style.';
@endphp

@section('title', ($area?->seo_title ?? $title).' | Jewellery Studio')
@section('description', $area?->seo_description ?? $summary)
@section('robots', app()->isProduction() && empty(request()->query()) ? 'index, follow' : 'noindex, follow')

@push('styles')
    @vite('resources/css/catalogue.css')
@endpush

@section('content')
    <div class="catalogue-shell">
        <x-storefront-breadcrumbs :items="$area
            ? [['label' => 'Collections', 'url' => route('collections.index')], ['label' => $title]]
            : [['label' => 'Collections']]" />

        <header class="catalogue-heading">
            <h1>{{ $title }}</h1>
            <p>{{ $summary }}</p>
        </header>

        <nav class="catalogue-categories" aria-label="Filter by collection">
            <a href="{{ route('collections.index', Arr::except($filters, ['category', 'collection'])) }}"
                @if (!$area) aria-current="page" @endif>All pieces</a>
            @foreach ($categories as $categorySlug => $option)
                <a href="{{ route('collections.show', ['category' => $categorySlug] + Arr::except($filters, ['category', 'collection'])) }}"
                    @if ($category === $categorySlug) aria-current="page" @endif>{{ $option->label }}</a>
            @endforeach
        </nav>

        <details class="catalogue-filter-panel" @if ($filters !== []) open @endif>
            <summary>Search, filter and sort</summary>
            <form class="catalogue-filters catalogue-filters--expanded" role="search" aria-label="Search jewellery catalogue" action="{{ $listing }}" method="get">
                <div class="catalogue-filter-field">
                    <label for="filter-q">Search pieces</label>
                    <input id="filter-q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="80" placeholder="Name, product code or SKU">
                </div>
                <div class="catalogue-filter-field">
                    <label for="filter-category">Category</label>
                    <select id="filter-category" name="category">
                        <option value="">All categories</option>
                        @foreach($categories as $option)
                            <option value="{{ $option->slug }}" @selected(($filters['category'] ?? '') === $option->slug)>{{ $option->label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="catalogue-filter-field">
                    <label for="filter-collection">Collection</label>
                    <select id="filter-collection" name="collection">
                        <option value="">All collections</option>
                        @foreach($edits as $option)
                            <option value="{{ $option->slug }}" @selected(($filters['collection'] ?? '') === $option->slug)>{{ $option->label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="catalogue-filter-field">
                    <label for="filter-metal">Metal</label>
                    <select id="filter-metal" name="metal">
                        <option value="">All metals</option>
                        @foreach($options['metals'] as $metal)
                            <option value="{{ $metal->code }}" @selected(($filters['metal'] ?? '') === $metal->code)>{{ $metal->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="catalogue-filter-field">
                    <label for="filter-purity">Purity</label>
                    <select id="filter-purity" name="purity">
                        <option value="">All purities</option>
                        @foreach($options['metals'] as $metal)
                            <optgroup label="{{ $metal->name }}">
                                @foreach($metal->grades as $grade)
                                    <option value="{{ $grade->code }}" @selected(($filters['purity'] ?? '') === $grade->code)>{{ $grade->label }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>
                <div class="catalogue-filter-field">
                    <label for="filter-size">Size</label>
                    <select id="filter-size" name="size">
                        <option value="">All sizes</option>
                        @foreach($options['sizes'] as $size)
                            <option @selected(($filters['size'] ?? '') === $size)>{{ $size }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="catalogue-filter-field">
                    <label for="filter-occasion">Occasion</label>
                    <select id="filter-occasion" name="occasion">
                        <option value="">All occasions</option>
                        @foreach($options['occasions'] as $occasion)
                            <option @selected(($filters['occasion'] ?? '') === $occasion)>{{ $occasion }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="catalogue-filter-field">
                    <label for="filter-availability">Availability</label>
                    <select id="filter-availability" name="availability">
                        <option value="">Any availability</option>
                        <option value="in-stock" @selected(($filters['availability'] ?? '') === 'in-stock')>In stock</option>
                        <option value="out-of-stock" @selected(($filters['availability'] ?? '') === 'out-of-stock')>Out of stock</option>
                    </select>
                </div>
                <div class="catalogue-filter-field">
                    <label for="filter-min-price">Minimum price (INR)</label>
                    <input id="filter-min-price" type="number" name="min_price" min="0" step="0.01" value="{{ $filters['min_price'] ?? '' }}">
                </div>
                <div class="catalogue-filter-field">
                    <label for="filter-max-price">Maximum price (INR)</label>
                    <input id="filter-max-price" type="number" name="max_price" min="0" step="0.01" value="{{ $filters['max_price'] ?? '' }}">
                </div>
                <div class="catalogue-filter-field">
                    <label for="filter-sort">Sort by</label>
                    <select id="filter-sort" name="sort">
                        <option value="">Featured</option>
                        @foreach(['newest' => 'Newest', 'title-asc' => 'Name A–Z', 'title-desc' => 'Name Z–A', 'price-asc' => 'Price low to high', 'price-desc' => 'Price high to low'] as $sortKey => $sortLabel)
                            <option value="{{ $sortKey }}" @selected(($filters['sort'] ?? '') === $sortKey)>{{ $sortLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="catalogue-filter-actions">
                    <button class="catalogue-button">Apply</button>
                    <a href="{{ route('collections.index') }}">Clear filters</a>
                </div>
            </form>
        </details>

        @if ($results->isNotEmpty())
            <p class="catalogue-note">{{ $results->total() }} {{ Str::plural('piece', $results->total()) }}</p>
            <div class="catalogue-grid">
                @foreach ($results as $piece)
                    @php($variantQuery = array_intersect(['size', 'metal', 'purity'], array_keys($filters)) && $piece['representative_sku']
                        ? ['variant' => $piece['representative_sku']] : [])
                    <x-product-card :slug="$piece['slug']" :piece="$piece" :detail-url="route('pieces.show', ['slug' => $piece['slug']] + $variantQuery)" />
                @endforeach
            </div>
            <div class="catalogue-pagination">{{ $results->links() }}</div>
        @else
            <div class="catalogue-empty">
                <h2>No pieces found</h2>
                <p>Try a different name or clear the catalogue filters.</p>
                <a class="catalogue-button" href="{{ route('collections.index') }}">View all pieces</a>
            </div>
        @endif
    </div>
@endsection
