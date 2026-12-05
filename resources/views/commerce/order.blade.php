@extends('layouts.storefront')

@section('title', 'Order '.$order->order_number.' · Jewellery Studio')
@section('robots', 'noindex, nofollow')

@push('styles')
    @vite('resources/css/catalogue.css')
@endpush

@section('content')
    <div class="catalogue-shell commerce-shell">
        <x-storefront-breadcrumbs :items="[['label' => 'Collections', 'url' => route('collections.index')], ['label' => 'Order '.$order->order_number]]" />
        <h1>Order {{ $order->order_number }}</h1>
        @include('partials.messages')

        @if($pendingNotice && $order->payment_status !== 'captured')
            <p class="catalogue-note" role="status">Payment confirmation is pending verified gateway settlement. Refresh once the payment webhook is processed.</p>
        @endif

        <section class="commerce-panel" aria-labelledby="order-status-heading">
            <h2 id="order-status-heading">Order summary</h2>
            <x-product-specifications :specifications="[
                'Order number' => $order->order_number,
                'Order status' => ucfirst(str_replace('_', ' ', $order->status)),
                'Payment status' => ucfirst($order->payment_status),
                'Shipment status' => ucfirst($order->shipment_status),
                'Reservation state' => ucfirst($order->stockReservation?->state ?? 'unknown'),
                'Subtotal' => $order->currency.' '.$order->subtotal,
                'Discount' => $order->currency.' '.$order->discount_total,
                'Shipping' => $order->currency.' '.$order->shipping_total,
                'Tax' => $order->currency.' '.$order->tax_total,
                'Total payable' => $order->currency.' '.$order->payable_total,
            ]" />

            @if($order->invoices->isNotEmpty())
                <div class="commerce-actions">
                    <a class="catalogue-button" href="{{ route('orders.invoice', $order->order_number) }}">Download tax invoice ({{ $order->invoices->first()->invoice_number }})</a>
                </div>
            @endif

            @if($order->status === 'pending_payment' && $order->payment_status !== 'captured')
                <div class="commerce-actions">
                    @php($latestAttempt = $order->paymentAttempts->first())
                    @if($latestAttempt && $order->stockReservation?->state === 'active')
                        <a class="catalogue-button" href="{{ $latestAttempt->checkout_url }}">Continue to hosted sandbox payment</a>
                    @endif
                    <form action="{{ route('orders.cancel', $order->order_number) }}" method="post">
                        @csrf
                        <button class="catalogue-button catalogue-button--secondary">Cancel unpaid order</button>
                    </form>
                </div>
            @endif
        </section>

        <section class="commerce-panel" aria-labelledby="order-items-heading">
            <h2 id="order-items-heading">Frozen order items</h2>
            @foreach($order->items as $item)
                <article class="commerce-row">
                    <div>
                        <p><strong>{{ $item->product_title }}</strong> — {{ $item->variant_label }}</p>
                        <p class="catalogue-note">SKU: {{ $item->sku }} · Qty: {{ $item->quantity }}{{ $item->purity_label ? ' · '.$item->purity_label : '' }}{{ $item->net_weight ? ' · Net '.$item->net_weight.' g' : '' }}</p>
                    </div>
                    <div><strong>{{ $order->currency }} {{ $item->line_total }}</strong></div>
                </article>
            @endforeach
        </section>
    </div>
@endsection
