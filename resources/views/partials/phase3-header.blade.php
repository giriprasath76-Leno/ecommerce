@php($navCategories = app(\App\Services\PublicCatalogue::class)->categories())

<header class="sf-header" data-storefront-header>
    <div class="sf-header-row sf-wrap">
        <details class="sf-mobile-menu sf-disclosure" data-mobile-nav>
            <summary>
                <span data-store-icon="Menu" aria-hidden="true"></span>
                <span>Menu</span>
            </summary>
            <nav class="sf-menu-panel" aria-label="Mobile navigation">
                <a href="{{ route('collections.index') }}">All jewellery</a>
                @foreach($navCategories as $slug => $collection)
                    <a href="{{ route('collections.show', $slug) }}">{{ $collection->label }}</a>
                @endforeach
                <a href="{{ route('home') }}#craft">Craft &amp; care</a>
                <a href="{{ route('cart.show') }}">Shopping bag</a>
            </nav>
        </details>

        <a class="sf-brand" href="{{ route('home') }}">
            <span class="sf-brand-mark" aria-hidden="true"></span>
            <span>Jewellery Studio</span>
        </a>

        <nav class="sf-desktop-nav" aria-label="Main navigation">
            <a href="{{ route('collections.index') }}">All jewellery</a>
            <details class="sf-disclosure sf-categories">
                <summary>Collections <span data-store-icon="ChevronDown" aria-hidden="true"></span></summary>
                <div class="sf-menu-panel sf-category-panel">
                    @foreach($navCategories as $slug => $collection)
                        <a href="{{ route('collections.show', $slug) }}">{{ $collection->label }}</a>
                    @endforeach
                </div>
            </details>
            <a href="{{ route('home') }}#craft">Craft &amp; care</a>
        </nav>

        <div class="sf-header-actions">
            <details class="sf-disclosure sf-search">
                <summary><span data-store-icon="Search" aria-hidden="true"></span><span>Search</span></summary>
                <form class="sf-menu-panel sf-search-form" action="{{ route('collections.index') }}" method="GET" role="search" aria-label="Search the preview">
                    <label for="storefront-search">Search jewellery</label>
                    <div class="sf-search-fields">
                        <input type="search" name="q" id="storefront-search" placeholder="e.g. ring" value="{{ request()->query('q') instanceof \Stringable || is_string(request()->query('q')) ? request()->query('q') : '' }}">
                        <button class="sf-button sf-button-dark">Search</button>
                    </div>
                </form>
            </details>
            <a href="{{ route('cart.show') }}" class="sf-account-link">Bag</a>
            @auth
                <a href="{{ route('account') }}" class="sf-account-link">Account</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="sf-logout">Sign out</button>
                </form>
            @else
                <a href="{{ route('login') }}" class="sf-account-link">Sign in</a>
            @endauth
        </div>
    </div>
</header>
