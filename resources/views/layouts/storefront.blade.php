<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('app.name'))</title>
    <meta name="description" content="@yield('description', 'Discover the Jewellery Studio design preview and explore illustrated jewellery collections.')">
    @if(request()->routeIs('home', 'collections.*', 'edits.show', 'pieces.show'))
        <link rel="canonical" href="{{ url()->current() }}">
        <meta property="og:type" content="website">
        <meta property="og:title" content="@yield('title', config('app.name'))">
        <meta property="og:description" content="@yield('description', 'Discover the Jewellery Studio design preview and explore illustrated jewellery collections.')">
        <meta property="og:url" content="{{ url()->current() }}">
        <meta property="og:image" content="@yield('social-image', asset('media/phase-03/hero.webp'))">
    @endif
    <meta name="robots" content="@yield('robots', 'noindex, nofollow')">
    @stack('metadata')
    @vite(['resources/css/app.css', 'resources/css/storefront.css', 'resources/js/storefront.ts'])
    @stack('styles')
</head>
<body class="sf">
    <a class="skip-link" href="#main">Skip to content</a>
    @include('partials.phase3-header')
    <main id="main" tabindex="-1">@yield('content')</main>
    @include('partials.phase3-footer')
</body>
</html>
