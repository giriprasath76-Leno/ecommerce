@extends('layouts.storefront')

@section('title', 'Support & Appointments · Jewellery Studio')

@push('styles')
    @vite('resources/css/catalogue.css')
@endpush

@section('content')
    <div class="catalogue-shell commerce-shell">
        <x-storefront-breadcrumbs :items="[['label' => 'Support & Appointments']]" />
        <h1>Support &amp; appointments</h1>
        <p class="catalogue-note">Submit a jewellery inquiry, request a callback, or book a private studio consultation. Personal contact details are masked in operational logs.</p>
        @include('partials.messages')

        <section class="commerce-panel" aria-labelledby="support-form-heading">
            <h2 id="support-form-heading">Contact the studio</h2>
            <form class="catalogue-filters catalogue-filters--expanded" action="{{ route('support.submit') }}" method="post">
                @csrf
                <div class="catalogue-filter-field">
                    <label for="support-type">Request type</label>
                    <select id="support-type" name="type">
                        <option value="inquiry">General or order inquiry</option>
                        <option value="callback">Request a callback</option>
                        <option value="appointment">Book a studio appointment</option>
                    </select>
                </div>
                <div class="catalogue-filter-field">
                    <label for="support-name">Full name</label>
                    <input id="support-name" name="customer_name" required maxlength="120" value="{{ old('customer_name', auth()->user()?->name) }}">
                </div>
                <div class="catalogue-filter-field">
                    <label for="support-email">Email address</label>
                    <input id="support-email" type="email" name="customer_email" required maxlength="255" value="{{ old('customer_email', auth()->user()?->email) }}">
                </div>
                <div class="catalogue-filter-field">
                    <label for="support-phone">Phone (optional)</label>
                    <input id="support-phone" name="customer_phone" maxlength="24" value="{{ old('customer_phone') }}">
                </div>
                <div class="catalogue-filter-field">
                    <label for="support-order">Order number (optional)</label>
                    <input id="support-order" name="order_number" maxlength="32" value="{{ old('order_number') }}" placeholder="e.g. JW-...">
                </div>
                <div class="catalogue-filter-field">
                    <label for="support-subject">Subject</label>
                    <input id="support-subject" name="subject" required maxlength="180" value="{{ old('subject') }}">
                </div>
                <div class="catalogue-filter-field">
                    <label for="support-message">Message</label>
                    <textarea id="support-message" name="message" required rows="4" maxlength="4000">{{ old('message') }}</textarea>
                </div>
                <div class="catalogue-filter-actions">
                    <button class="catalogue-button">Submit request</button>
                </div>
            </form>
        </section>
    </div>
@endsection
