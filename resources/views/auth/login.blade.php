@extends('layouts.storefront')

@section('title', 'Sign in · Jewellery Studio')

@section('content')
    <section class="form-card">
        <h1>{{ ($staff ?? false) ? 'Staff sign in' : 'Sign in' }}</h1>
        @include('partials.messages')
        <form class="form-stack" method="POST" action="{{ route(($staff ?? false) ? 'admin.login.store' : 'login.store') }}">
            @csrf
            <label for="email">Email address</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="username" required>
            <label for="password">Password</label>
            <input id="password" type="password" name="password" autocomplete="current-password" required>
            <button class="button">Sign in</button>
        </form>
        <p><a href="{{ route('password.request') }}">Forgot password?</a></p>
        @unless ($staff ?? false)
            <p><a href="{{ route('register') }}">Create an account</a></p>
        @endunless
    </section>
@endsection
