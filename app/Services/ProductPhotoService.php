<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductVariant;

/**
 * Foto pengganti untuk barang tanpa foto: foto ukuran lain dari jenis yang sama, lalu gambar kategori utamanya.
 * Jadi satu foto yang diunggah di salah satu ukuran langsung dipakai semua ukurannya. Selalu ditandai "Foto ilustrasi".
 */
class ProductPhotoService
{
    /**
     * @param  iterable<Product>  $products  dengan relasi productVariants dan mainCategory
     * @return array<int, string> [product_id => path gambar] hanya untuk barang tanpa foto sendiri yang punya pengganti
     */
    public function illustrations(iterable $products): array
    {
        $missing = collect($products)->filter(fn (Product $product) => $product->firstAvailableImagePath() === null);
        $keys = $missing->pluck('family_key')->filter()->unique()->values();
        $familyPhotos = $keys->isEmpty() ? collect() : ProductVariant::query()
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->where('products.status', 'active')->whereIn('products.family_key', $keys)
            ->whereNotNull('product_variants.image')->where('product_variants.image', '!=', '')
            ->groupBy('products.family_key')
            ->toBase()->selectRaw('products.family_key as family_key, min(product_variants.image) as image')->pluck('image', 'family_key');

        return $missing->mapWithKeys(fn (Product $product) => [
            (int) $product->id => trim((string) ($familyPhotos[$product->family_key] ?? $product->mainCategory?->image)),
        ])->filter(fn (string $image) => $image !== '')->all();
    }
}
