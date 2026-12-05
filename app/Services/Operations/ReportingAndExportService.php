<?php

namespace App\Services\Operations;

use App\Models\InventoryBalance;
use App\Models\Order;
use App\Models\OrderCapture;
use App\Models\PaymentException;
use App\Models\Refund;
use App\Models\User;
use Brick\Math\BigDecimal;

class ReportingAndExportService
{
    public function __construct(private OperationsAuditService $audit) {}

    /** @return array<string, mixed> */
    public function summary(): array
    {
        $capturedTotal = OrderCapture::query()
            ->pluck('captured_amount')
            ->reduce(fn (BigDecimal $sum, string $v) => $sum->plus($v), BigDecimal::zero());

        $refundedTotal = Refund::query()
            ->where('status', 'succeeded')
            ->pluck('amount')
            ->reduce(fn (BigDecimal $sum, string $v) => $sum->plus($v), BigDecimal::zero());

        $netSales = $capturedTotal->minus($refundedTotal)->toScale(2);

        return [
            'currency' => 'INR',
            'orders_total' => Order::query()->count(),
            'orders_confirmed' => Order::query()->whereIn('status', ['confirmed', 'processing', 'shipped', 'delivered'])->count(),
            'orders_cancelled' => Order::query()->where('status', 'cancelled')->count(),
            'captured_total' => (string) $capturedTotal->toScale(2),
            'refunded_total' => (string) $refundedTotal->toScale(2),
            'net_sales_total' => (string) $netSales,
            'open_payment_exceptions' => PaymentException::query()->where('status', 'open')->count(),
            'stock_available_units' => (int) InventoryBalance::query()->sum('available'),
            'stock_reserved_units' => (int) InventoryBalance::query()->sum('reserved'),
            'stock_sold_units' => (int) InventoryBalance::query()->sum('sold'),
            'stock_quarantined_units' => (int) InventoryBalance::query()->sum('quarantined'),
        ];
    }

    public function exportOrdersCsv(User $actor, string $reason = 'Authorized finance orders export'): string
    {
        $orders = Order::query()->with(['capture', 'refunds'])->orderByDesc('id')->limit(5000)->get();
        $stream = fopen('php://temp', 'r+');
        fputcsv($stream, [
            'Order Number',
            'Status',
            'Payment Status',
            'Customer Name',
            'Customer Email',
            'Currency',
            'Payable Total',
            'Captured Total',
            'Refunded Total',
            'Created UTC',
        ]);

        foreach ($orders as $order) {
            $refunded = $order->refunds
                ->where('status', 'succeeded')
                ->reduce(fn (BigDecimal $sum, Refund $r) => $sum->plus($r->amount), BigDecimal::zero())
                ->toScale(2);

            fputcsv($stream, array_map([$this, 'neutralizeCsvCell'], [
                $order->order_number,
                $order->status,
                $order->payment_status,
                (string) ($order->shipping_address['recipient_name'] ?? ''),
                $order->customer_email,
                $order->currency,
                (string) $order->payable_total,
                (string) ($order->capture?->captured_amount ?? '0.00'),
                (string) $refunded,
                $order->created_at?->utc()->toISOString() ?? '',
            ]));
        }

        rewind($stream);
        $csv = stream_get_contents($stream) ?: '';
        fclose($stream);

        $this->audit->record(
            $actor,
            'report_csv_exported',
            'orders_export',
            'orders',
            null,
            ['row_count' => $orders->count()],
            $reason,
        );

        return $csv;
    }

    public function neutralizeCsvCell(string $value): string
    {
        $trimmedLeft = ltrim($value, " \t\r\n");
        if ($trimmedLeft !== '' && in_array($trimmedLeft[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
