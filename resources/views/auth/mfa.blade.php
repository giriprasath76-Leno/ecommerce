@extends('layouts.storefront')

@section('title', 'Two-factor authentication · Jewellery Studio')

@section('content')
    <section class="form-card">
        <h1>Two-factor authentication</h1>
        @include('partials.messages')
        @if ($enrollmentKey)
            <p>Add this setup key to an authenticator app, then enter its current six-digit code.</p>
            <p class="my-3 select-all break-all font-mono">{{ $enrollmentKey }}</p>
        @else
            <p>Enter the six-digit code from your authenticator app.</p>
        @endif
        <form class="form-stack" method="POST" action="{{ route('admin.mfa.store') }}">
            @csrf
            <label for="code">Authentication code</label>
            <input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" required>
            <button class="button">Verify</button>
        </form>
    </section>
@endsection
