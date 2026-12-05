<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_balances', function (Blueprint $table) {
            $table->foreignId('variant_id')->primary()->constrained('product_variants')->restrictOnDelete();
            $table->unsignedInteger('available')->default(0);
            $table->unsignedInteger('reserved')->default(0);
            $table->unsignedInteger('sold')->default(0);
            $table->unsignedInteger('quarantined')->default(0);
        });

        Schema::create('inventory_pieces', function (Blueprint $table) {
            $table->id();
            $table->foreignId('variant_id')->constrained('product_variants')->restrictOnDelete();
            $table->string('serial', 96)->unique();
            $table->string('location', 96);
            $table->foreignId('certificate_id')->nullable()->constrained('product_certificates')->restrictOnDelete();
            $table->string('hallmark', 96)->nullable();
            $table->enum('state', ['available', 'reserved', 'sold', 'quarantined']);
            $table->timestamps();
            $table->index(['variant_id', 'state', 'id']);
        });

        Schema::create('stock_reservations', function (Blueprint $table) {
            $table->id();
            $table->char('reference_hash', 64)->unique();
            $table->char('payload_hash', 64);
            $table->enum('state', ['active', 'released', 'expired', 'committed']);
            $table->dateTime('expires_at');
            $table->timestamps();
            $table->index(['state', 'expires_at', 'id']);
        });

        Schema::create('stock_reservation_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_reservation_id')->constrained()->restrictOnDelete();
            $table->foreignId('variant_id')->constrained('product_variants')->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->unique(['stock_reservation_id', 'variant_id']);
        });

        Schema::create('stock_reservation_pieces', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_reservation_line_id')->constrained()->restrictOnDelete();
            $table->foreignId('inventory_piece_id')->constrained()->restrictOnDelete();
            $table->unique(['stock_reservation_line_id', 'inventory_piece_id'], 'stock_reservation_line_piece_unique');
        });

        Schema::create('active_piece_allocations', function (Blueprint $table) {
            $table->foreignId('inventory_piece_id')->primary()->constrained()->restrictOnDelete();
            $table->foreignId('stock_reservation_piece_id')->unique()->constrained()->restrictOnDelete();
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('variant_id')->constrained('product_variants')->restrictOnDelete();
            $table->foreignId('inventory_piece_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('stock_reservation_line_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->char('event_key', 64)->unique();
            $table->char('payload_hash', 64)->nullable();
            $table->string('action', 24);
            $table->integer('quantity_delta');
            $table->string('reason', 500);
            $table->string('location', 96)->nullable();
            $table->json('before');
            $table->json('after');
            $table->dateTime('created_at');
            $table->index(['variant_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('active_piece_allocations');
        Schema::dropIfExists('stock_reservation_pieces');
        Schema::dropIfExists('stock_reservation_lines');
        Schema::dropIfExists('stock_reservations');
        Schema::dropIfExists('inventory_pieces');
        Schema::dropIfExists('inventory_balances');
    }
};
