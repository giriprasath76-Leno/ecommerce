@extends('layouts.storefront')

@section('title', 'Jewellery Studio · Collection Preview')
@section('description', 'Explore Jewellery Studio’s illustrated collections of rings, earrings, necklaces and bracelets. Browse the design preview without signing in.')

@push('styles')
    @vite('resources/css/catalogue.css')
@endpush

@section('content')
    <section class="sf-hero" aria-labelledby="home-title" data-motion-hero>
        <div class="sf-wrap sf-hero-inner">
            <div class="sf-hero-copy">
                <p class="sf-kicker" data-motion-hero-item>The collection preview</p>
                <h1 id="home-title" data-motion-hero-item>Jewellery Studio</h1>
                <p class="sf-hero-description" data-motion-hero-item>Fluid lines, sculptural forms and the quiet warmth of gold.</p>
                <a class="sf-button sf-button-ivory" href="{{ route('collections.index') }}" data-motion-hero-item>Explore jewellery</a>
            </div>
            <div class="sf-hero-stage" data-motion-hero-media>
                <div class="sf-hero-folio">
                    <div class="sf-hero-folio-heading">The Studio Edit</div>
                    <ul class="sf-hero-pieces" aria-label="Featured design samples">
                        @foreach(config('storefront.pieces', []) as $slug => $piece)
                            <li>
                                <a class="sf-hero-piece" href="{{ route('pieces.show', $slug) }}">
                                    <span class="sf-hero-piece-scene">
                                        <span class="sf-hero-turn">
                                            <img class="sf-hero-object" data-motion-hero-piece src="{{ asset('media/phase-03/hero-objects/'.$piece['image'].'.webp') }}" width="384" height="384" alt="" decoding="async">
                                        </span>
                                    </span>
                                    <span>{{ $piece['title'] }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                    <div class="sf-hero-controls">
                        <button class="sf-hero-replay" type="button" data-motion-hero-replay hidden>Replay jewellery motion</button>
                        <button class="sf-hero-replay" type="button" data-motion-hero-pause hidden>Pause rotation</button>
                    </div>
                </div>
            </div>
            <a class="sf-scroll-link" href="#collections">Discover the collections <span aria-hidden="true">↓</span></a>
        </div>
    </section>

    <section class="sf-section sf-wrap" id="collections" aria-labelledby="collections-title">
        <div class="sf-section-heading" data-motion-reveal>
            <div>
                <p class="sf-kicker">Find your shape</p>
                <h2 id="collections-title">Explore by collection</h2>
            </div>
            <a class="sf-text-link" href="{{ route('collections.index') }}">View all jewellery</a>
        </div>
        <div class="sf-collection-grid" data-motion-reveal>
            @forelse($homepageCategories as $slug => $collection)
                <div class="sf-grid-item" data-motion-item>
                    <x-collection-card :slug="$slug" :collection="$collection" />
                </div>
            @empty
                <p>Collections will appear here when published.</p>
            @endforelse
        </div>
    </section>

    <section class="sf-signature" aria-labelledby="signature-title" data-motion-story>
        <div class="sf-wrap sf-signature-grid">
            <figure class="sf-signature-image">
                <img src="{{ asset('media/phase-03/craft.webp') }}" srcset="{{ asset('media/phase-03/craft-sm.webp') }} 480w, {{ asset('media/phase-03/craft.webp') }} 1024w" sizes="(max-width: 767px) 100vw, 48vw" width="1024" height="1024" alt="Jewellery and tools arranged on a dark work surface" loading="lazy" decoding="async" data-motion-story-image>
            </figure>
            <div class="sf-signature-chapters">
                <div class="sf-chapter" data-motion-story-chapter>
                    <p class="sf-kicker">The signature edit</p>
                    <h2 id="signature-title">The beauty of a curve</h2>
                    <p>One continuous line can change character completely. It can be soft and rounded in a ring, then sweep into a bold profile in an earring.</p>
                    <a class="sf-text-link" href="{{ route('collections.show', 'rings') }}">Explore rings</a>
                </div>
                <div class="sf-chapter" data-motion-story-chapter>
                    <h3>Light across the surface</h3>
                    <p>A polished edge catches a thin line of light. A wider, rounded surface carries the reflection further. Look closely at the way each illustrated design turns.</p>
                    <a class="sf-text-link" href="{{ route('collections.show', 'earrings') }}">Explore earrings</a>
                </div>
            </div>
        </div>
    </section>

    <section class="sf-section sf-wrap" id="featured" aria-labelledby="featured-title">
        <div class="sf-section-heading" data-motion-reveal>
            <div>
                <p class="sf-kicker">The preview edit</p>
                <h2 id="featured-title">Pieces to discover</h2>
                <p class="sf-muted">Illustrative designs and photography for the store preview.</p>
            </div>
            <a class="sf-text-link" href="{{ route('collections.index') }}">Browse the preview</a>
        </div>
        <div class="sf-product-grid" data-motion-reveal>
            @forelse($featuredProducts as $slug => $piece)
                <div class="sf-grid-item" data-motion-item>
                    <x-product-card :slug="$slug" :piece="$piece" />
                </div>
            @empty
                <p>Featured pieces will appear here when published.</p>
            @endforelse
        </div>
    </section>

    <section class="sf-occasion" aria-labelledby="occasion-title" data-motion-reveal>
        <div class="sf-wrap sf-occasion-inner">
            <div>
                <p class="sf-kicker">For the occasion</p>
                <h2 id="occasion-title">Mark the moment</h2>
            </div>
            <div>
                <p>Find a silhouette to build a wedding look around, or get ideas for a piece to give.</p>
                <div class="sf-occasion-links">
                    <a class="sf-text-link" href="{{ route('collections.show', 'earrings') }}">Wedding styling</a>
                    <a class="sf-text-link" href="{{ route('collections.show', 'bracelets') }}">Gift inspiration</a>
                </div>
            </div>
        </div>
    </section>

    <section class="sf-section sf-wrap sf-care" id="craft" aria-labelledby="craft-title" data-motion-reveal>
        <div>
            <p class="sf-kicker">Craft &amp; care</p>
            <h2 id="craft-title">A closer look</h2>
            <p class="sf-muted">What to look for when choosing and caring for jewellery.</p>
        </div>
        <div class="sf-care-notes">
            <details>
                <summary>How the finish shapes a piece</summary>
                <p>Compare how broad faces and narrow edges reflect light. Shape and surface finish can change how the piece reads from different angles.</p>
            </details>
            <details>
                <summary>Weights, purity and certificates</summary>
                <p>Look for item-specific material, weight and hallmark information when shopping. The designs in this preview have no verified product specifications.</p>
            </details>
            <details>
                <summary>Everyday jewellery care</summary>
                <p>Store pieces separately to reduce scratches and tangles. Follow the care guidance for the metal and stones in each piece, especially before using any cleaner.</p>
            </details>
        </div>
    </section>
@endsection
