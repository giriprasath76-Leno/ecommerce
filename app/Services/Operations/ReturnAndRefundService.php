<?php

namespace App\Services\Operations;

use App\Models\InventoryBalance;
use App\Models\InventoryPiece;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaymentAttempt;
use App\Models\Refund;
use App\Models\ReturnItem;
use App\Models\ReturnRequest;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\Commerce\CommerceException;
use App\Services\InventoryService;
use Brick\Math\BigDecimal;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ReturnAndRefundService
{
    public function __construct(
        private InventoryService $inventory,
        private InvoiceService $invoices,
        private OperationsAuditService $audit,
    ) {}

    /**
     * @param  list<array{order_item_id: int, quantity: int}>  $items
     * @param  list<string>  $evidencePaths
     */
    public function submitReturn(
        Order $order,
        ?User $actor,
        array $items,
        string $reason,
        array $evidencePaths = [],
        bool $isDefective = false,
        bool $isCustomOrEngraved = false,
    ): ReturnRequest {
        if ($items === []) {
            throw new CommerceException('empty_return_items', 'Select at least one delivered item to return.');
        }

        return DB::transaction(function () use ($order, $actor, $items, $reason, $evidencePaths, $isDefective, $isCustomOrEngraved): ReturnRequest {
            $lockedOrder = Order::query()->with('items')->lockForUpdate()->findOrFail($order->id);
            if ($lockedOrder->status !== 'delivered') {
                throw new CommerceException('return_order_not_delivered', 'Returns can only be requested for delivered orders.', 409);
            }

            foreach ($items as $entry) {
                /** @var OrderItem|null $orderItem */
                $orderItem = $lockedOrder->items->firstWhere('id', (int) $entry['order_item_id']);
                $qty = (int) $entry['quantity'];
                if ($orderItem === null || $qty < 1) {
                    throw new CommerceException('invalid_return_item', 'Return item does not belong to this order.');
                }

                $alreadyReturned = (int) ReturnItem::query()
                    ->where('order_item_id', $orderItem->id)
                    ->whereHas('returnRequest', fn ($q) => $q->whereNotIn('status', ['rejected']))
                    ->sum('quantity');

                if ($alreadyReturned + $qty > $orderItem->quantity) {
                    throw new CommerceException('return_quantity_exceeded', 'Return quantity exceeds eligible delivered quantity for '.$orderItem->sku.'.', 409);
                }
            }

            // Custom/engraved items are excluded unless escalated as defective goods.
            $autoRejected = $isCustomOrEngraved && ! $isDefective;

            $return = ReturnRequest::create([
                'public_id' => (string) Str::uuid(),
                'order_id' => $lockedOrder->id,
                'user_id' => $actor?->id,
                'reason' => trim($reason),
                'is_defective' => $isDefective,
                'is_custom_or_engraved' => $isCustomOrEngraved,
                'status' => $autoRejected ? 'rejected' : 'requested',
                'evidence_paths' => $evidencePaths,
                'resolution_notes' => $autoRejected
                    ? 'Excluded by custom/engraved return policy (non-defective).'
                    : ($isDefective ? 'Escalated for defective-goods review.' : null),
            ]);

            foreach ($items as $entry) {
                ReturnItem::create([
                    'return_request_id' => $return->id,
                    'order_item_id' => (int) $entry['order_item_id'],
                    'quantity' => (int) $entry['quantity'],
                    'inspection_status' => 'pending',
                ]);
            }

            $this->audit->record(
                $actor,
                'return_requested',
                'return_request',
                $return->id,
                null,
                ['status' => $return->status, 'is_defective' => $isDefective, 'is_custom_or_engraved' => $isCustomOrEngraved],
                $reason,
            );

            return $return->fresh('items');
        });
    }

    public function reviewReturn(ReturnRequest $return, User $reviewer, string $decision, string $notes): ReturnRequest
    {
        if (! in_array($decision, ['approved', 'rejected'], true)) {
            throw new CommerceException('invalid_decision', 'Return review decision must be approved or rejected.');
        }

        return DB::transaction(function () use ($return, $reviewer, $decision, $notes): ReturnRequest {
            $locked = ReturnRequest::query()->lockForUpdate()->findOrFail($return->id);
            if (! in_array($locked->status, ['requested', 'reviewed'], true)) {
                throw new CommerceException('invalid_return_transition', 'This return cannot be reviewed in status '.$locked->status.'.', 409);
            }

            $before = ['status' => $locked->status];
            $locked->status = $decision;
            $locked->resolution_notes = trim($notes);
            $locked->reviewed_by = $reviewer->id;
            $locked->save();

            $this->audit->record($reviewer, 'return_'.$decision, 'return_request', $locked->id, $before, ['status' => $decision], $notes);

            return $locked->fresh('items');
        });
    }

    public function markReceived(ReturnRequest $return, User $staff, string $notes = 'Returned parcel received for inspection'): ReturnRequest
    {
        return DB::transaction(function () use ($return, $staff, $notes): ReturnRequest {
            $locked = ReturnRequest::query()->lockForUpdate()->findOrFail($return->id);
            if ($locked->status !== 'approved') {
                throw new CommerceException('invalid_return_transition', 'Only approved returns can be marked received.', 409);
            }

            $locked->status = 'received';
            $locked->save();
            $this->audit->record($staff, 'return_received', 'return_request', $locked->id, ['status' => 'approved'], ['status' => 'received'], $notes);

            return $locked->fresh('items');
        });
    }

    public function inspectItem(ReturnItem $item, User $inspector, string $disposition, string $notes): ReturnItem
    {
        if (! in_array($disposition, ['restockable', 'damaged', 'quarantined'], true)) {
            throw new CommerceException('invalid_disposition', 'Inspection disposition must be restockable, damaged, or quarantined.');
        }

        return DB::transaction(function () use ($item, $inspector, $disposition, $notes): ReturnItem {
            $lockedItem = ReturnItem::query()->with(['returnRequest', 'orderItem.variant'])->lockForUpdate()->findOrFail($item->id);
            $return = ReturnRequest::query()->lockForUpdate()->findOrFail($lockedItem->return_request_id);

            if (! in_array($return->status, ['received', 'inspected'], true)) {
                throw new CommerceException('return_not_received', 'Items can only be inspected after physical receipt.', 409);
            }

            if ($lockedItem->disposition_event_key !== null) {
                throw new CommerceException('disposition_already_committed', 'Inspection disposition has already been committed for this return item.', 409);
            }

            $dispositionKey = hash('sha256', 'return-inspection|'.$lockedItem->id.'|'.$disposition);
            $variant = $lockedItem->orderItem->variant;

            // Restock into available stock ONLY when inspection passes as restockable.
            // Damaged or quarantined items NEVER re-enter sellable available stock.
            if ($disposition === 'restockable') {
                if ($variant->stock_mode === 'serialized') {
                    $piece = InventoryPiece::query()
                        ->where('variant_id', $variant->id)
                        ->where('state', 'sold')
                        ->orderBy('id')
                        ->lockForUpdate()
                        ->first();
                    if ($piece !== null) {
                        $piece->state = 'available';
                        $piece->save();
                        $lockedItem->inventory_piece_id = $piece->id;
                    }
                    $this->adjustReturnBalance($variant->id, $lockedItem->quantity, restock: true, actor: $inspector, key: $dispositionKey, reason: 'Return inspection restock: '.$notes);
                } else {
                    $this->inventory->adjust(
                        $variant,
                        'return-restock-'.$lockedItem->id.'-'.substr($dispositionKey, 0, 12),
                        'receive',
                        $lockedItem->quantity,
                        'Authorized return inspection restock: '.$notes,
                        $inspector,
                    );
                }
            } else {
                if ($variant->stock_mode === 'serialized') {
                    $piece = InventoryPiece::query()
                        ->where('variant_id', $variant->id)
                        ->where('state', 'sold')
                        ->orderBy('id')
                        ->lockForUpdate()
                        ->first();
                    if ($piece !== null) {
                        $piece->state = 'quarantined';
                        $piece->save();
                        $lockedItem->inventory_piece_id = $piece->id;
                    }
                }
                $this->adjustReturnBalance($variant->id, $lockedItem->quantity, restock: false, actor: $inspector, key: $dispositionKey, reason: 'Return quarantined after inspection: '.$notes);
            }

            $lockedItem->inspection_status = $disposition;
            $lockedItem->inspection_notes = trim($notes);
            $lockedItem->inspected_by = $inspector->id;
            $lockedItem->inspected_at = now()->utc();
            $lockedItem->disposition_event_key = $dispositionKey;
            $lockedItem->save();

            $return->status = 'inspected';
            $return->save();

            $this->audit->record(
                $inspector,
                'return_inspected',
                'return_item',
                $lockedItem->id,
                ['inspection_status' => 'pending'],
                ['inspection_status' => $disposition, 'variant_id' => $variant->id],
                $notes,
            );

            return $lockedItem->fresh();
        });
    }

    public function initiateRefund(
        Order $order,
        string $amount,
        string $reason,
        string $idempotencyKey,
        User $approver,
        ?ReturnRequest $returnRequest = null,
    ): Refund {
        if (strlen(trim($idempotencyKey)) < 12 || strlen(trim($idempotencyKey)) > 128) {
            throw new CommerceException('invalid_idempotency_key', 'A valid refund idempotency key is required.');
        }

        $keyHash = hash('sha256', $order->id.'|'.trim($idempotencyKey));
        $requested = BigDecimal::of($amount)->toScale(2);
        if (! $requested->isPositive()) {
            throw new CommerceException('invalid_refund_amount', 'Refund amount must be positive.');
        }

        return DB::transaction(function () use ($order, $requested, $reason, $keyHash, $approver, $returnRequest): Refund {
            $lockedOrder = Order::query()->with('capture')->lockForUpdate()->findOrFail($order->id);
            $existing = Refund::query()->where('idempotency_key_hash', $keyHash)->lockForUpdate()->first();
            if ($existing !== null) {
                return $existing;
            }

            $capture = $lockedOrder->capture;
            if ($capture === null || $lockedOrder->payment_status !== 'captured') {
                throw new CommerceException('order_not_captured', 'Refunds require a verified captured payment.', 409);
            }

            $attempt = PaymentAttempt::query()->lockForUpdate()->findOrFail($capture->payment_attempt_id);

            // Serialize all in-flight and completed refunds against captured amount (TM-06).
            $alreadyCommitted = Refund::query()
                ->where('payment_attempt_id', $attempt->id)
                ->whereIn('status', ['pending', 'approved', 'succeeded'])
                ->lockForUpdate()
                ->pluck('amount')
                ->reduce(fn (BigDecimal $sum, string $val) => $sum->plus($val), BigDecimal::zero());

            if ($alreadyCommitted->plus($requested)->isGreaterThan($capture->captured_amount)) {
                throw new CommerceException(
                    'refund_cap_exceeded',
                    'Refund exceeds captured amount (captured: '.$capture->captured_amount.', committed refunds: '.$alreadyCommitted->toScale(2).').',
                    409,
                );
            }

            $now = now()->utc();
            $refund = Refund::create([
                'public_id' => (string) Str::uuid(),
                'order_id' => $lockedOrder->id,
                'payment_attempt_id' => $attempt->id,
                'return_request_id' => $returnRequest?->id,
                'amount' => (string) $requested,
                'currency' => $capture->currency,
                'reason' => trim($reason),
                'status' => 'succeeded',
                'idempotency_key_hash' => $keyHash,
                'provider_refund_id' => 'sbx_rfnd_'.Str::lower(Str::random(16)),
                'approved_by' => $approver->id,
                'processed_at' => $now,
            ]);

            if ($returnRequest !== null) {
                $lockedReturn = ReturnRequest::query()->lockForUpdate()->find($returnRequest->id);
                if ($lockedReturn !== null) {
                    $lockedReturn->status = 'closed';
                    $lockedReturn->save();
                }
            }

            $invoice = Invoice::query()->where('order_id', $lockedOrder->id)->first();
            if ($invoice !== null) {
                $this->invoices->issueCreditNote(
                    $invoice,
                    $refund,
                    'refund:'.$refund->public_id,
                    (string) $requested,
                    $reason,
                    $approver,
                );
            }

            $this->audit->record(
                $approver,
                'refund_succeeded',
                'refund',
                $refund->id,
                null,
                ['order_id' => $lockedOrder->id, 'amount' => (string) $requested, 'provider_refund_id' => $refund->provider_refund_id],
                $reason,
            );

            return $refund;
        }, attempts: 3);
    }

    private function adjustReturnBalance(
        int $variantId,
        int $quantity,
        bool $restock,
        User $actor,
        string $key,
        string $reason,
    ): void {
        $balance = InventoryBalance::query()->lockForUpdate()->find($variantId)
            ?? InventoryBalance::create(['variant_id' => $variantId]);
        $before = $balance->only(['available', 'reserved', 'sold', 'quarantined']);
        if ($restock) {
            $balance->available += $quantity;
        } else {
            $balance->quarantined += $quantity;
        }
        $balance->save();

        StockMovement::create([
            'variant_id' => $variantId,
            'actor_id' => $actor->id,
            'event_key' => $key,
            'action' => $restock ? 'return_restock' : 'return_quarantine',
            'quantity_delta' => $restock ? $quantity : 0,
            'reason' => $reason,
            'before' => $before,
            'after' => $balance->only(['available', 'reserved', 'sold', 'quarantined']),
        ]);
    }
}
