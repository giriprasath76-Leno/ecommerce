@props(['slug', 'collection'])

<a {{ $attributes->class('collection-card') }} href="{{ route('collections.show', $slug) }}">
    <div class="collection-card__image">
        @if($collection['image_url'])
            <img src="{{ $collection['image_url'] }}" width="506" height="506" loading="lazy" decoding="async" alt="">
        @else
            <span class="catalogue-image-unavailable">Image unavailable</span>
        @endif
        @if($collection['hover_src'])
            <x-jewellery-hover :src="$collection['hover_src']" />
        @endif
    </div>
    <span class="collection-card__label">{{ $collection['label'] }}</span>
</a>
