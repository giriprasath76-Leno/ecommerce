@props(['images'])

@php
    $main = $images->first();
@endphp

<div class="piece-gallery" data-gallery aria-label="Product images" role="group">
    <figure class="piece-gallery__figure">
        <img data-gallery-main src="{{ $main['src'] }}"
             @if($main['srcset']) srcset="{{ $main['srcset'] }}" sizes="(min-width: 850px) 55vw, 95vw" @endif
             width="{{ $main['width'] }}" height="{{ $main['height'] }}"
             alt="{{ $main['alt'] }}" fetchpriority="high" decoding="async">
        @if($main['hover_src'])
            <x-jewellery-hover :src="$main['hover_src']" />
        @endif
        <button type="button" class="piece-gallery__zoom" data-gallery-trigger hidden>Enlarge image</button>
    </figure>

    <div class="piece-gallery__views">
        @foreach($images as $image)
            <a data-gallery-image href="{{ $image['full_src'] }}" data-src="{{ $image['full_src'] }}" data-alt="{{ $image['alt'] }}"
                @if($loop->first) aria-current="true" @endif>
                <span><img src="{{ $image['src'] }}" alt="" width="32" height="32" decoding="async"></span>
                {{ $loop->first ? 'Overview' : 'Image '.$loop->iteration }}
            </a>
        @endforeach
        @if($images->count() === 1)
            <a class="piece-gallery__detail" data-gallery-image data-crop href="{{ $main['full_src'] }}" data-src="{{ $main['full_src'] }}" data-alt="{{ $main['alt'] }} (detail)">
                <span><img src="{{ $main['src'] }}" alt="" width="32" height="32" decoding="async"></span>
                Detail crop
            </a>
        @endif
    </div>
    <p class="piece-gallery__status" data-gallery-status aria-live="polite" aria-atomic="true"></p>

    <dialog class="piece-gallery__dialog" data-gallery-dialog aria-label="Enlarged product image">
        <button type="button" class="piece-gallery__close" data-gallery-close autofocus>Close image</button>
        <p class="piece-gallery__status" data-gallery-status aria-live="polite" aria-atomic="true"></p>
        <div class="piece-gallery__dialog-media">
            <img data-gallery-expanded src="{{ $main['src'] }}" width="{{ $main['width'] }}" height="{{ $main['height'] }}" alt="{{ $main['alt'] }}" loading="lazy" decoding="async">
        </div>
        <div class="piece-gallery__dialog-actions">
            <button type="button" data-gallery-prev>Previous image</button>
            <button type="button" data-gallery-next>Next image</button>
        </div>
    </dialog>
</div>
