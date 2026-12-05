<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('metals', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name', 80);
        });

        Schema::create('metal_grades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('metal_id')->constrained()->restrictOnDelete();
            $table->string('code', 32);
            $table->string('label', 80);
            $table->decimal('purity_fraction', 7, 6);
            $table->unique(['metal_id', 'code']);
            $table->unique(['metal_id', 'purity_fraction']);
        });

        Schema::create('metal_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('metal_grade_id')->constrained()->restrictOnDelete();
            $table->foreignId('published_by')->constrained('users')->restrictOnDelete();
            $table->char('currency', 3);
            $table->decimal('rate_per_gram', 18, 6);
            $table->dateTime('effective_at', 6);
            $table->string('source', 200);
            $table->boolean('is_synthetic')->default(false);
            $table->dateTime('created_at', 6);
            $table->unique(['metal_grade_id', 'currency', 'effective_at']);
        });

        Schema::create('pricing_policies', function (Blueprint $table) {
            $table->id();
            $table->string('code', 64);
            $table->unsignedInteger('version');
            $table->char('currency', 3);
            $table->string('tax_treatment', 12);
            $table->decimal('tax_percent', 7, 4);
            $table->decimal('discount_percent', 7, 4);
            $table->unsignedInteger('max_rate_age_seconds');
            $table->unsignedInteger('quote_ttl_seconds');
            $table->boolean('allow_pure_rate_fallback');
            $table->boolean('is_synthetic')->default(false);
            $table->unique(['code', 'version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pricing_policies');
        Schema::dropIfExists('metal_rates');
        Schema::dropIfExists('metal_grades');
        Schema::dropIfExists('metals');
    }
};
