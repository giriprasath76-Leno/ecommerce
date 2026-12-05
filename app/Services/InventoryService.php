<?php

namespace App\Services;

use App\Models\InventoryBalance;
use App\Models\InventoryPiece;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\StockReservation;
use App\Models\User;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class InventoryService
{
    public function adjust(
        ProductVariant $variant,
        string $key,
        string $action,
        int $quantity,
        string $reason,
        User $actor,
        ?string $serial = null,
        ?string $location = null,
        ?int $certificateId = null,
        ?string $hallmark = null,
    ): StockMovement {
        $reason = trim($reason);
        $serial = $serial === null ? null : Str::upper(trim($serial));
        $location = $location === null ? null : trim($location);
        $hallmark = $hallmark === null ? null : trim($hallmark);
        if (! $variant->exists || ! $actor->exists || strlen($key) < 16 || strlen($key) > 128
            || ! in_array($action, ['receive', 'adjust', 'damage', 'quarantine'], true)
            || $quantity === 0 || abs($quantity) > 1_000_000 || ($action !== 'adjust' && $quantity < 1)
            || $reason === '' || Str::length($reason) > 500
            || ($serial !== null && ($serial === '' || Str::length($serial) > 96))
            || ($location !== null && ($location === '' || Str::length($location) > 96))
            || ($hallmark !== null && ($hallmark === '' || Str::length($hallmark) > 96))) {
            throw new InvalidArgumentException('Invalid stock adjustment details.');
        }

        $event = $this->digest(['adjustment', $actor->getKey(), $variant->getKey(), $key]);
        $payload = $this->digest([$action, $quantity, $reason, $serial, $location, $certificateId, $hallmark]);

        return DB::transaction(function () use ($variant, $event, $payload, $action, $quantity, $reason, $actor, $serial, $location, $certificateId, $hallmark) {
            $variant = ProductVariant::query()->lockForUpdate()->findOrFail($variant->getKey());
            $previous = StockMovement::query()->where('event_key', $event)->lockForUpdate()->first();
            if ($previous !== null) {
                if ($previous->payload_hash !== $payload) {
                    throw new InventoryConflict('This adjustment key was already used with different details.');
                }

                return $previous;
            }

            $balance = $this->balance($variant->id);
            $before = $this->snapshot($balance);
            $piece = null;
            $delta = match ($action) {
                'damage', 'quarantine' => -$quantity,
                default => $quantity,
            };

            if ($variant->stock_mode === 'serialized') {
                $piece = $this->updatePiece($variant, $action, $quantity, $serial, $location, $certificateId, $hallmark);
                $location = $piece->location;
            } elseif ($serial !== null || $certificateId !== null || $hallmark !== null) {
                throw new InventoryConflict('Piece identifiers are only accepted for serialized stock.');
            }

            if ($balance->available + $delta < 0) {
                throw new InventoryConflict('The adjustment exceeds available stock.');
            }
            $balance->available += $delta;
            if (in_array($action, ['damage', 'quarantine'], true)) {
                $balance->quarantined += $quantity;
            }
            $balance->save();

            return StockMovement::create([
                'variant_id' => $variant->id,
                'inventory_piece_id' => $piece?->id,
                'actor_id' => $actor->getKey(),
                'event_key' => $event,
                'payload_hash' => $payload,
                'action' => $action,
                'quantity_delta' => $delta,
                'reason' => $reason,
                'location' => $location,
                'before' => $before,
                'after' => $this->snapshot($balance),
            ]);
        }, attempts: 3);
    }

    /**
     * Hold the complete quantity map atomically. The reference must be opaque and scoped by
     * the trusted caller. In checkout, wrap this call in the accepted quote/order transaction.
     *
     * @param  array<int, int>  $quantities  Positive variant IDs mapped to quantities
     */
    public function reserve(string $reference, array $quantities, DateTimeInterface $expiresAt): StockReservation
    {
        if ($quantities === [] || count($quantities) > 100) {
            throw new InvalidArgumentException('A reservation requires 1 to 100 variant lines.');
        }
        foreach ($quantities as $variantId => $quantity) {
            if (! is_int($variantId) || $variantId < 1 || ! is_int($quantity) || $quantity < 1 || $quantity > 1000) {
                throw new InvalidArgumentException('Invalid reservation variant or quantity.');
            }
        }
        ksort($quantities, SORT_NUMERIC);
        $referenceHash = $this->referenceHash($reference);
        $expiry = CarbonImmutable::instance($expiresAt)->utc()->startOfSecond();
        $payload = $this->digest([$quantities, $expiry->toIso8601String()]);

        return DB::transaction(function () use ($referenceHash, $quantities, $expiry, $payload) {
            DB::table('stock_reservations')->upsert([[
                'reference_hash' => $referenceHash,
                'payload_hash' => $payload,
                'state' => 'active',
                'expires_at' => $expiry,
                'created_at' => now(),
                'updated_at' => now(),
            ]], ['reference_hash'], ['reference_hash']);
            $reservation = StockReservation::query()->where('reference_hash', $referenceHash)->lockForUpdate()->firstOrFail();
            if ($reservation->payload_hash !== $payload) {
                throw new InventoryConflict('This reservation reference was already used with different details.');
            }
            if ($reservation->state !== 'active') {
                return $reservation;
            }
            if ($expiry->lessThanOrEqualTo(now())) {
                throw new InventoryConflict('The reservation expiry must be in the future.');
            }
            if (DB::table('stock_reservation_lines')->where('stock_reservation_id', $reservation->id)->lockForUpdate()->first() !== null) {
                return $reservation;
            }

            foreach ($quantities as $variantId => $quantity) {
                $variant = ProductVariant::query()->lockForUpdate()->findOrFail($variantId);
                if (! $variant->is_active || ! $variant->product()->published()->exists()) {
                    throw new InventoryConflict('The requested variant is unavailable.');
                }
                $balance = $this->balance($variantId);
                if ($balance->available < $quantity) {
                    throw new InventoryConflict('The requested quantity is unavailable.');
                }
                $lineId = DB::table('stock_reservation_lines')->insertGetId([
                    'stock_reservation_id' => $reservation->id,
                    'variant_id' => $variantId,
                    'quantity' => $quantity,
                ]);
                if ($variant->stock_mode === 'serialized') {
                    $this->holdPieces($variantId, $quantity, $lineId);
                }
                $before = $this->snapshot($balance);
                $balance->available -= $quantity;
                $balance->reserved += $quantity;
                $balance->save();
                $this->recordHoldMovement($balance, $lineId, 'reserve', -$quantity, $before);
            }
            if ($expiry->lessThanOrEqualTo(now())) {
                throw new InventoryConflict('The reservation expired before stock could be held.');
            }

            return $reservation;
        }, attempts: 3);
    }

    public function release(string $reference): StockReservation
    {
        return $this->transition($this->referenceHash($reference), 'released');
    }

    /**
     * For an already verified capture. An expired hold cannot be sold through this method.
     */
    public function commit(string $reference): StockReservation
    {
        return $this->transition($this->referenceHash($reference), 'committed');
    }

    public function expire(int $limit = 100): int
    {
        if ($limit < 1 || $limit > 500) {
            throw new InvalidArgumentException('Expiry limit must be between 1 and 500.');
        }
        $references = StockReservation::query()->where('state', 'active')->where('expires_at', '<=', now())
            ->orderBy('expires_at')->orderBy('id')->limit($limit)->pluck('reference_hash');

        $expired = 0;
        foreach ($references as $reference) {
            $wasExpired = false;
            $this->transition($reference, 'expired', $wasExpired);
            $expired += (int) $wasExpired;
        }

        return $expired;
    }

    private function transition(string $referenceHash, string $destination, bool &$changed = false): StockReservation
    {
        $changed = false;

        return DB::transaction(function () use ($referenceHash, $destination, &$changed) {
            $reservation = StockReservation::query()->where('reference_hash', $referenceHash)->lockForUpdate()->firstOrFail();
            if ($reservation->state === $destination || ($destination !== 'committed' && $reservation->state !== 'active')) {
                return $reservation;
            }
            $expired = $reservation->expires_at->lessThanOrEqualTo(now());
            if ($destination === 'committed' && ($reservation->state !== 'active' || $expired)) {
                throw new InventoryConflict('Stock cannot be committed after release or expiry.');
            }
            if ($destination === 'expired' && ! $expired) {
                return $reservation;
            }

            $lines = DB::table('stock_reservation_lines')->where('stock_reservation_id', $reservation->id)
                ->orderBy('variant_id')->lockForUpdate()->get();
            foreach ($lines as $line) {
                $variant = ProductVariant::query()->lockForUpdate()->findOrFail($line->variant_id);
                $balance = $this->balance($line->variant_id);
                if ($balance->reserved < $line->quantity) {
                    throw new InventoryConflict('The reserved stock balance is inconsistent.');
                }
                $committing = $destination === 'committed';
                if ($variant->stock_mode === 'serialized') {
                    $this->finishPieceAllocation($line->id, $line->quantity, $committing ? 'sold' : 'available');
                }
                $before = $this->snapshot($balance);
                $balance->reserved -= $line->quantity;
                $bucket = $committing ? 'sold' : 'available';
                $balance->$bucket += $line->quantity;
                $balance->save();
                $this->recordHoldMovement($balance, $line->id, $destination, $committing ? 0 : $line->quantity, $before);
            }
            if ($destination === 'committed' && $reservation->expires_at->lessThanOrEqualTo(now())) {
                throw new InventoryConflict('The reservation expired before stock could be committed.');
            }
            $reservation->state = $destination;
            $reservation->save();
            $changed = true;

            return $reservation;
        }, attempts: 3);
    }

    private function updatePiece(
        ProductVariant $variant,
        string $action,
        int $quantity,
        ?string $serial,
        ?string $location,
        ?int $certificateId,
        ?string $hallmark,
    ): InventoryPiece {
        if ($quantity !== 1 || $serial === null || $action === 'adjust') {
            throw new InventoryConflict('Serialized stock requires one identified piece per receive, damage or quarantine event.');
        }
        $piece = InventoryPiece::query()->where('serial', $serial)->lockForUpdate()->first();
        if ($action === 'receive') {
            if ($piece !== null || $location === null) {
                throw new InventoryConflict('Receive requires a new serial and custody location.');
            }
            if ($certificateId !== null) {
                $certificate = DB::table('product_certificates')->where('id', $certificateId)->lockForUpdate()->first();
                if ($certificate === null || (int) $certificate->product_id !== (int) $variant->product_id
                    || ($certificate->variant_id !== null && (int) $certificate->variant_id !== (int) $variant->id)) {
                    throw new InventoryConflict('The certificate does not belong to this piece’s product or variant.');
                }
            }

            try {
                return InventoryPiece::create([
                    'variant_id' => $variant->id,
                    'serial' => $serial,
                    'location' => $location,
                    'certificate_id' => $certificateId,
                    'hallmark' => $hallmark,
                    'state' => 'available',
                ]);
            } catch (UniqueConstraintViolationException) {
                throw new InventoryConflict('The serial has already been received.');
            }
        }
        if ($piece === null || (int) $piece->variant_id !== (int) $variant->id || $piece->state !== 'available') {
            throw new InventoryConflict('Only an available piece of this variant can be quarantined.');
        }
        if ($certificateId !== null || $hallmark !== null) {
            throw new InventoryConflict('Piece identity can only be assigned at receipt.');
        }
        $piece->state = 'quarantined';
        $piece->location = $location ?? $piece->location;
        $piece->save();

        return $piece;
    }

    private function holdPieces(int $variantId, int $quantity, int $lineId): void
    {
        $pieces = InventoryPiece::query()->where('variant_id', $variantId)->where('state', 'available')
            ->orderBy('id')->limit($quantity)->lockForUpdate()->get();
        if ($pieces->count() !== $quantity) {
            throw new InventoryConflict('The requested serialized pieces are unavailable.');
        }
        foreach ($pieces as $piece) {
            $allocation = DB::table('stock_reservation_pieces')->insertGetId([
                'stock_reservation_line_id' => $lineId,
                'inventory_piece_id' => $piece->id,
            ]);
            DB::table('active_piece_allocations')->insert([
                'inventory_piece_id' => $piece->id,
                'stock_reservation_piece_id' => $allocation,
            ]);
            $piece->state = 'reserved';
            $piece->save();
        }
    }

    private function finishPieceAllocation(int $lineId, int $quantity, string $destination): void
    {
        $allocations = DB::table('stock_reservation_pieces')->where('stock_reservation_line_id', $lineId)
            ->orderBy('inventory_piece_id')->lockForUpdate()->get();
        if ($allocations->count() !== $quantity) {
            throw new InventoryConflict('The serialized allocation is inconsistent.');
        }
        foreach ($allocations as $allocation) {
            $piece = InventoryPiece::query()->lockForUpdate()->findOrFail($allocation->inventory_piece_id);
            if ($piece->state !== 'reserved' || DB::table('active_piece_allocations')
                ->where('inventory_piece_id', $piece->id)->where('stock_reservation_piece_id', $allocation->id)->delete() !== 1) {
                throw new InventoryConflict('The serialized allocation is inconsistent.');
            }
            $piece->state = $destination;
            $piece->save();
        }
    }

    private function balance(int $variantId): InventoryBalance
    {
        return InventoryBalance::query()->lockForUpdate()->find($variantId)
            ?? InventoryBalance::create(['variant_id' => $variantId]);
    }

    /** @return array<string, int> */
    private function snapshot(InventoryBalance $balance): array
    {
        return $balance->only(['available', 'reserved', 'sold', 'quarantined']);
    }

    /** @param array<string, int> $before */
    private function recordHoldMovement(InventoryBalance $balance, int $lineId, string $action, int $delta, array $before): void
    {
        StockMovement::create([
            'variant_id' => $balance->variant_id,
            'stock_reservation_line_id' => $lineId,
            'event_key' => $this->digest(['reservation', $lineId, $action]),
            'action' => $action,
            'quantity_delta' => $delta,
            'reason' => 'Stock reservation '.$action,
            'before' => $before,
            'after' => $this->snapshot($balance),
        ]);
    }

    private function referenceHash(string $reference): string
    {
        if (strlen($reference) < 16 || strlen($reference) > 128) {
            throw new InvalidArgumentException('Invalid stock reservation reference.');
        }

        return hash('sha256', $reference);
    }

    private function digest(array $data): string
    {
        return hash('sha256', json_encode($data, JSON_THROW_ON_ERROR));
    }
}
