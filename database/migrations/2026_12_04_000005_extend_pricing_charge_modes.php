<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('variant_price_rules', function (Blueprint $table): void {
            $table->decimal('making_per_gram', 18, 2)->nullable();
            $table->decimal('wastage_fixed', 18, 2)->nullable();
            $table->decimal('wastage_weight_grams', 12, 4)->nullable();
        });

        Schema::table('making_charge_versions', function (Blueprint $table): void {
            $table->decimal('making_per_gram', 18, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('making_charge_versions', function (Blueprint $table): void {
            $table->dropColumn('making_per_gram');
        });

        Schema::table('variant_price_rules', function (Blueprint $table): void {
            $table->dropColumn(['making_per_gram', 'wastage_fixed', 'wastage_weight_grams']);
        });
    }
};
