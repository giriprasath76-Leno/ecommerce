@extends('layouts.storefront')

@section('title', 'Choose a new password · Jewellery Studio')

@section('content')
    <section class="form-card">
        <h1>Choose a new password</h1>
        @include('partials.messages')
        <form class="form-stack" method="POST" action="{{ route('password.update') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token ?? request()->route('token') }}">
            <label for="email">Email address</label>
            <input id="email" type="email" name="email" value="{{ old('email', request('email')) }}" autocomplete="username" required>
            <label for="password">New password</label>
            <input id="password" type="password" name="password" autocomplete="new-password" required>
            <label for="password_confirmation">Confirm password</label>
            <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" required>
            <button class="button">Update password</button>
        </form>
    </section>
@endsection
