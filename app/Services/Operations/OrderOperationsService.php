<?php

namespace App\Services\Operations;

use App\Models\CustodyEvent;
use App\Models\Order;
use App\Models\OrderEvent;
use App\Models\Shipment;
use App\Models\ShipmentApproval;
use App\Models\User;
use App\Services\Commerce\CommerceException;
use Brick\Math\BigDecimal;
use Illuminate\Support\Facades\DB;

class OrderOperationsService
{
    private const ALLOWED_TRANSITIONS = [
        'pending_payment' => ['cancelled'],
        'confirmed' => ['processing', 'cancelled'],
        'processing' => ['shipped'],
        'shipped' => ['delivered'],
        'delivered' => [],
        'cancelled' => [],
    ];

    public function __construct(private OperationsAuditService $audit) {}

    public function transitionOrder(Order $order, string $targetStatus, User $actor, string $reason): Order
    {
        return DB::transaction(function () use ($order, $targetStatus, $actor, $reason): Order {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            $allowed = self::ALLOWED_TRANSITIONS[$locked->status] ?? [];
            if (! in_array($targetStatus, $allowed, true)) {
                throw new CommerceException(
                    'invalid_order_transition',
                    'Cannot transition order from '.$locked->status.' to '.$targetStatus.'.',
                    409,
                );
            }

            $before = ['status' => $locked->status];
            $from = $locked->status;
            $locked->status = $targetStatus;
            $locked->save();

            OrderEvent::create([
                'order_id' => $locked->id,
                'actor_id' => $actor->id,
                'event_type' => 'status_transition',
                'from_status' => $from,
                'to_status' => $targetStatus,
                'reason' => trim($reason),
                'created_at' => now()->utc(),
            ]);

            $this->audit->record($actor, 'order_transition', 'order', $locked->id, $before, ['status' => $targetStatus], $reason);

            return $locked->fresh(['events', 'shipments']);
        });
    }

    public function packOrder(Order $order, User $actor, string $carrier, string $notes = 'Packed and sealed for insured transit'): Shipment
    {
        return DB::transaction(function () use ($order, $actor, $carrier, $notes): Shipment {
            $locked = Order::query()->with(['stockReservation', 'items'])->lockForUpdate()->findOrFail($order->id);
            if ($locked->payment_status !== 'captured' || ! in_array($locked->status, ['confirmed', 'processing'], true)) {
                throw new CommerceException('order_not_packable', 'Only captured confirmed orders can be packed for dispatch.', 409);
            }

            $threshold = BigDecimal::of((string) config('operations.high_value_approval_threshold', '50000.00'));
            $requiresApproval = BigDecimal::of($locked->payable_total)->isGreaterThanOrEqualTo($threshold);

            $shipment = Shipment::create([
                'order_id' => $locked->id,
                'direction' => 'outbound',
                'carrier' => trim($carrier),
                'insured_value' => $locked->payable_total,
                'high_value_approval_required' => $requiresApproval,
                'status' => 'packed',
            ]);

            $pieceIds = DB::table('stock_reservation_pieces')
                ->join('stock_reservation_lines', 'stock_reservation_lines.id', '=', 'stock_reservation_pieces.stock_reservation_line_id')
                ->where('stock_reservation_lines.stock_reservation_id', $locked->stock_reservation_id)
                ->pluck('stock_reservation_pieces.inventory_piece_id');

            if ($pieceIds->isEmpty()) {
                CustodyEvent::create([
                    'shipment_id' => $shipment->id,
                    'actor_id' => $actor->id,
                    'event_type' => 'packed',
                    'notes' => trim($notes),
                    'created_at' => now()->utc(),
                ]);
            } else {
                foreach ($pieceIds as $pieceId) {
                    CustodyEvent::create([
                        'shipment_id' => $shipment->id,
                        'inventory_piece_id' => $pieceId,
                        'actor_id' => $actor->id,
                        'event_type' => 'packed',
                        'notes' => trim($notes),
                        'created_at' => now()->utc(),
                    ]);
                }
            }

            $from = $locked->status;
            $locked->status = 'processing';
            $locked->shipment_status = 'packed';
            $locked->save();

            OrderEvent::create([
                'order_id' => $locked->id,
                'actor_id' => $actor->id,
                'event_type' => 'order_packed',
                'from_status' => $from,
                'to_status' => 'processing',
                'reason' => 'Packed shipment #'.$shipment->id.' via '.$shipment->carrier,
                'metadata' => ['shipment_id' => $shipment->id, 'high_value_approval_required' => $requiresApproval],
                'created_at' => now()->utc(),
            ]);

            $this->audit->record(
                $actor,
                'shipment_packed',
                'shipment',
                $shipment->id,
                null,
                ['order_id' => $locked->id, 'carrier' => $shipment->carrier, 'high_value_approval_required' => $requiresApproval],
                $notes,
            );

            return $shipment->fresh(['custodyEvents', 'approval']);
        });
    }

    public function approveHighValueDispatch(Shipment $shipment, User $approver, string $decision, string $reason): ShipmentApproval
    {
        if (! in_array($decision, ['approved', 'rejected'], true)) {
            throw new CommerceException('invalid_decision', 'Approval decision must be approved or rejected.');
        }

        return DB::transaction(function () use ($shipment, $approver, $decision, $reason): ShipmentApproval {
            $locked = Shipment::query()->with('approval')->lockForUpdate()->findOrFail($shipment->id);
            if ($locked->approval !== null) {
                throw new CommerceException('approval_already_recorded', 'A high-value dispatch decision is already recorded for this shipment.', 409);
            }

            $threshold = (string) config('operations.high_value_approval_threshold', '50000.00');
            $approval = ShipmentApproval::create([
                'shipment_id' => $locked->id,
                'approver_id' => $approver->id,
                'decision' => $decision,
                'threshold_amount' => $threshold,
                'reason' => trim($reason),
                'created_at' => now()->utc(),
            ]);

            $before = ['status' => $locked->status];
            if ($decision === 'approved' && $locked->status === 'packed') {
                $locked->status = 'approved';
                $locked->save();
            }

            $this->audit->record(
                $approver,
                'dispatch_approval_'.$decision,
                'shipment',
                $locked->id,
                $before,
                ['status' => $locked->status, 'decision' => $decision],
                $reason,
            );

            return $approval;
        });
    }

    public function dispatchShipment(Shipment $shipment, User $actor, string $trackingNumber, string $notes = 'Handed to insured carrier'): Shipment
    {
        return DB::transaction(function () use ($shipment, $actor, $trackingNumber, $notes): Shipment {
            $locked = Shipment::query()->with(['approval', 'order'])->lockForUpdate()->findOrFail($shipment->id);
            if (! in_array($locked->status, ['packed', 'approved'], true)) {
                throw new CommerceException('invalid_shipment_state', 'Only packed or approved shipments can be dispatched.', 409);
            }

            if ($locked->high_value_approval_required && $locked->approval?->decision !== 'approved') {
                throw new CommerceException(
                    'high_value_approval_required',
                    'High-value insured dispatch requires recorded management approval before handover.',
                    409,
                );
            }

            $now = now()->utc();
            $before = ['status' => $locked->status, 'tracking_number' => $locked->tracking_number];
            $locked->tracking_number = trim($trackingNumber);
            $locked->status = 'dispatched';
            $locked->dispatched_at = $now;
            $locked->save();

            CustodyEvent::create([
                'shipment_id' => $locked->id,
                'actor_id' => $actor->id,
                'event_type' => 'handed_to_carrier',
                'notes' => trim($notes).' (Tracking: '.$locked->tracking_number.')',
                'created_at' => $now,
            ]);

            $order = Order::query()->lockForUpdate()->findOrFail($locked->order_id);
            $from = $order->status;
            $order->status = 'shipped';
            $order->shipment_status = 'shipped';
            $order->save();

            OrderEvent::create([
                'order_id' => $order->id,
                'actor_id' => $actor->id,
                'event_type' => 'order_shipped',
                'from_status' => $from,
                'to_status' => 'shipped',
                'reason' => 'Dispatched via '.$locked->carrier.' ('.$locked->tracking_number.')',
                'created_at' => $now,
            ]);

            $this->audit->record(
                $actor,
                'shipment_dispatched',
                'shipment',
                $locked->id,
                $before,
                ['status' => 'dispatched', 'tracking_number' => $locked->tracking_number],
                $notes,
            );

            return $locked->fresh(['custodyEvents', 'approval']);
        });
    }

    public function markDelivered(Shipment $shipment, User $actor, string $notes = 'Signed insured delivery confirmed'): Shipment
    {
        return DB::transaction(function () use ($shipment, $actor, $notes): Shipment {
            $locked = Shipment::query()->lockForUpdate()->findOrFail($shipment->id);
            if ($locked->status !== 'dispatched') {
                throw new CommerceException('invalid_shipment_state', 'Only dispatched shipments can be marked delivered.', 409);
            }

            $now = now()->utc();
            $locked->status = 'delivered';
            $locked->delivered_at = $now;
            $locked->save();

            CustodyEvent::create([
                'shipment_id' => $locked->id,
                'actor_id' => $actor->id,
                'event_type' => 'delivered',
                'notes' => trim($notes),
                'created_at' => $now,
            ]);

            $order = Order::query()->lockForUpdate()->findOrFail($locked->order_id);
            $from = $order->status;
            $order->status = 'delivered';
            $order->shipment_status = 'delivered';
            $order->save();

            OrderEvent::create([
                'order_id' => $order->id,
                'actor_id' => $actor->id,
                'event_type' => 'order_delivered',
                'from_status' => $from,
                'to_status' => 'delivered',
                'reason' => trim($notes),
                'created_at' => $now,
            ]);

            $this->audit->record($actor, 'shipment_delivered', 'shipment', $locked->id, ['status' => 'dispatched'], ['status' => 'delivered'], $notes);

            return $locked->fresh(['custodyEvents']);
        });
    }
}
