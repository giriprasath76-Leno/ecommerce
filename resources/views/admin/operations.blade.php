@extends('layouts.admin')

@section('title', 'Operations & Reporting')

@section('content')
    <h1 class="mb-5 text-3xl">Operations &amp; reporting</h1>
    <p class="mb-5">
        <a class="mr-4 underline" href="{{ route('admin') }}">Dashboard</a>
        <a class="mr-4 underline" href="{{ route('admin.catalogue') }}">Catalogue workspace</a>
        @if($canExport)
            <a class="underline" href="{{ route('admin.operations.export') }}">Download formula-safe orders CSV</a>
        @endif
    </p>

    @if($summary)
        <section class="panel mb-6" aria-labelledby="ops-summary-heading">
            <h2 id="ops-summary-heading" class="mb-3 text-xl font-semibold">Finance &amp; inventory summary ({{ $summary['currency'] }})</h2>
            <ul>
                <li>Orders total: <strong>{{ $summary['orders_total'] }}</strong> (confirmed: {{ $summary['orders_confirmed'] }}, cancelled: {{ $summary['orders_cancelled'] }})</li>
                <li>Captured revenue: <strong>{{ $summary['currency'] }} {{ $summary['captured_total'] }}</strong></li>
                <li>Succeeded refunds: <strong>{{ $summary['currency'] }} {{ $summary['refunded_total'] }}</strong></li>
                <li>Net sales: <strong>{{ $summary['currency'] }} {{ $summary['net_sales_total'] }}</strong></li>
                <li>Open payment exceptions: <strong>{{ $summary['open_payment_exceptions'] }}</strong></li>
                <li>Stock units — available: {{ $summary['stock_available_units'] }}, reserved: {{ $summary['stock_reserved_units'] }}, sold: {{ $summary['stock_sold_units'] }}, quarantined: {{ $summary['stock_quarantined_units'] }}</li>
            </ul>
        </section>
    @endif

    @if($orders->isNotEmpty())
        <section class="panel mb-6" aria-labelledby="ops-orders-heading">
            <h2 id="ops-orders-heading" class="mb-3 text-xl font-semibold">Recent orders</h2>
            <ul>
                @foreach($orders as $order)
                    <li class="mb-2">
                        <strong>{{ $order->order_number }}</strong> — {{ $order->status }} / payment: {{ $order->payment_status }} / {{ $order->currency }} {{ $order->payable_total }}
                        @if($order->invoices->first())
                            · <a class="underline" href="{{ route('admin.operations.invoice', $order->invoices->first()) }}">Invoice {{ $order->invoices->first()->invoice_number }}</a>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @if($exceptions->isNotEmpty())
        <section class="panel mb-6" aria-labelledby="ops-exc-heading">
            <h2 id="ops-exc-heading" class="mb-3 text-xl font-semibold">Payment reconciliation exceptions</h2>
            <ul>
                @foreach($exceptions as $exception)
                    <li>#{{ $exception->id }} — {{ $exception->reason_code }} ({{ $exception->status }}): {{ $exception->details }}</li>
                @endforeach
            </ul>
        </section>
    @endif

    @if($tickets->isNotEmpty())
        <section class="panel mb-6" aria-labelledby="ops-tickets-heading">
            <h2 id="ops-tickets-heading" class="mb-3 text-xl font-semibold">Support tickets</h2>
            <ul>
                @foreach($tickets as $ticket)
                    <li>{{ $ticket->reference }} ({{ $ticket->type }}, {{ $ticket->status }}) — {{ $ticket->subject }}</li>
                @endforeach
            </ul>
        </section>
    @endif

    @if($notifications->isNotEmpty())
        <section class="panel mb-6" aria-labelledby="ops-notif-heading">
            <h2 id="ops-notif-heading" class="mb-3 text-xl font-semibold">Transactional notification outbox</h2>
            <ul>
                @foreach($notifications as $notification)
                    <li>{{ $notification->event_key }} — {{ $notification->status }} (attempts: {{ $notification->attempts }}, recipient: {{ $notification->recipient_masked }})</li>
                @endforeach
            </ul>
        </section>
    @endif
@endsection
