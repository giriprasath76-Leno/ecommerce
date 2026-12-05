<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('making_charge_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('product_categories')->restrictOnDelete();
            $table->foreignId('published_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->char('currency', 3);
            $table->decimal('making_fixed', 18, 2)->nullable();
            $table->decimal('making_percent', 7, 4)->nullable();
            $table->dateTime('effective_at', 6);
            $table->unique(['product_id', 'currency', 'effective_at']);
            $table->unique(['category_id', 'currency', 'effective_at']);
        });

        Schema::create('variant_price_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('variant_id')->constrained('product_variants')->restrictOnDelete();
            $table->foreignId('pricing_policy_id')->constrained()->restrictOnDelete();
            $table->foreignId('published_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('mode', 16);
            $table->decimal('fixed_price', 18, 2)->nullable();
            $table->decimal('stone_charge', 18, 2)->default('0.00');
            $table->decimal('other_charge', 18, 2)->default('0.00');
            $table->decimal('making_fixed', 18, 2)->nullable();
            $table->decimal('making_percent', 7, 4)->nullable();
            $table->decimal('wastage_percent', 7, 4)->default('0.0000');
            $table->dateTime('effective_at', 6);
            $table->unique(['variant_id', 'effective_at']);
        });

        Schema::create('price_quotes', function (Blueprint $table) {
            $table->id();
            $table->uuid('reference')->unique();
            $table->foreignId('variant_id')->constrained('product_variants')->restrictOnDelete();
            $table->foreignId('variant_price_rule_id')->constrained()->restrictOnDelete();
            $table->foreignId('metal_rate_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('making_charge_version_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('supersedes_id')->nullable()->constrained('price_quotes')->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->json('snapshot');
            $table->dateTime('issued_at', 6);
            $table->dateTime('expires_at', 6);
            $table->index('expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('price_quotes');
        Schema::dropIfExists('variant_price_rules');
        Schema::dropIfExists('making_charge_versions');
    }
};
