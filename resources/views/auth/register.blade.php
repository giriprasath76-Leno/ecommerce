@extends('layouts.storefront')

@section('title', 'Create an account · Jewellery Studio')

@section('content')
    <section class="form-card">
        <h1>Create an account</h1>
        @include('partials.messages')
        <form class="form-stack" method="POST" action="{{ route('register.store') }}">
            @csrf
            <label for="name">Name</label>
            <input id="name" name="name" value="{{ old('name') }}" autocomplete="name" required>
            <label for="email">Email address</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="username" required>
            <label for="password">Password</label>
            <input id="password" type="password" name="password" autocomplete="new-password" required>
            <label for="password_confirmation">Confirm password</label>
            <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" required>
            <button class="button">Create account</button>
        </form>
    </section>
@endsection
