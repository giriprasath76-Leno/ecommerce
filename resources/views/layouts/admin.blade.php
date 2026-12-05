<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Staff portal') · Jewellery Studio</title>
    @vite('resources/css/app.css')
    @stack('assets')
</head>
<body class="admin-shell">
    <a class="skip-link" href="#main">Skip to content</a>
    <header class="site-header">
        <a class="wordmark" href="{{ url('/admin') }}">Staff portal</a>
        <nav aria-label="Staff navigation">
            <a href="{{ url('/') }}">Storefront</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button>Sign out</button>
            </form>
        </nav>
    </header>
    <main id="main" class="admin-content" tabindex="-1">@yield('content')</main>
</body>
</html>
