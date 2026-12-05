@extends('layouts.storefront')

@section('title', 'Hosted Sandbox Payment · Jewellery Studio')
@section('robots', 'noindex, nofollow')

@push('styles')
    @vite('resources/css/catalogue.css')
@endpush

@section('content')
    <div class="catalogue-shell commerce-shell">
        <h1>Hosted payment sandbox</h1>
        <p class="catalogue-note">Development sandbox only. No real money is charged and no card PAN or CVV data is collected or stored.</p>
        @include('partials.messages')

        <section class="commerce-panel" aria-labelledby="sandbox-payment-heading">
            <h2 id="sandbox-payment-heading">Payment session details</h2>
            <x-product-specifications :specifications="[
                'Provider' => $attempt->provider,
                'Provider order reference' => $attempt->provider_order_id,
                'Order number' => $order->order_number,
                'Amount' => $attempt->currency.' '.$attempt->expected_amount,
                'Status' => ucfirst($attempt->status),
                'Reservation expires' => $order->stockReservation?->expires_at?->utc()->format('j M Y, H:i').' UTC',
            ]" />

            <div class="commerce-actions">
                <form action="{{ route('payments.sandbox.simulate', $attempt->public_id) }}" method="post">
                    @csrf
                    <input type="hidden" name="outcome" value="captured">
                    <button class="catalogue-button">Simulate verified sandbox payment</button>
                </form>
                <form action="{{ route('payments.sandbox.simulate', $attempt->public_id) }}" method="post">
                    @csrf
                    <input type="hidden" name="outcome" value="redirect_only">
                    <button class="catalogue-button catalogue-button--secondary">Return without webhook (pending state)</button>
                </form>
                <form action="{{ route('payments.sandbox.simulate', $attempt->public_id) }}" method="post">
                    @csrf
                    <input type="hidden" name="outcome" value="failed">
                    <button class="catalogue-button catalogue-button--secondary">Simulate failed payment</button>
                </form>
            </div>
        </section>
    </div>
@endsection
