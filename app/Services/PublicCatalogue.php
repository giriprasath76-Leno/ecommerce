<?php

namespace App\Services;

use App\Models\Metal;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductCollection;
use App\Models\ProductMedia;
use App\Models\ProductVariant;
use App\Services\Pricing\PriceUnavailable;
use App\Services\Pricing\PricingService;
use Brick\Math\BigDecimal;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class PublicCatalogue
{
    private const PER_PAGE = 12;

    private ?Collection $visibleCategories = null;

    public function __construct(private PricingService $pricing) {}

    public function categories(): Collection
    {
        if ($this->visibleCategories !== null) {
            return $this->visibleCategories;
        }

        $all = ProductCategory::query()->where('status', 'active')
            ->orderBy('sort_order')->orderBy('id')->get()->keyBy('id');

        return $this->visibleCategories = $all->filter(function (ProductCategory $category) use ($all): bool {
            $seen = [$category->id => true];
            while ($category->parent_id !== null) {
                $parent = $all->get($category->parent_id);
                if ($parent === null || isset($seen[$parent->id])) {
                    return false;
                }

                $seen[$parent->id] = true;
                $category = $parent;
            }

            return true;
        })->keyBy('slug');
    }

    public function collections(): Collection
    {
        return ProductCollection::query()->where('status', 'active')->orderBy('sort_order')->orderBy('id')->get()->keyBy('slug');
    }

    public function products(): Builder
    {
        return Product::query()->published()->whereIn('category_id', $this->categories()->pluck('id'));
    }

    public function featured(): Collection
    {
        $at = now();

        return $this->products()->where('featured', true)->orderBy('id')->limit(4)->with($this->cardRelations())
            ->get()->mapWithKeys(fn (Product $product) => [$product->slug => $this->card($product, $at)]);
    }

    public function filters(array $input): array
    {
        $filters = [];
        foreach (['q' => 80, 'metal' => 64, 'purity' => 64, 'size' => 64, 'occasion' => 80, 'category' => 140, 'collection' => 140] as $key => $limit) {
            if (is_string($input[$key] ?? null)) {
                $filters[$key] = mb_substr(trim($input[$key]), 0, $limit);
            }
        }

        if (in_array($input['sort'] ?? null, ['title-asc', 'title-desc', 'newest', 'price-asc', 'price-desc'], true)) {
            $filters['sort'] = $input['sort'];
        }
        if (in_array($input['availability'] ?? null, ['in-stock', 'out-of-stock'], true)) {
            $filters['availability'] = $input['availability'];
        }
        foreach (['min_price', 'max_price'] as $key) {
            if (is_string($input[$key] ?? null) && preg_match('/\A\d{1,16}(?:\.\d{1,2})?\z/', $input[$key])) {
                $filters[$key] = $input[$key];
            }
        }

        return array_filter($filters, fn (string $value): bool => $value !== '');
    }

    public function listing(array $filters, string $path): LengthAwarePaginator
    {
        $query = $this->products();
        if (isset($filters['category'])) {
            $query->whereIn('category_id', $this->descendantIds($filters['category']));
        }
        if (isset($filters['collection'])) {
            $query->whereHas('collections', fn (Builder $collection) => $collection
                ->where('product_collections.status', 'active')->where('product_collections.slug', $filters['collection']));
        }
        if (isset($filters['occasion'])) {
            $query->where('occasion', $filters['occasion']);
        }
        if (isset($filters['q'])) {
            $term = '%'.addcslashes($filters['q'], '\\%_').'%';
            $query->where(fn (Builder $product) => $product->whereLike('title', $term)
                ->orWhereLike('code', $term)->orWhereLike('description', $term)
                ->orWhereHas('category', fn (Builder $category) => $category->whereLike('label', $term))
                ->orWhereHas('variants', fn (Builder $variant) => $variant->where('is_active', true)->whereLike('sku', $term)));
        }

        $variantScope = function (Builder $variant) use ($filters): Builder {
            return $variant->where('is_active', true)
                ->when(isset($filters['size']), fn (Builder $q) => $q->where('size', $filters['size']))
                ->when(isset($filters['metal']), fn (Builder $q) => $q->whereHas('metalGrade.metal', fn (Builder $metal) => $metal->where('code', $filters['metal'])))
                ->when(isset($filters['purity']), fn (Builder $q) => $q->whereHas('metalGrade', fn (Builder $grade) => $grade->where('code', $filters['purity'])));
        };

        if (array_intersect(['size', 'metal', 'purity'], array_keys($filters)) !== []) {
            $query->whereHas('variants', $variantScope);
        }
        $availableScope = fn (Builder $variant) => $variantScope($variant)->whereHas(
            'inventoryBalance',
            fn (Builder $balance) => $balance->where('available', '>', 0),
        );
        match ($filters['availability'] ?? null) {
            'in-stock' => $query->whereHas('variants', $availableScope),
            'out-of-stock' => $query->whereDoesntHave('variants', $availableScope),
            default => null,
        };

        $query->with($this->cardRelations($variantScope));
        $sort = $filters['sort'] ?? 'featured';
        $at = now();
        $page = LengthAwarePaginator::resolveCurrentPage();

        if (str_starts_with($sort, 'price-') || isset($filters['min_price']) || isset($filters['max_price'])) {
            return $this->byPrice($query, $at, $page, $sort, $path, $filters);
        }

        $this->order($query, $sort);

        return $query->paginate(self::PER_PAGE, page: $page)->withPath($path)->appends($filters)
            ->through(fn (Product $product) => $this->card($product, $at));
    }

    public function detail(string $slug): Product
    {
        return $this->products()->where('slug', $slug)->with([
            'category', 'collections' => fn ($collection) => $collection->where('status', 'active'),
            'media' => fn ($media) => $media->where('status', 'active'),
            'certificates' => fn ($certificate) => $certificate->where('public_information', true),
            'stones.gemstone', 'attributeValues.attribute',
            'variants' => fn ($variant) => $variant->where('is_active', true)
                ->with(['metalGrade.metal', 'inventoryBalance'])->orderBy('id'),
        ])->firstOrFail();
    }

    public function variantData(ProductVariant $variant, CarbonInterface $at): array
    {
        $price = null;
        try {
            $price = $this->pricing->calculate($variant, at: $at);
        } catch (PriceUnavailable) {
            // A rate outage must never publish a zero or stale price.
        }

        return [
            'id' => $variant->id,
            'sku' => $variant->sku,
            'label' => $variant->label,
            'size' => $variant->size,
            'metal' => $variant->metalGrade?->metal?->name,
            'purity' => $variant->metalGrade?->label,
            'gross_weight' => $variant->gross_weight,
            'net_weight' => $variant->net_weight,
            'stock_mode' => $variant->stock_mode,
            'in_stock' => ($variant->inventoryBalance?->available ?? 0) > 0,
            'price' => $price,
        ];
    }

    public function card(Product $product, CarbonInterface $at): array
    {
        $variants = $product->variants->map(fn (ProductVariant $variant) => $this->variantData($variant, $at));
        $available = $variants->where('in_stock', true);
        $priced = $this->pricedVariants($variants);
        $variant = $priced->first() ?? $available->first() ?? $variants->first();
        $price = $variant['price'] ?? null;
        $images = $product->media->where('type', 'image')
            ->where(fn (ProductMedia $media) => $media->variant_id === null || $media->variant_id === ($variant['id'] ?? null))
            ->sortBy(fn (ProductMedia $media) => $media->variant_id === null)->values();

        return [
            'id' => $product->id,
            'slug' => $product->slug,
            'code' => $product->code,
            'title' => $product->title,
            'category' => $product->category->slug,
            'category_label' => $product->category->label,
            'description' => $product->description,
            'media' => $this->image($images->first(), $images->get(1)),
            'price' => $price === null ? null : ['amount' => $price['payable'], 'currency' => $price['currency']],
            'display_price' => $price === null ? 'Price unavailable' : ($priced->count() > 1 ? 'From ' : '').$price['currency'].' '.$price['payable'],
            'purity_label' => $variant['purity'] ?? null,
            'availability_label' => $available->isNotEmpty() ? 'In stock' : 'Out of stock',
            'in_stock' => $available->isNotEmpty(),
            'variant_count' => $variants->count(),
            'representative_sku' => $variant['sku'] ?? null,
            'badge' => $product->is_synthetic ? 'Development sample' : null,
            'synthetic' => $product->is_synthetic,
        ];
    }

    public function pricedVariants(Collection $variants): Collection
    {
        $available = $variants->where('in_stock', true);

        return ($available->isNotEmpty() ? $available : $variants)
            ->filter(fn (array $variant) => $variant['price'] !== null)
            ->sort(fn (array $a, array $b): int => BigDecimal::of($a['price']['payable'])->compareTo($b['price']['payable']));
    }

    public function categoryCard(ProductCategory $category): array
    {
        return [
            'slug' => $category->slug,
            'label' => $category->label,
            'description' => $category->description,
            'image_url' => $category->image_path === null ? null : asset(ltrim($category->image_path, '/')),
            'hover_src' => $this->hoverImage($category->image_path),
            'alt' => $category->image_alt,
        ];
    }

    public function filterOptions(): array
    {
        $variants = ProductVariant::query()->where('is_active', true)->whereIn('product_id', $this->products()->select('id'));

        return [
            'metals' => Metal::query()->whereHas('grades', fn (Builder $grade) => $grade
                ->whereIn('id', (clone $variants)->select('metal_grade_id')))
                ->with('grades')->orderBy('name')->get(),
            'sizes' => (clone $variants)->whereNotNull('size')->distinct()->orderBy('size')->pluck('size'),
            'occasions' => $this->products()->whereNotNull('occasion')->distinct()->orderBy('occasion')->pluck('occasion'),
        ];
    }

    public function image(?ProductMedia $media, ?ProductMedia $secondary = null): ?array
    {
        if ($media === null) {
            return null;
        }

        $src = asset(ltrim($media->path, '/'));
        $small = $media->small_path === null ? $src : asset(ltrim($media->small_path, '/'));
        $fixture = str_starts_with(ltrim($media->path, '/'), 'media/phase-03/');

        return [
            'src' => $small,
            'full_src' => $src,
            'srcset' => $fixture && $small !== $src ? $small.' 320w, '.$src.' 506w' : null,
            'secondary_src' => $secondary === null ? null : asset(ltrim($secondary->small_path ?? $secondary->path, '/')),
            'hover_src' => $this->hoverImage($media->path),
            'alt' => $media->alt,
            'width' => $fixture ? 506 : 600,
            'height' => $fixture ? 506 : 600,
        ];
    }

    private function hoverImage(?string $path): ?string
    {
        if (! str_starts_with(ltrim($path ?? '', '/'), 'media/phase-03/')) {
            return null;
        }

        $file = basename($path);

        return in_array($file, ['ring.webp', 'earrings.webp', 'necklace.webp', 'bracelet.webp'], true)
            ? asset('media/phase-03/hero-objects/'.$file)
            : null;
    }

    private function cardRelations(?callable $variantScope = null): array
    {
        return [
            'category',
            'media' => fn ($media) => $media->where('status', 'active')->where('type', 'image'),
            'variants' => fn ($variant) => ($variantScope === null ? $variant->where('is_active', true) : $variantScope($variant->getQuery()))
                ->with(['metalGrade.metal', 'inventoryBalance'])->orderBy('id'),
        ];
    }

    private function descendantIds(string $slug): array
    {
        $category = $this->categories()->get($slug);
        if ($category === null) {
            return [];
        }

        $ids = [$category->id];
        $remaining = $this->categories()->whereNotNull('parent_id')->groupBy('parent_id');
        for ($i = 0; $i < count($ids); $i++) {
            foreach ($remaining->get($ids[$i], []) as $child) {
                $ids[] = $child->id;
            }
        }

        return $ids;
    }

    private function order(Builder $query, string $sort): void
    {
        match ($sort) {
            'title-asc' => $query->orderBy('title')->orderBy('id'),
            'title-desc' => $query->orderByDesc('title')->orderBy('id'),
            'newest' => $query->orderByDesc('id'),
            default => $query->orderByDesc('featured')->orderBy('id'),
        };
    }

    private function byPrice(Builder $query, CarbonInterface $at, int $page, string $sort, string $path, array $filters): LengthAwarePaginator
    {
        $min = isset($filters['min_price']) ? BigDecimal::of($filters['min_price']) : null;
        $max = isset($filters['max_price']) ? BigDecimal::of($filters['max_price']) : null;
        $priced = [];
        $query->chunkById(100, function (Collection $products) use ($at, $min, $max, &$priced): void {
            foreach ($products as $product) {
                $card = $this->card($product, $at);
                $amount = isset($card['price']['amount']) ? BigDecimal::of($card['price']['amount']) : null;
                if (($min !== null && ($amount === null || $amount->isLessThan($min)))
                    || ($max !== null && ($amount === null || $amount->isGreaterThan($max)))) {
                    continue;
                }

                $priced[] = ['id' => $product->id, 'title' => $product->title, 'featured' => $product->featured, 'amount' => $amount, 'card' => $card];
            }
        });

        usort($priced, static function (array $a, array $b) use ($sort): int {
            return match ($sort) {
                'title-asc' => strnatcasecmp($a['title'], $b['title']) ?: ($a['id'] <=> $b['id']),
                'title-desc' => strnatcasecmp($b['title'], $a['title']) ?: ($a['id'] <=> $b['id']),
                'newest' => $b['id'] <=> $a['id'],
                'price-asc', 'price-desc' => match (true) {
                    $a['amount'] === null && $b['amount'] === null => $a['id'] <=> $b['id'],
                    $a['amount'] === null => 1,
                    $b['amount'] === null => -1,
                    default => ($a['amount']->compareTo($b['amount']) * ($sort === 'price-desc' ? -1 : 1)) ?: ($a['id'] <=> $b['id']),
                },
                default => ($b['featured'] <=> $a['featured']) ?: ($a['id'] <=> $b['id']),
            };
        });

        return new LengthAwarePaginator(
            array_column(array_slice($priced, ($page - 1) * self::PER_PAGE, self::PER_PAGE), 'card'),
            count($priced),
            self::PER_PAGE,
            $page,
            ['path' => $path, 'query' => $filters],
        );
    }
}
