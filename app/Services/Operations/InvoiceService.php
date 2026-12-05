<?php

namespace App\Services\Operations;

use App\Models\CreditNote;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Refund;
use App\Models\User;
use App\Services\Commerce\CommerceException;
use Brick\Math\BigDecimal;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class InvoiceService
{
    public function __construct(
        private SimplePdfGenerator $pdf,
        private OperationsAuditService $audit,
    ) {}

    public function issueForOrder(Order $order, ?User $actor = null, string $triggerEvent = 'payment_captured'): Invoice
    {
        return DB::transaction(function () use ($order, $actor, $triggerEvent): Invoice {
            $locked = Order::query()->with('items')->lockForUpdate()->findOrFail($order->id);
            if ($locked->payment_status !== 'captured') {
                throw new CommerceException('invoice_not_eligible', 'An invoice can only be issued after verified payment capture.', 409);
            }

            $existing = Invoice::query()
                ->where('order_id', $locked->id)
                ->where('trigger_event', $triggerEvent)
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            $now = now()->utc();
            $invoiceNumber = 'INV-'.$now->format('Y').'-'.Str::upper(Str::random(6));
            $snapshot = [
                'invoice_number' => $invoiceNumber,
                'order_number' => $locked->order_number,
                'issued_at' => $now->toISOString(),
                'customer_email' => $locked->customer_email,
                'customer_phone' => $locked->customer_phone,
                'shipping_address' => $locked->shipping_address,
                'billing_address' => $locked->billing_address,
                'currency' => $locked->currency,
                'subtotal' => $locked->subtotal,
                'discount_total' => $locked->discount_total,
                'shipping_total' => $locked->shipping_total,
                'tax_total' => $locked->tax_total,
                'payable_total' => $locked->payable_total,
                'items' => $locked->items->map(fn ($item) => [
                    'sku' => $item->sku,
                    'product_title' => $item->product_title,
                    'variant_label' => $item->variant_label,
                    'purity_label' => $item->purity_label,
                    'gross_weight' => $item->gross_weight,
                    'net_weight' => $item->net_weight,
                    'quantity' => $item->quantity,
                    'line_total' => $item->line_total,
                ])->values()->all(),
            ];

            $pdfLines = [
                'JEWELLERY STUDIO - TAX INVOICE (LOCAL / SANDBOX)',
                'Invoice Number: '.$invoiceNumber,
                'Order Number: '.$locked->order_number,
                'Issued UTC: '.$now->format('Y-m-d H:i:s').' UTC',
                'Customer: '.($locked->billing_address['recipient_name'] ?? '').' ('.$locked->customer_email.')',
                '------------------------------------------------------------',
            ];
            foreach ($snapshot['items'] as $item) {
                $pdfLines[] = sprintf(
                    '%s | %s (%s) x%d | Net %sg | %s %s',
                    $item['sku'],
                    $item['product_title'],
                    $item['purity_label'] ?? 'N/A',
                    $item['quantity'],
                    $item['net_weight'] ?? '0',
                    $locked->currency,
                    $item['line_total'],
                );
            }
            $pdfLines[] = '------------------------------------------------------------';
            $pdfLines[] = 'Subtotal: '.$locked->currency.' '.$locked->subtotal;
            $pdfLines[] = 'Discount: '.$locked->currency.' '.$locked->discount_total;
            $pdfLines[] = 'Shipping: '.$locked->currency.' '.$locked->shipping_total;
            $pdfLines[] = 'Tax: '.$locked->currency.' '.$locked->tax_total;
            $pdfLines[] = 'TOTAL PAYABLE: '.$locked->currency.' '.$locked->payable_total;

            $pdfPath = 'invoices/'.$invoiceNumber.'.pdf';
            Storage::disk('local')->put($pdfPath, $this->pdf->render($pdfLines));

            $invoice = Invoice::create([
                'invoice_number' => $invoiceNumber,
                'order_id' => $locked->id,
                'trigger_event' => $triggerEvent,
                'currency' => $locked->currency,
                'subtotal' => $locked->subtotal,
                'discount_total' => $locked->discount_total,
                'shipping_total' => $locked->shipping_total,
                'tax_total' => $locked->tax_total,
                'payable_total' => $locked->payable_total,
                'snapshot' => $snapshot,
                'pdf_path' => $pdfPath,
                'issued_by' => $actor?->id,
                'issued_at' => $now,
            ]);

            $this->audit->record(
                $actor,
                'invoice_issued',
                'invoice',
                $invoice->id,
                null,
                ['invoice_number' => $invoice->invoice_number, 'order_id' => $locked->id, 'payable_total' => $invoice->payable_total],
                'Issued immutable invoice for captured order '.$locked->order_number,
            );

            return $invoice;
        });
    }

    public function issueCreditNote(
        Invoice $invoice,
        ?Refund $refund,
        string $triggerKey,
        string $amount,
        string $reason,
        User $actor,
    ): CreditNote {
        return DB::transaction(function () use ($invoice, $refund, $triggerKey, $amount, $reason, $actor): CreditNote {
            $existing = CreditNote::query()->where('trigger_key', $triggerKey)->lockForUpdate()->first();
            if ($existing !== null) {
                return $existing;
            }

            $decimal = BigDecimal::of($amount)->toScale(2);
            if (! $decimal->isPositive() || $decimal->isGreaterThan($invoice->payable_total)) {
                throw new CommerceException('invalid_credit_note_amount', 'Credit note amount must be positive and within the invoiced total.');
            }

            $now = now()->utc();
            $number = 'CN-'.$now->format('Y').'-'.Str::upper(Str::random(6));
            $creditNote = CreditNote::create([
                'credit_note_number' => $number,
                'invoice_id' => $invoice->id,
                'refund_id' => $refund?->id,
                'trigger_key' => $triggerKey,
                'amount' => (string) $decimal,
                'currency' => $invoice->currency,
                'reason' => trim($reason),
                'snapshot' => [
                    'credit_note_number' => $number,
                    'invoice_number' => $invoice->invoice_number,
                    'refund_public_id' => $refund?->public_id,
                    'amount' => (string) $decimal,
                    'currency' => $invoice->currency,
                ],
                'issued_by' => $actor->id,
                'issued_at' => $now,
            ]);

            $this->audit->record(
                $actor,
                'credit_note_issued',
                'credit_note',
                $creditNote->id,
                null,
                ['credit_note_number' => $number, 'invoice_id' => $invoice->id, 'amount' => (string) $decimal],
                $reason,
            );

            return $creditNote;
        });
    }
}
