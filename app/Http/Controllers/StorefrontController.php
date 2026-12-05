<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductMedia;
use App\Services\PublicCatalogue;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class StorefrontController
{
    public function __construct(private PublicCatalogue $catalogue) {}

    public function home(): View
    {
        $categories = $this->catalogue->categories();

        return view('home', [
            'homepageCategories' => $categories
                ->where('featured', true)->take(4)
                ->map(fn ($category) => $this->catalogue->categoryCard($category)),
            'featuredProducts' => $this->catalogue->featured(),
            'activeCategories' => $categories,
        ]);
    }

    public function collections(Request $request, ?string $category = null): View
    {
        return $this->results($request, $category === null ? [] : ['category' => $category]);
    }

    public function edit(Request $request, string $collection): View
    {
        return $this->results($request, ['collection' => $collection]);
    }

    private function results(Request $request, array $routeFilters): View
    {
        $categories = $this->catalogue->categories();
        $collections = $this->catalogue->collections();
        $filters = $routeFilters + $this->catalogue->filters($request->query());
        $category = $filters['category'] ?? null;
        $edit = $filters['collection'] ?? null;
        abort_if($category !== null && ! $categories->has($category), 404);
        abort_if($edit !== null && ! $collections->has($edit), 404);

        $results = $this->catalogue->listing($filters, $request->url());
        abort_if($results->currentPage() > $results->lastPage(), 404);

        return view('catalogue.index', [
            'results' => $results,
            'categories' => $categories,
            'edits' => $collections,
            'category' => $category,
            'collection' => $categories->get($category),
            'edit' => $collections->get($edit),
            'filters' => $filters,
            'options' => $this->catalogue->filterOptions(),
            'listing' => route('collections.index'),
        ]);
    }

    public function piece(Request $request, string $slug): View
    {
        $product = $this->catalogue->detail($slug);
        $at = now();
        $variants = $product->variants->map(fn ($variant) => $this->catalogue->variantData($variant, $at));
        $selectedSku = $request->query('variant');
        abort_if($selectedSku !== null && (! is_string($selectedSku) || ! $variants->contains('sku', $selectedSku)), 404);

        $selected = $selectedSku === null
            ? ($this->catalogue->pricedVariants($variants)->first() ?? $variants->firstWhere('in_stock', true) ?? $variants->first())
            : $variants->firstWhere('sku', $selectedSku);
        $media = $product->media->where(fn (ProductMedia $item) => $item->variant_id === null || $item->variant_id === ($selected['id'] ?? null));
        $images = $media->where('type', 'image')->sortBy(fn (ProductMedia $item) => $item->variant_id === null)
            ->map(fn (ProductMedia $item) => $this->catalogue->image($item))->values();
        $scope = $this->catalogue->products()->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)->orderBy('id')->limit(4);
        $related = $scope->get(['id', 'slug', 'title']);

        return view('catalogue.piece', compact('product', 'variants', 'selected', 'images', 'related') + [
            'videos' => $media->where('type', 'video'),
        ]);
    }

    public function preview(Request $request): Response
    {
        $viewport = $request->query('viewport') === 'mobile' ? 'mobile' : 'desktop';

        return response()->view('catalogue.preview', ['viewport' => $viewport])
            ->header('Cache-Control', 'private, no-store')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function sitemap(): Response
    {
        return response()->view('catalogue.sitemap', [
            'home' => route('home'),
            'products' => $this->catalogue->products()->where('is_synthetic', false)
                ->orderBy('id')->limit(50000)->get(['slug'])
                ->map(fn (Product $product) => route('pieces.show', $product->slug)),
        ])->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function robots(): Response
    {
        $policy = app()->isProduction()
            ? "User-agent: *\nDisallow: /admin\nDisallow: /account\nSitemap: ".route('storefront.sitemap')."\n"
            : "User-agent: *\nDisallow: /\n";

        return response($policy)->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
