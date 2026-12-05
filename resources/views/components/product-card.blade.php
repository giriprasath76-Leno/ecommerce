@props(['slug', 'piece', 'detailUrl' => null])

@php
    $media = $piece['media'] ?? null;
    $category = $piece['category_label'] ?? null;
    $hover = $media['hover_src'] ?? null;
@endphp

<article {{ $attributes->class('product-card') }}>
    <a href="{{ $detailUrl ?? route('pieces.show', $slug) }}" class="product-card__link">
        <span class="product-card__image">
            @if($media)
                <img src="{{ $media['src'] }}"
                 @isset($media['srcset']) srcset="{{ $media['srcset'] }}" @endisset
                 sizes="(min-width: 1024px) 28vw, (min-width: 550px) 45vw, 90vw"
                 width="{{ $media['width'] }}" height="{{ $media['height'] }}" loading="lazy" decoding="async" alt="{{ $media['alt'] }}">
                @isset($media['secondary_src'])
                    <img class="product-card__secondary" src="{{ $media['secondary_src'] }}"
                     width="{{ $media['width'] }}" height="{{ $media['height'] }}" loading="lazy" decoding="async" alt="">
                @endisset
            @else
                <span class="catalogue-image-unavailable">Image unavailable</span>
            @endif
            @if ($hover)
                <x-jewellery-hover :src="$hover" />
            @endif
        </span>
        <span class="product-card__label">{{ $piece['title'] }}</span>
    </a>
    @if ($category)
        <p class="product-card__category">{{ $category }}</p>
    @endif
    @foreach (['badge', 'purity_label', 'availability_label', 'display_price'] as $field)
        @isset($piece[$field])
            <p class="product-card__metadata">{{ $piece[$field] }}</p>
        @endisset
    @endforeach
    @isset($piece['variant_count'])
        <p class="product-card__metadata">{{ $piece['variant_count'] }} {{ Str::plural('variant', $piece['variant_count']) }}</p>
    @endisset
    @isset($actions)
        <div class="product-card__actions">{{ $actions }}</div>
    @endisset
</article>
