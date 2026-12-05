@extends('layouts.storefront')

@section('title', 'Verify email · Jewellery Studio')

@section('content')
    <section class="form-card">
        <h1>Verify your email address</h1>
        @include('partials.messages')
        <p>Open the verification link sent to your email address.</p>
        <form class="form-stack" method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button class="button">Resend verification email</button>
        </form>
    </section>
@endsection
