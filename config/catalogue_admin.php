<?php

use App\Models\Gemstone;
use App\Models\MakingChargeVersion;
use App\Models\Metal;
use App\Models\MetalGrade;
use App\Models\MetalRate;
use App\Models\PricingPolicy;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductCertificate;
use App\Models\ProductCollection;
use App\Models\ProductGemstone;
use App\Models\ProductMedia;
use App\Models\ProductVariant;
use App\Models\VariantPriceRule;

$label = 'required|string|max:120';
$slug = 'required|string|max:140|regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/';
$decimal = 'required|regex:/^\d{1,10}(?:\.\d{1,6})?$/';
$weight = 'required|regex:/^\d{1,8}(?:\.\d{1,4})?$/';
$nullableDecimal = str_replace('required', 'nullable', $decimal);
$seo = [
    'seo_title' => 'nullable|string|max:120',
    'seo_description' => 'nullable|string|max:300',
];
$entity = static fn (string $title, string $model, array $columns, array $rules, string $read = 'catalogue.view', string $write = 'catalogue.edit', bool $appendOnly = false): array => [
    'title' => $title,
    'model' => $model,
    'columns' => $columns,
    'rules' => $rules,
    'read' => $read,
    'write' => $write,
    'append_only' => $appendOnly,
];

return [
    'categories' => $entity('Categories', ProductCategory::class, ['id', 'label', 'slug', 'status'], [
        'label' => $label, 'slug' => $slug, 'parent_id' => 'nullable|integer|exists:product_categories,id',
        'description' => 'nullable|string|max:6000', 'status' => 'required|in:active,inactive',
        'sort_order' => 'required|integer|min:0|max:65535', 'featured' => 'boolean', ...$seo,
    ]),
    'collections' => $entity('Collections', ProductCollection::class, ['id', 'label', 'slug', 'status'], [
        'label' => $label, 'slug' => $slug, 'description' => 'nullable|string|max:6000',
        'status' => 'required|in:active,inactive', 'sort_order' => 'required|integer|min:0|max:65535', 'featured' => 'boolean',
        ...$seo,
    ]),
    'products' => $entity('Products', Product::class, ['id', 'title', 'code', 'status', 'category_id'], [
        'title' => $label, 'code' => 'required|string|max:64', 'slug' => $slug, 'description' => 'required|string|max:12000',
        'category_id' => 'required|integer|exists:product_categories,id', 'occasion' => 'nullable|string|max:80',
        'type' => 'nullable|string|max:80', 'status' => 'required|in:draft,active,inactive,archived',
        'featured' => 'boolean', 'hallmark_reference' => 'nullable|string|max:120',
        'dimensions' => 'nullable|string|max:120', 'collection_ids' => 'nullable|array|max:30',
        'collection_ids.*' => 'integer|distinct|exists:product_collections,id', ...$seo,
    ]),
    'variants' => $entity('Variants', ProductVariant::class, ['id', 'sku', 'label', 'product_id', 'stock_mode', 'is_active'], [
        'product_id' => 'required|integer|exists:products,id', 'sku' => 'required|string|max:64', 'label' => $label,
        'size' => 'nullable|string|max:64', 'gross_weight' => $weight.'|numeric',
        'net_weight' => $weight.'|numeric|lte:gross_weight', 'metal_grade_id' => 'nullable|integer|exists:metal_grades,id',
        'stock_mode' => 'required|in:quantity,serialized', 'is_active' => 'required|boolean',
    ]),
    'metals' => $entity('Metals', Metal::class, ['id', 'code', 'name'], [
        'code' => 'required|string|max:30', 'name' => $label,
    ], 'pricing.view', 'pricing.edit'),
    'purities' => $entity('Metal purities', MetalGrade::class, ['id', 'metal_id', 'code', 'label', 'purity_fraction'], [
        'metal_id' => 'required|integer|exists:metals,id', 'code' => 'required|string|max:30',
        'label' => $label, 'purity_fraction' => $decimal.'|numeric|gt:0|lte:1',
    ], 'pricing.view', 'pricing.edit'),
    'rates' => $entity('Metal rate history', MetalRate::class, ['id', 'metal_grade_id', 'rate_per_gram', 'effective_at', 'currency'], [
        'metal_grade_id' => 'required|integer|exists:metal_grades,id', 'currency' => 'required|regex:/^[A-Z]{3}$/',
        'rate_per_gram' => $decimal.'|numeric|gt:0', 'effective_at' => 'required|date', 'source' => 'required|string|max:120',
    ], 'pricing.view', 'pricing.edit', true),
    'policies' => $entity('Pricing policies', PricingPolicy::class, ['id', 'code', 'version', 'currency'], [
        'code' => 'required|string|max:60', 'version' => 'required|integer|min:1', 'currency' => 'required|regex:/^[A-Z]{3}$/',
        'tax_treatment' => 'required|in:exclusive,inclusive', 'tax_percent' => $decimal.'|numeric|lte:100',
        'discount_percent' => $decimal.'|numeric|lte:100', 'max_rate_age_seconds' => 'required|integer|min:60|max:31536000',
        'quote_ttl_seconds' => 'required|integer|min:1|max:86400', 'allow_pure_rate_fallback' => 'required|boolean',
    ], 'pricing.view', 'pricing.edit', true),
    'price-rules' => $entity('Making, wastage and prices', VariantPriceRule::class, ['id', 'variant_id', 'mode', 'effective_at'], [
        'variant_id' => 'required|integer|exists:product_variants,id',
        'pricing_policy_id' => 'required|integer|exists:pricing_policies,id',
        'mode' => 'required|in:fixed,rate', 'fixed_price' => $nullableDecimal.'|required_if:mode,fixed',
        'stone_charge' => $nullableDecimal, 'other_charge' => $nullableDecimal, 'making_fixed' => $nullableDecimal,
        'making_per_gram' => $nullableDecimal, 'wastage_fixed' => $nullableDecimal,
        'wastage_weight_grams' => $nullableDecimal,
        'making_percent' => $nullableDecimal.'|numeric|lte:100', 'wastage_percent' => $nullableDecimal.'|numeric|lte:100',
        'effective_at' => 'required|date',
    ], 'pricing.view', 'pricing.edit', true),
    'making-defaults' => $entity('Category and product making charges', MakingChargeVersion::class, ['id', 'category_id', 'product_id', 'effective_at'], [
        'product_id' => 'nullable|required_without:category_id|prohibits:category_id|integer|exists:products,id',
        'category_id' => 'nullable|required_without:product_id|prohibits:product_id|integer|exists:product_categories,id',
        'currency' => 'required|in:INR', 'making_fixed' => $nullableDecimal, 'making_per_gram' => $nullableDecimal,
        'making_percent' => $nullableDecimal.'|numeric|lte:100', 'effective_at' => 'required|date',
    ], 'pricing.view', 'pricing.edit', true),
    'gemstones' => $entity('Gemstones', Gemstone::class, ['id', 'code', 'name', 'is_active'], [
        'code' => 'required|string|max:64', 'name' => $label, 'is_active' => 'required|boolean',
    ]),
    'product-gemstones' => $entity('Product gemstones', ProductGemstone::class, ['id', 'product_id', 'gemstone_id', 'quantity'], [
        'product_id' => 'required|integer|exists:products,id', 'variant_id' => 'nullable|integer|exists:product_variants,id',
        'gemstone_id' => 'required|integer|exists:gemstones,id', 'quantity' => 'required|integer|min:1|max:65535',
        'cut' => 'nullable|string|max:64', 'colour' => 'nullable|string|max:64',
        'clarity' => 'nullable|string|max:64', 'weight_carat' => 'nullable|regex:/^\d{1,6}(?:\.\d{1,4})?$/',
    ]),
    'media' => $entity('Product media', ProductMedia::class, ['id', 'product_id', 'variant_id', 'alt', 'status'], [
        'product_id' => 'required|integer|exists:products,id', 'variant_id' => 'nullable|integer|exists:product_variants,id',
        'alt' => 'required|string|max:240', 'sort_order' => 'required|integer|min:0|max:65535',
        'status' => 'required|in:active,inactive',
        'file' => 'required|image|mimes:jpg,jpeg,png|max:4096|dimensions:max_width=4000,max_height=4000',
    ], 'catalogue.media', 'catalogue.media'),
    'certificates' => $entity('Certificates', ProductCertificate::class, ['id', 'product_id', 'type', 'label', 'reference', 'issuer'], [
        'product_id' => 'required|integer|exists:products,id', 'variant_id' => 'nullable|integer|exists:product_variants,id',
        'type' => 'required|string|max:32', 'label' => $label, 'reference' => 'required|string|max:120',
        'issuer' => 'nullable|string|max:120', 'public_information' => 'boolean',
        'file' => 'nullable|file|mimes:pdf|max:8192',
    ], 'catalogue.certificates', 'catalogue.certificates'),
    'inventory' => [
        'title' => 'Stock balances and adjustments', 'table' => 'inventory_balances',
        'columns' => ['variant_id', 'available', 'reserved', 'sold', 'quarantined'],
        'read' => 'inventory.view', 'write' => 'inventory.adjust', 'append_only' => true,
        'rules' => [
            'variant_id' => 'required|integer|exists:product_variants,id', 'key' => 'required|string|min:16|max:100',
            'action' => 'required|in:receive,adjust,damage,quarantine',
            'quantity' => 'required|integer|min:-100000|max:65535|not_in:0', 'serial' => 'nullable|string|max:96',
            'location' => 'nullable|string|max:96', 'certificate_id' => 'nullable|integer|exists:product_certificates,id',
            'hallmark' => 'nullable|string|max:96',
        ],
    ],
    'pieces' => [
        'title' => 'Serialized stock', 'table' => 'inventory_pieces',
        'columns' => ['id', 'variant_id', 'serial', 'state', 'location'],
        'read' => 'inventory.view', 'rules' => [],
    ],
    'movements' => [
        'title' => 'Stock movements', 'table' => 'stock_movements',
        'columns' => ['id', 'variant_id', 'action', 'quantity_delta', 'reason', 'created_at'],
        'read' => 'inventory.view', 'rules' => [],
    ],
    'audit' => [
        'title' => 'Catalogue audit', 'table' => 'catalogue_audit_events',
        'columns' => ['id', 'resource', 'resource_id', 'action', 'reason', 'created_at'],
        'read' => 'catalogue.audit', 'rules' => [],
    ],
    'price-preview' => [
        'title' => 'Price preview', 'columns' => [], 'read' => 'pricing.view', 'write' => 'pricing.view',
        'append_only' => true,
        'rules' => ['variant_id' => 'required|integer|exists:product_variants,id', 'quantity' => 'required|integer|min:1|max:100'],
    ],
];
