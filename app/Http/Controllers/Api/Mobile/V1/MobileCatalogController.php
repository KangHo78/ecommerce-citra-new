<?php

namespace App\Http\Controllers\Api\Mobile\V1;

use App\Support\StockTracking;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\Mobile\V1\MobileProductDetailResource;
use App\Http\Resources\Api\Mobile\V1\MobileProductListResource;
use App\Models\Banner;
use App\Models\CategoryDetail;
use App\Models\MainCategory;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\TransactionDetail;
use App\Support\CatalogImageUrl;
use App\Support\ProductSearch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MobileCatalogController extends Controller
{
    private const SIZE_SORTS = ['size_asc', 'size_desc'];

    // Kode atribut spesifikasi yang menyimpan ukuran produk (lihat template spesifikasi dinamis).
    private const SIZE_ATTRIBUTE_CODES = ['size_inch', 'nominal_size', 'size', 'diameter', 'thread_size'];

    private const SOLD_TRANSACTION_STATUSES = ['paid', 'settlement', 'capture', 'process', 'processing', 'kirim', 'shipping', 'shipped', 'selesai', 'completed', 'delivered'];

    public function home(Request $request): JsonResponse
    {
        // Saat stok dilacak, beranda hanya menampilkan produk yang punya minimal satu varian berstok.
        $products = $this->baseProductQuery()
            ->when(StockTracking::enabled(), fn ($query) => $query->whereHas('productVariants', fn ($variant) => $variant->where('stock', '>', 0)))
            ->latest('id')
            ->limit(8)
            ->get();

        return response()->json([
            'data' => [
                'hero_banners' => $this->activeBanners('mobile_hero', 6),
                'banners' => $this->activeBanners('carousel', 5),
                'categories' => $this->categoryTree(8),
                'featured_products' => MobileProductListResource::collection($products)->resolve($request),
            ],
        ]);
    }

    public function categories(): JsonResponse
    {
        return response()->json(['data' => $this->categoryTree()]);
    }

    public function products(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:160'],
            'seller' => ['nullable', 'string', 'max:160'],
            'in_stock' => ['nullable', 'boolean'],
            'min_price' => ['nullable', 'integer', 'min:0'],
            'max_price' => ['nullable', 'integer', 'min:0', 'gte:min_price'],
            'sort' => ['nullable', Rule::in(['newest', 'best_selling', 'name_asc', 'name_desc', 'price_asc', 'price_desc', ...self::SIZE_SORTS])],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:24'],
        ]);

        $query = $this->baseProductQuery();
        $this->applyFilters($query, $validated);
        if (filled($validated['q'] ?? null) && blank($validated['sort'] ?? null)) {
            ProductSearch::orderByRelevance($query, $validated['q']);
        }
        $sort = $validated['sort'] ?? 'newest';
        $perPage = (int) ($validated['per_page'] ?? 12);

        if (in_array($sort, self::SIZE_SORTS, true)) {
            $paginator = $this->paginateBySize($request, $query, $sort === 'size_desc', $perPage);
        } else {
            $this->applySort($query, $sort);
            $paginator = $query->paginate($perPage)->withQueryString();
        }

        return MobileProductListResource::collection($paginator)->response();
    }

    public function product(Request $request, string $slug): MobileProductDetailResource
    {
        $product = $this->baseProductQuery(true)
            ->where('slug', $slug)
            ->firstOrFail();

        return new MobileProductDetailResource($product);
    }

    public function related(Request $request, string $slug): JsonResponse
    {
        $product = Product::query()
            ->storefrontVisible()
            ->where('slug', $slug)
            ->firstOrFail(['id', 'company_id', 'main_category_id', 'category_detail_id']);

        $limit = 8;
        $related = collect();
        $candidates = [
            fn (Builder $query) => $product->category_detail_id ? $query->where('category_detail_id', $product->category_detail_id) : null,
            fn (Builder $query) => $product->main_category_id ? $query->where('main_category_id', $product->main_category_id) : null,
            fn (Builder $query) => $product->company_id ? $query->where('company_id', $product->company_id) : null,
            fn (Builder $query) => $query,
        ];

        foreach ($candidates as $scope) {
            $remaining = $limit - $related->count();
            if ($remaining <= 0) {
                break;
            }

            $query = $this->baseProductQuery()->whereKeyNot($product->id);
            if ($scope($query) === null) {
                continue;
            }

            $related = $related->merge($query
                ->whereNotIn('products.id', $related->pluck('id'))
                ->latest('id')
                ->limit($remaining)
                ->get());
        }

        return response()->json([
            'data' => MobileProductListResource::collection($related->values())->resolve($request),
        ]);
    }

    public function suggestions(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:100'],
        ]);

        $term = $validated['q'];
        $query = $this->baseProductQuery();
        $this->applySearch($query, $term);
        ProductSearch::orderByRelevance($query, $term);

        return response()->json([
            'data' => MobileProductListResource::collection($query->latest('id')->limit(8)->get())->resolve($request),
        ]);
    }

    private function baseProductQuery(bool $detail = false): Builder
    {
        $relations = [
            'company:id,name,slug',
            'mainCategory',
            'categoryDetail',
            'productVariants.variant',
            'productVariants.attributeValues.definition',
        ];

        if ($detail) {
            $relations[] = 'mainCategory.defaultSpecificationTemplate.fields.definition';
            $relations[] = 'categoryDetail.specificationTemplate.fields.definition';
            $relations[] = 'productVariants.product';
        }

        return Product::query()
            ->storefrontVisible()
            ->whereNotNull('slug')
            ->whereHas('productVariants')
            ->with($relations);
    }

    private function applyFilters(Builder $query, array $filters): void
    {
        if (filled($filters['q'] ?? null)) {
            $this->applySearch($query, $filters['q']);
        }

        if (filled($filters['category'] ?? null)) {
            $slug = $filters['category'];
            $query->where(fn ($category) => $category
                ->whereHas('mainCategory', fn ($main) => $main->where('slug', $slug))
                ->orWhereHas('categoryDetail', fn ($detail) => $detail->where('slug', $slug)));
        }

        if (filled($filters['seller'] ?? null)) {
            $query->whereHas('company', fn ($company) => $company->where('slug', $filters['seller'])->where('is_active', true));
        }

        if (StockTracking::enabled() && (($filters['in_stock'] ?? false) === true || ($filters['in_stock'] ?? null) === '1')) {
            $query->whereHas('productVariants', fn ($variant) => $variant->where('stock', '>', 0));
        }

        if (array_key_exists('min_price', $filters)) {
            $query->whereHas('productVariants', fn ($variant) => $variant->where('price', '>=', $filters['min_price']));
        }

        if (array_key_exists('max_price', $filters)) {
            $query->whereHas('productVariants', fn ($variant) => $variant->where('price', '<=', $filters['max_price']));
        }
    }

    private function applySearch(Builder $query, string $term): void
    {
        ProductSearch::apply($query, $term, function ($product, string $like): void {
            $product
                ->whereRaw('LOWER(name) like ?', [$like])
                ->orWhereRaw('LOWER(COALESCE(description, ?)) like ?', ['', $like])
                ->orWhereHas('company', fn ($company) => $company->whereRaw('LOWER(name) like ?', [$like]))
                ->orWhereHas('mainCategory', fn ($category) => $category->whereRaw('LOWER(name) like ?', [$like]))
                ->orWhereHas('categoryDetail', fn ($category) => $category->whereRaw('LOWER(name) like ?', [$like]))
                ->orWhereHas('productVariants', function ($variant) use ($like) {
                    $variant
                        ->whereRaw('LOWER(COALESCE(sku, ?)) like ?', ['', $like])
                        ->orWhereHas('variant', fn ($value) => $value
                            ->whereRaw('LOWER(name) like ?', [$like])
                            ->orWhereRaw('LOWER(value) like ?', [$like]))
                        ->orWhereHas('attributeValues', fn ($attribute) => $attribute
                            ->whereRaw('LOWER(COALESCE(value_text, ?)) like ?', ['', $like])
                            ->orWhereRaw('CAST(value_number AS CHAR) like ?', [$like]));
                });
        });
    }

    private function applySort(Builder $query, string $sort): void
    {
        match ($sort) {
            'best_selling' => $query
                ->orderByDesc(TransactionDetail::query()
                    ->selectRaw('COALESCE(SUM(transaction_details.quantity), 0)')
                    ->whereColumn('transaction_details.product_id', 'products.id')
                    ->whereHas('transaction', fn ($transaction) => $transaction
                        ->whereIn(DB::raw('LOWER(status)'), self::SOLD_TRANSACTION_STATUSES)))
                ->latest('id'),
            'name_asc' => $query->orderBy('name'),
            'name_desc' => $query->orderByDesc('name'),
            'price_asc' => $query->orderBy(ProductVariant::query()
                ->selectRaw('MIN(price)')
                ->whereColumn('product_variants.product_id', 'products.id')),
            'price_desc' => $query->orderByDesc(ProductVariant::query()
                ->selectRaw('MIN(price)')
                ->whereColumn('product_variants.product_id', 'products.id')),
            default => $query->latest('id'),
        };
    }

    /**
     * Ukuran disimpan sebagai teks bebas ("1/2", "1-1/2", "M10", "DN50"), jadi urutannya
     * dihitung di PHP lalu dipaginasi manual. Produk tanpa ukuran selalu ditaruh di akhir.
     */
    private function paginateBySize(Request $request, Builder $query, bool $descending, int $perPage): LengthAwarePaginator
    {
        $products = (clone $query)->setEagerLoads([])->reorder()->toBase()->get(['products.id', 'products.name']);
        $sizes = $this->productSizes((clone $query)->setEagerLoads([])->reorder()->select('products.id'), $descending);

        // Banyak produk hanya mencantumkan ukuran di nama (mis. "BLIND FLANGE ... RF 3/4\""), jadi pakai itu sebagai cadangan.
        foreach ($products as $product) {
            $sizes[$product->id] ??= self::sizeFromName((string) $product->name);
        }

        $ordered = $products
            ->sort(function ($a, $b) use ($sizes, $descending): int {
                $sizeA = $sizes[$a->id] ?? null;
                $sizeB = $sizes[$b->id] ?? null;

                if ($sizeA === null || $sizeB === null) {
                    return [$sizeA === null, strcasecmp((string) $a->name, (string) $b->name), $a->id]
                        <=> [$sizeB === null, 0, $b->id];
                }

                return [$descending ? $sizeB : $sizeA, strcasecmp((string) $a->name, (string) $b->name), $a->id]
                    <=> [$descending ? $sizeA : $sizeB, 0, $b->id];
            })
            ->pluck('id')
            ->values();

        $page = max(1, (int) $request->query('page', 1));
        $pageIds = $ordered->forPage($page, $perPage)->values();
        $items = $pageIds->isEmpty()
            ? collect()
            : (clone $query)->whereIn('products.id', $pageIds)->get()
                ->sortBy(fn (Product $product) => $pageIds->search($product->id))
                ->values();

        return new LengthAwarePaginator($items, $ordered->count(), $perPage, $page, [
            'path' => $request->url(),
            'query' => $request->query(),
        ]);
    }

    /**
     * Nilai ukuran per produk dalam milimeter: terkecil untuk urutan naik, terbesar untuk urutan turun.
     *
     * @return array<int, float>
     */
    private function productSizes(Builder $productIds, bool $descending): array
    {
        return DB::table('product_variant_attributes')
            ->join('product_variants', 'product_variants.id', '=', 'product_variant_attributes.product_variant_id')
            ->join('attribute_definitions', 'attribute_definitions.id', '=', 'product_variant_attributes.attribute_definition_id')
            ->whereIn(DB::raw('LOWER(attribute_definitions.code)'), self::SIZE_ATTRIBUTE_CODES)
            ->whereIn('product_variants.product_id', $productIds)
            ->get([
                'product_variants.product_id',
                'product_variant_attributes.value_text',
                'product_variant_attributes.value_number',
                'attribute_definitions.unit',
            ])
            ->map(fn ($row) => [
                'product_id' => (int) $row->product_id,
                'size' => self::sizeInMillimeters($row->value_text, $row->value_number, $row->unit),
            ])
            ->filter(fn (array $row) => $row['size'] !== null)
            ->groupBy('product_id')
            ->map(fn (Collection $rows) => $descending ? $rows->max('size') : $rows->min('size'))
            ->all();
    }

    private static function sizeFromName(string $name): ?float
    {
        $name = strtolower($name);

        // Ukuran inci diikuti tanda kutip/inch: 3/4", 1-1/2", 1.1/2", 20", 2 inch. Ambil yang terakhir di nama.
        if (preg_match_all('/(\d+\s*[- .]\s*\d+\s*\/\s*\d+|\d+\s*\/\s*\d+|\d+(?:[.,]\d+)?)\s*(?:"|\'\'|inch\b|inci\b)/', $name, $matches) > 0) {
            return self::sizeInMillimeters(end($matches[1]).'"', null, 'inch');
        }

        if (preg_match('/\b(dn\s*\d+|m\d+(?:[.,]\d+)?)\b/', $name, $match) === 1) {
            return self::sizeInMillimeters($match[1], null, null);
        }

        return null;
    }

    private static function sizeInMillimeters(?string $text, mixed $number, ?string $unit): ?float
    {
        $isInch = in_array(strtolower(trim((string) $unit)), ['inch', 'in', '"'], true);
        $text = strtolower(trim((string) $text));
        $value = null;

        if ($text !== '') {
            if (preg_match('/^(m|dn)\s*\d/', $text) === 1) {
                $isInch = false;
            } elseif (str_contains($text, '"') || str_contains($text, 'inch') || preg_match('/\d\s*in\b/', $text) === 1) {
                $isInch = true;
            }

            if (preg_match('/(?:(\d+)\s*[- .]\s*)?(\d+)\s*\/\s*(\d+)/', $text, $match) === 1 && (int) $match[3] > 0) {
                $value = (float) ($match[1] ?: 0) + (int) $match[2] / (int) $match[3];
            } elseif (preg_match('/\d+(?:[.,]\d+)?/', $text, $match) === 1) {
                $value = (float) str_replace(',', '.', $match[0]);
            }
        } elseif (is_numeric($number)) {
            $value = (float) $number;
        }

        if ($value === null) {
            return null;
        }

        return $isInch ? $value * 25.4 : $value;
    }

    private function categoryTree(?int $limit = null): array
    {
        $visibleProducts = Product::query()->storefrontVisible()->whereHas('productVariants');
        $mainCounts = (clone $visibleProducts)
            ->whereNotNull('main_category_id')
            ->selectRaw('main_category_id, COUNT(*) as aggregate')
            ->groupBy('main_category_id')
            ->pluck('aggregate', 'main_category_id');
        $detailCounts = (clone $visibleProducts)
            ->whereNotNull('category_detail_id')
            ->selectRaw('category_detail_id, COUNT(*) as aggregate')
            ->groupBy('category_detail_id')
            ->pluck('aggregate', 'category_detail_id');

        $query = MainCategory::query()
            ->whereKey($mainCounts->keys())
            ->with(['categoryDetails' => fn ($details) => $details->whereKey($detailCounts->keys())->orderBy('name')])
            ->orderBy('name');

        if ($limit !== null) {
            $query->limit($limit);
        }

        return $query->get()->map(fn (MainCategory $category) => [
            'id' => (int) $category->id,
            'name' => (string) $category->name,
            'slug' => (string) $category->slug,
            'image' => CatalogImageUrl::make($category->image),
            'products_count' => (int) ($mainCounts[$category->id] ?? 0),
            'children' => $category->categoryDetails->map(fn (CategoryDetail $detail) => [
                'id' => (int) $detail->id,
                'name' => (string) $detail->name,
                'slug' => (string) $detail->slug,
                'products_count' => (int) ($detailCounts[$detail->id] ?? 0),
            ])->values(),
        ])->values()->all();
    }

    private function activeBanners(string $type, int $limit)
    {
        return Banner::query()
            ->where('is_active', true)
            ->where('type', $type)
            ->where(fn ($query) => $query->whereNull('company_id')->orWhereHas('company', fn ($company) => $company->where('is_active', true)))
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(fn (Banner $banner) => [
                'id' => (int) $banner->id,
                'title' => (string) ($banner->title ?? ''),
                'image' => CatalogImageUrl::make($banner->image),
                'target_url' => $this->safeTargetUrl($banner->target_url),
                'header_tone' => $banner->header_tone === 'dark' ? 'dark' : 'light',
            ])
            ->values();
    }

    private function safeTargetUrl(?string $target): ?string
    {
        $value = trim((string) $target);
        if ($value === '') {
            return null;
        }

        return str_starts_with($value, '/') && ! str_starts_with($value, '//') ? $value : null;
    }
}
