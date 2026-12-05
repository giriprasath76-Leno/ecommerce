@extends('layouts.storefront')

@section('title', 'Reset password · Jewellery Studio')

@section('content')
    <section class="form-card">
        <h1>Reset password</h1>
        @include('partials.messages')
        <form class="form-stack" method="POST" action="{{ route('password.email') }}">
            @csrf
            <label for="email">Email address</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required>
            <button class="button">Send reset link</button>
        </form>
    </section>
@endsection
