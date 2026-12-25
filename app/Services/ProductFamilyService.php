<?php

namespace App\Services;

use App\Models\Product;
use App\Support\ProductFamily;
use App\Support\StockTracking;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Barang sejenis beda ukuran (products.family_key): satu kartu di katalog, daftar ukuran di halaman produk. */
class ProductFamilyService
{
    /** Kunci kelompok yang selalu terisi: barang tanpa ukuran menjadi kelompoknya sendiri. */
    public const GROUP = 'coalesce(products.family_key, cast(products.id as char))';

    /** Sisakan satu produk (id terbaru) per jenis dari query yang sudah disaring. */
    public static function collapse(Builder $query): Builder
    {
        $representatives = (clone $query)->setEagerLoads([])->reorder()->toBase()
            ->select([])->selectRaw('max(products.id) as id')->groupByRaw(self::GROUP);

        return $query->whereIn('products.id', DB::query()->fromSub($representatives, 'representatives')->select('representatives.id'));
    }

    /**
     * Ringkasan jenis untuk kartu: [product_id => {name, count, sizes, price_min, price_max}]. Hanya untuk produk yang
     * punya ukuran lain. Bila hasil cari hanya cocok dengan satu ukuran ($matches), kartu tetap menampilkan ukuran itu.
     *
     * @param  iterable<Product>  $products
     * @param  Builder|null  $matches  query produk yang cocok dengan pencarian
     * @return array<int, array{name: string, count: int, sizes: string, price_min: int, price_max: int, single_match: bool}>
     */
    public function summaries(iterable $products, ?Builder $matches = null): array
    {
        $products = collect($products)->filter(fn (Product $product) => $product->family_key !== null);
        $keys = $products->pluck('family_key')->unique()->values();
        if ($keys->isEmpty()) {
            return [];
        }

        $members = Product::query()->storefrontVisible()->whereIn('family_key', $keys)
            ->leftJoin('product_variants', fn ($join) => $join->on('product_variants.product_id', '=', 'products.id')->where('product_variants.price', '>', 0))
            ->groupBy('products.id', 'products.family_key', 'products.name')
            ->toBase()
            ->get(['products.id', 'products.family_key', 'products.name', DB::raw('min(product_variants.price) as price_min'), DB::raw('max(product_variants.price) as price_max')])
            ->groupBy('family_key');
        $matched = $matches === null ? null : (clone $matches)->setEagerLoads([])->reorder()->toBase()->whereIn('products.family_key', $keys)
            ->select([])->selectRaw('products.family_key as family_key, count(*) as aggregate')->groupBy('products.family_key')->pluck('aggregate', 'family_key');

        return $products->mapWithKeys(function (Product $product) use ($members, $matched) {
            $family = $members->get($product->family_key, collect());
            if ($family->count() < 2) {
                return [];
            }
            $sizes = $this->sortedSizes($family->pluck('name'));
            $prices = $family->pluck('price_min')->filter();

            return [(int) $product->id => [
                'name' => ProductFamily::parse((string) $product->name)['name'],
                'count' => $family->count(),
                'sizes' => $sizes->first() === $sizes->last() ? (string) $sizes->first() : $sizes->first().' - '.$sizes->last(),
                'price_min' => (int) $prices->min(),
                'price_max' => (int) $family->pluck('price_max')->max(),
                'single_match' => $matched !== null && (int) ($matched[$product->family_key] ?? 0) === 1,
            ]];
        })->all();
    }

    /**
     * Semua ukuran dari jenis yang sama, dari terkecil; kosong bila barang tidak punya ukuran lain.
     *
     * @return list<array{id: int, slug: string, size: string, variant_id: int, sku: string, price: int, stock: int, available: bool, is_current: bool}>
     */
    public function sizes(Product $product): array
    {
        if ($product->family_key === null) {
            return [];
        }

        $rows = Product::query()->storefrontVisible()->where('family_key', $product->family_key)->whereNotNull('slug')
            ->with(['productVariants:id,product_id,sku,price,stock'])->get(['id', 'name', 'slug'])
            ->filter(fn (Product $member) => $member->productVariants->isNotEmpty())
            ->map(function (Product $member) use ($product) {
                $variant = $member->productVariants->sortBy('id')->first();

                return [
                    'id' => (int) $member->id,
                    'slug' => (string) $member->slug,
                    'size' => ProductFamily::parse((string) $member->name)['size'],
                    'variant_id' => (int) $variant->id,
                    'sku' => (string) $variant->sku,
                    'price' => (int) $variant->price,
                    'stock' => StockTracking::forDisplay($variant->stock),
                    'available' => StockTracking::available($variant->stock),
                    'is_current' => $member->id === $product->id,
                ];
            });

        return $rows->count() < 2 ? [] : $rows->sort(fn (array $a, array $b) => $this->compare($a['size'], $b['size']) ?: $a['id'] <=> $b['id'])->values()->all();
    }

    private function sortedSizes(Collection $names): Collection
    {
        return $names->map(fn ($name) => ProductFamily::parse((string) $name)['size'])->unique()->sort(fn ($a, $b) => $this->compare($a, $b))->values();
    }

    private function compare(string $a, string $b): int
    {
        // Dibandingkan per dimensi; bila sama, dimensi lebih sedikit didahulukan (1" sebelum 1" x 1/2").
        $x = ProductFamily::sortValue($a);
        $y = ProductFamily::sortValue($b);
        foreach ($x as $i => $value) {
            if (! isset($y[$i])) {
                return 1;
            }
            if ($value !== $y[$i]) {
                return $value <=> $y[$i];
            }
        }

        return count($x) <=> count($y);
    }
}
