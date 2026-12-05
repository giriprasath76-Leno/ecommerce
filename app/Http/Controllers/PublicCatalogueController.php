<?php

namespace App\Http\Controllers;

use App\Http\Resources\ProductResource;
use App\Models\ProductMedia;
use App\Models\ProductVariant;
use App\Services\PublicCatalogue;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PublicCatalogueController
{
    public function __construct(private PublicCatalogue $catalogue) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $results = $this->catalogue->listing($this->catalogue->filters($request->query()), $request->url());

        return ProductResource::collection($results);
    }

    public function show(string $slug): ProductResource
    {
        $product = $this->catalogue->detail($slug);
        $at = now();

        return new ProductResource($this->catalogue->card($product, $at) + [
            'dimensions' => $product->dimensions,
            'hallmark_reference' => $product->hallmark_reference,
            'media_gallery' => $product->media->map(fn (ProductMedia $media) => [
                'type' => $media->type,
                'src' => asset(ltrim($media->path, '/')),
                'alt' => $media->alt,
                'variant_id' => $media->variant_id,
            ])->values()->all(),
            'certificates' => $product->certificates->map(fn ($certificate) => $certificate->only(['type', 'label', 'reference', 'issuer', 'variant_id']))
                ->values()->all(),
        ]);
    }

    public function variants(string $slug): JsonResponse
    {
        $product = $this->catalogue->detail($slug);
        $at = now();

        return response()->json([
            'data' => $product->variants->map(fn (ProductVariant $variant) => $this->catalogue->variantData($variant, $at)),
        ]);
    }

    public function availability(string $slug): JsonResponse
    {
        return response()->json([
            'data' => $this->catalogue->detail($slug)->variants->map(fn (ProductVariant $variant) => [
                'sku' => $variant->sku,
                'in_stock' => ($variant->inventoryBalance?->available ?? 0) > 0,
            ]),
        ]);
    }

    public function categories(): JsonResponse
    {
        return response()->json([
            'data' => $this->catalogue->categories()->map(fn ($category) => $this->catalogue->categoryCard($category))->values(),
        ]);
    }

    public function collections(): JsonResponse
    {
        return response()->json([
            'data' => $this->catalogue->collections()->map(fn ($collection) => $collection->only(['slug', 'label', 'description']))->values(),
        ]);
    }
}
