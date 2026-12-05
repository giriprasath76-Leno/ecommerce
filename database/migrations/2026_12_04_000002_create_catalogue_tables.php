<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_categories', function (Blueprint $table): void {
            $this->taxonomy($table);
            $table->foreignId('parent_id')->nullable()->constrained('product_categories')->restrictOnDelete();
        });
        Schema::create('product_collections', function (Blueprint $table): void {
            $this->taxonomy($table);
        });
        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('category_id')->constrained('product_categories')->restrictOnDelete();
            $table->string('code', 64)->unique();
            $table->string('slug', 140)->unique();
            $table->string('title', 180);
            $table->text('description');
            $table->string('type', 80)->nullable();
            $table->string('occasion', 80)->nullable()->index();
            $table->string('status', 16)->default('draft')->index();
            $table->boolean('featured')->default(false);
            $table->boolean('is_synthetic')->default(false);
            $table->string('hallmark_reference', 120)->nullable();
            $table->string('dimensions', 120)->nullable();
            $table->string('seo_title', 160)->nullable();
            $table->string('seo_description', 300)->nullable();
            $table->timestamps();
            $table->index(['category_id', 'status', 'id']);
            $table->index(['status', 'featured', 'id']);
        });
        Schema::create('product_collection', function (Blueprint $table): void {
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_collection_id')->constrained('product_collections')->restrictOnDelete();
            $table->primary(['product_id', 'product_collection_id']);
        });
        Schema::create('product_variants', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('metal_grade_id')->nullable()->constrained('metal_grades')->restrictOnDelete();
            $table->string('sku', 64)->unique();
            $table->string('label', 120);
            $table->string('size', 64)->nullable();
            $table->decimal('gross_weight', 12, 4)->nullable();
            $table->decimal('net_weight', 12, 4)->nullable();
            $table->string('stock_mode', 16)->default('quantity');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['product_id', 'is_active']);
            $table->index(['metal_grade_id', 'size']);
        });
        Schema::create('product_media', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('variant_id')->nullable()->constrained('product_variants')->restrictOnDelete();
            $table->string('path', 500);
            $table->string('small_path', 500)->nullable();
            $table->string('poster_path', 500)->nullable();
            $table->string('alt', 250);
            $table->string('type', 15)->default('image');
            $table->string('status', 16)->default('active');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['product_id', 'status', 'type', 'sort_order'], 'product_media_order_idx');
        });
        Schema::create('product_certificates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('variant_id')->nullable()->constrained('product_variants')->restrictOnDelete();
            $table->string('type', 32);
            $table->string('label', 120);
            $table->string('reference', 120);
            $table->string('issuer', 120)->nullable();
            $table->string('document_path', 500)->nullable();
            $table->boolean('public_information')->default(false);
            $table->timestamps();
        });
        Schema::create('gemstones', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 64)->unique();
            $table->string('name', 120);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('product_gemstones', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('variant_id')->nullable()->constrained('product_variants')->restrictOnDelete();
            $table->foreignId('gemstone_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('quantity');
            $table->string('cut', 64)->nullable();
            $table->string('colour', 64)->nullable();
            $table->string('clarity', 64)->nullable();
            $table->decimal('weight_carat', 10, 4)->nullable();
            $table->timestamps();
            $table->index(['product_id', 'variant_id']);
        });
        Schema::create('product_attributes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('category_id')->constrained('product_categories')->restrictOnDelete();
            $table->string('name', 120);
            $table->string('slug', 120);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['category_id', 'slug']);
        });
        Schema::create('product_attribute_values', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_attribute_id')->constrained()->restrictOnDelete();
            $table->string('value', 250);
            $table->timestamps();
            $table->unique(['product_id', 'product_attribute_id']);
        });
    }

    public function down(): void
    {
        foreach ([
            'product_attribute_values', 'product_attributes', 'product_gemstones', 'gemstones',
            'product_certificates', 'product_media', 'product_variants', 'product_collection',
            'products', 'product_collections', 'product_categories',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }

    private function taxonomy(Blueprint $table): void
    {
        $table->id();
        $table->string('slug', 140)->unique();
        $table->string('label', 120);
        $table->text('description')->nullable();
        $table->string('image_path', 500)->nullable();
        $table->string('banner_path', 500)->nullable();
        $table->string('image_alt', 250)->nullable();
        $table->string('seo_title', 160)->nullable();
        $table->string('seo_description', 300)->nullable();
        $table->string('status', 16)->default('inactive')->index();
        $table->boolean('featured')->default(false);
        $table->unsignedSmallInteger('sort_order')->default(0);
        $table->timestamps();
    }
};
