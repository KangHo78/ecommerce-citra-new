<?php

namespace App\Services;

use App\Models\CategoryDetail;
use App\Models\MainCategory;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Support\StockTracking;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Katalog toko yang disaring dan diurutkan di database, per halaman. Halaman depan, Kategori, dan Cari dulu memuat
 * semua produk ke browser; dengan ribuan barang dari ERP itu membuat halaman 5 MB dan 20+ detik.
 *
 * Saringan: parents (slug kategori utama), item (slug detail kategori), q (cari), stock (hanya yang ada stok),
 * sector (slug bidang proyek/industri), rating (minimal), variants ([kunci => [nilai]] atribut spesifikasi), sort (newest|cheap|expensive|rating|sold).
 */
class StorefrontCatalog
{
    public const DELIVERED = ['paid', 'settlement', 'capture', 'process', 'processing', 'kirim', 'shipping', 'shipped', 'selesai', 'completed', 'delivered'];

    /** Relasi yang dipakai kartu produk. */
    public const CARD_RELATIONS = [
        'company',
        'mainCategory.defaultSpecificationTemplate.fields.definition',
        'categoryDetail.specificationTemplate.fields.definition',
        'productVariants.variant',
        'productVariants.attributeValues.definition',
        'flashSaleItems.flashSale',
    ];

    public const MAX_PER_PAGE = 60;

    /**
     * @param  callable(Product, ProductVariant): array  $pairs  pasangan atribut filter per varian (aturan kontroler)
     */
    public function __construct(private $pairs = null) {}

    public function withPairs(callable $pairs): self
    {
        return new self($pairs);
    }

    /** Normalisasi saringan dari request (array mentah). */
    public static function filters(array $input): array
    {
        $list = fn ($v) => array_values(array_filter(array_map(fn ($x) => trim((string) $x), is_array($v) ? $v : explode(',', (string) $v)), fn ($x) => $x !== ''));
        $variants = [];
        foreach ((array) ($input['variants'] ?? []) as $key => $values) {
            $key = self::norm($key);
            $values = array_map([self::class, 'norm'], $list($values));
            if ($key !== '' && $values !== []) {
                $variants[$key] = $values;
            }
        }

        return [
            'parents' => $list($input['parents'] ?? []),
            'item' => trim((string) ($input['item'] ?? '')),
            'sector' => trim((string) ($input['sector'] ?? '')),
            'q' => trim((string) ($input['q'] ?? '')),
            'stock' => StockTracking::enabled() && filter_var($input['stock'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'rating' => max(0, min(5, (float) ($input['rating'] ?? 0))),
            'variants' => $variants,
            'sort' => in_array($input['sort'] ?? '', ['newest', 'cheap', 'expensive', 'rating', 'sold', 'relevance'], true) ? $input['sort'] : 'newest',
        ];
    }

    public static function norm($value): string
    {
        return mb_strtolower(trim((string) $value));
    }

    /** Query produk tampil yang lolos saringan, tanpa saringan atribut varian dan tanpa urutan. */
    public function base(array $f): Builder
    {
        $q = Product::query()->storefrontVisible();
        if ($f['parents'] !== []) {
            $q->whereIn('products.main_category_id', MainCategory::query()->whereIn('slug', $f['parents'])->select('id'));
        }
        if ($f['item'] !== '') {
            $q->whereIn('products.category_detail_id', CategoryDetail::query()->where('slug', $f['item'])->select('id'));
        }
        if (($f['sector'] ?? '') !== '') {
            $q->whereIn('products.id', DB::table('product_project_sector')
                ->join('project_sectors', 'project_sectors.id', '=', 'product_project_sector.project_sector_id')
                ->where('project_sectors.slug', $f['sector'])->where('project_sectors.is_active', true)
                ->select('product_project_sector.product_id'));
        }
        if ($f['q'] !== '') {
            $term = '%'.mb_strtolower($f['q']).'%';
            $q->where(function (Builder $b) use ($term) {
                $b->whereRaw('LOWER(products.name) like ?', [$term])
                    ->orWhereRaw('LOWER(products.description) like ?', [$term])
                    ->orWhereHas('mainCategory', fn ($mq) => $mq->whereRaw('LOWER(name) like ?', [$term]))
                    ->orWhereHas('categoryDetail', fn ($cq) => $cq->whereRaw('LOWER(name) like ?', [$term]))
                    ->orWhereHas('productVariants', fn ($vq) => $vq->whereRaw('LOWER(sku) like ?', [$term]))
                    ->orWhereHas('productVariants.variant', fn ($vq) => $vq->whereRaw('LOWER(value) like ?', [$term]))
                    ->orWhereHas('productVariants.attributeValues', fn ($aq) => $aq->whereRaw('LOWER(COALESCE(value_text, \'\')) like ?', [$term]));
            });
        }
        if ($f['stock']) {
            $q->whereHas('productVariants', fn ($vq) => $vq->where('stock', '>', 0));
        }
        if ($f['rating'] > 0) {
            $q->whereIn('products.id', DB::query()->fromSub($this->ratingAgg(), 'ra')->where('ra.value', '>=', $f['rating'])->select('ra.product_id'));
        }

        return $q;
    }

    /** Query lengkap: + saringan atribut varian (dihitung hanya atas produk beratribut) + urutan. */
    public function query(array $f): Builder
    {
        $q = $this->base($f);
        if ($f['variants'] !== []) {
            $q->whereIn('products.id', $this->variantMatches($f) ?: [0]);
        }
        if ($f['sort'] === 'relevance') {
            // Nama memuat kata cari didahulukan, lalu yang paling laku.
            $q->select('products.*')->leftJoinSub($this->soldAgg(), 'sold_agg', 'sold_agg.product_id', '=', 'products.id')
                ->orderByRaw('case when LOWER(products.name) like ? then 0 else 1 end', ['%'.mb_strtolower($f['q']).'%'])
                ->orderByRaw('coalesce(sold_agg.value, 0) desc')->orderByDesc('products.id');

            return $q;
        }

        return $this->sort($q, $f['sort']);
    }

    /** @return array{data: Collection<int, Product>, total: int, page: int, per_page: int, last_page: int} */
    public function page(array $f, int $page = 1, int $perPage = 12): array
    {
        $perPage = max(1, min(self::MAX_PER_PAGE, $perPage));
        $query = $this->query($f);
        $total = (clone $query)->reorder()->count();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($page, $lastPage));
        $products = $query->with(self::CARD_RELATIONS)->forPage($page, $perPage)->get();

        return ['data' => $products, 'total' => $total, 'page' => $page, 'per_page' => $perPage, 'last_page' => $lastPage];
    }

    /**
     * Halaman pertama tanpa saringan (beranda): id produk + total di-cache sebentar, lalu model dimuat ulang (kartu
     * tetap memakai data terbaru dan status wishlist per pengunjung).
     *
     * @return array{data: Collection<int, Product>, total: int, page: int, per_page: int, last_page: int}
     */
    public function cachedFirstPage(string $sort, int $perPage): array
    {
        // Saat stok dilacak, beranda hanya menampilkan produk yang punya minimal satu varian berstok.
        $f = self::filters(['sort' => $sort, 'stock' => StockTracking::enabled()]);
        [$ids, $total] = Cache::remember("storefront:first:{$sort}:{$perPage}", 300, function () use ($f, $perPage) {
            $query = $this->query($f);

            return [(clone $query)->limit($perPage)->pluck('products.id')->all(), (clone $query)->reorder()->count()];
        });
        $products = Product::query()->with(self::CARD_RELATIONS)->whereIn('id', $ids)->get()
            ->sortBy(fn (Product $p) => array_search($p->id, $ids, true))->values();

        return ['data' => $products, 'total' => $total, 'page' => 1, 'per_page' => $perPage, 'last_page' => max(1, (int) ceil($total / $perPage))];
    }

    /** Kosongkan cache katalog (dipanggil sesudah sinkron ERP supaya beranda langsung ikut berubah). */
    public static function flush(): void
    {
        foreach (['storefront:parent-counts', 'storefront:variant-facets', 'storefront:first:sold:12', 'storefront:first:rating:10'] as $key) {
            Cache::forget($key);
        }
    }

    /** Pilihan filter atribut tanpa saringan (beranda), di-cache sebentar. */
    public function cachedVariantFacets(): array
    {
        return Cache::remember('storefront:variant-facets', 300, fn () => $this->variantFacets(self::filters([])));
    }

    public function sort(Builder $q, string $sort): Builder
    {
        $q->select('products.*');
        // Agregat dihitung sekali per tabel (join), bukan subquery per baris produk.
        $join = function (string $alias, $sub) use ($q) {
            $q->leftJoinSub($sub, $alias, "{$alias}.product_id", '=', 'products.id');
        };

        return match ($sort) {
            'cheap', 'expensive' => tap($q, fn () => $join('price_agg', $this->priceAgg()))
                ->orderByRaw('price_agg.value is null')->orderBy('price_agg.value', $sort === 'cheap' ? 'asc' : 'desc')->orderByDesc('products.id'),
            'rating' => tap($q, fn () => $join('rating_agg', $this->ratingAgg()))
                ->orderByRaw('coalesce(rating_agg.value, 0) desc')->orderByDesc('products.id'),
            'sold' => tap($q, fn () => $join('sold_agg', $this->soldAgg()))
                ->orderByRaw('coalesce(sold_agg.value, 0) desc')->orderByDesc('products.id'),
            default => $q->orderByDesc('products.id'),
        };
    }

    private function priceAgg()
    {
        return DB::table('product_variants')->where('price', '>', 0)->groupBy('product_id')->select('product_id', DB::raw('min(price) as value'));
    }

    private function ratingAgg()
    {
        return DB::table('transaction_product_reviews as r')->join('transaction_details as d', 'd.id', '=', 'r.transaction_detail_id')
            ->where('r.is_hidden', false)->groupBy('d.product_id')->select('d.product_id', DB::raw('avg(r.rating) as value'));
    }

    private function soldAgg()
    {
        return DB::table('transaction_details as d')->join('transactions as t', 't.id', '=', 'd.transaction_id')
            ->whereIn(DB::raw('LOWER(t.status)'), self::DELIVERED)->whereNotNull('d.product_id')
            ->groupBy('d.product_id')->select('d.product_id', DB::raw('sum(d.quantity) as value'));
    }

    /** Detail kategori (slug => nama, jumlah) untuk kategori utama terpilih. */
    public function itemFacets(array $f): array
    {
        if ($f['parents'] === []) {
            return [];
        }
        $only = ['parents' => $f['parents'], 'item' => '', 'sector' => $f['sector'] ?? '', 'q' => $f['q'], 'stock' => false, 'rating' => 0, 'variants' => [], 'sort' => 'newest'];

        return DB::query()->fromSub($this->base($only)->select('products.category_detail_id'), 'p')
            ->join('category_details', 'category_details.id', '=', 'p.category_detail_id')
            ->groupBy('category_details.slug', 'category_details.name')
            ->orderBy('category_details.name')
            ->get([DB::raw('category_details.slug as slug'), DB::raw('category_details.name as name'), DB::raw('count(*) as count')])
            ->map(fn ($r) => ['slug' => (string) $r->slug, 'name' => (string) $r->name, 'count' => (int) $r->count])
            ->all();
    }

    /** Kategori utama (slug, nama, jumlah) dari produk yang lolos saringan tanpa saringan kategori, mis. hasil cari. */
    public function parentFacets(array $f): array
    {
        return DB::query()->fromSub($this->base([...$f, 'parents' => [], 'item' => '', 'stock' => false, 'rating' => 0])->select('products.main_category_id'), 'p')
            ->join('main_categories', 'main_categories.id', '=', 'p.main_category_id')
            ->groupBy('main_categories.slug', 'main_categories.name')
            ->orderBy('main_categories.name')
            ->get([DB::raw('main_categories.slug as slug'), DB::raw('main_categories.name as name'), DB::raw('count(*) as count')])
            ->map(fn ($r) => ['slug' => (string) $r->slug, 'name' => (string) $r->name, 'count' => (int) $r->count])
            ->all();
    }

    /** Jumlah produk tampil per kategori utama (slug => jumlah), di-cache singkat. */
    public function parentCounts(): array
    {
        return Cache::remember('storefront:parent-counts', 300, fn () => DB::query()->fromSub(Product::query()->storefrontVisible()->select('products.main_category_id'), 'p')
            ->join('main_categories', 'main_categories.id', '=', 'p.main_category_id')
            ->groupBy('main_categories.slug')
            ->pluck(DB::raw('count(*)'), 'main_categories.slug')
            ->map(fn ($n) => (int) $n)
            ->all());
    }

    /**
     * Pilihan filter atribut: [kunci => {label, values: [normal => tampil]}] dari produk beratribut yang lolos saringan
     * (tanpa saringan atribut itu sendiri). Atribut hanya diisi di toko untuk sebagian kecil produk, jadi muat produk itu saja.
     */
    public function variantFacets(array $f): array
    {
        $groups = [];
        foreach ($this->attributeProducts($f) as $product) {
            foreach ($product->productVariants as $variant) {
                foreach ($this->pairsOf($product, $variant) as $pair) {
                    $key = self::norm($pair['key'] ?? $pair['name'] ?? '');
                    $name = trim((string) ($pair['name'] ?? ''));
                    $value = trim((string) ($pair['value'] ?? ''));
                    if ($key === '' || $name === '' || $value === '') {
                        continue;
                    }
                    $groups[$key] ??= ['label' => $name, 'values' => []];
                    $groups[$key]['values'][self::norm($value)] = $value;
                }
            }
        }

        return $groups;
    }

    /** Id produk beratribut yang punya varian cocok dengan semua grup saringan atribut (dan stok bila diminta). */
    private function variantMatches(array $f): array
    {
        $ids = [];
        foreach ($this->attributeProducts($f) as $product) {
            foreach ($product->productVariants as $variant) {
                if ($f['stock'] && (int) $variant->stock < 1) {
                    continue;
                }
                $pairs = collect($this->pairsOf($product, $variant));
                $ok = collect($f['variants'])->every(fn ($values, $key) => $pairs->contains(fn ($p) => self::norm($p['key'] ?? $p['name'] ?? '') === $key
                    && in_array(self::norm($p['value'] ?? ''), $values, true)));
                if ($ok) {
                    $ids[] = (int) $product->id;
                    break;
                }
            }
        }

        return $ids;
    }

    /** @return Collection<int, Product> */
    private function attributeProducts(array $f): Collection
    {
        return $this->base([...$f, 'variants' => []])
            ->whereHas('productVariants.attributeValues')
            ->with([
                'mainCategory.defaultSpecificationTemplate.fields.definition',
                'categoryDetail.specificationTemplate.fields.definition',
                'productVariants' => fn ($q) => $q->whereHas('attributeValues'),
                'productVariants.attributeValues.definition',
            ])
            ->get();
    }

    private function pairsOf(Product $product, $variant): array
    {
        return $this->pairs ? ($this->pairs)($product, $variant) : [];
    }
}
