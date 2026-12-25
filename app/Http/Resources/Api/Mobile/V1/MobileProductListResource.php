<?php

namespace App\Http\Resources\Api\Mobile\V1;

use App\Support\StockTracking;
use App\Models\Product;
use App\Support\CatalogImageUrl;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Product */
class MobileProductListResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $variants = $this->productVariants;
        $prices = $variants->pluck('price')->filter(fn ($price) => $price !== null)->map(fn ($price) => (int) $price);
        $firstVariant = $variants->sortBy('price')->first();
        $family = $this->resource->relationLoaded('familySummary') ? $this->resource->getRelation('familySummary') : null;
        $illustration = $this->resource->relationLoaded('illustrationImage') ? $this->resource->getRelation('illustrationImage') : null;
        $grouped = $family !== null && ! $family['single_match'];

        return [
            'id' => (int) $this->id,
            'name' => $grouped ? $family['name'] : (string) $this->name,
            'slug' => (string) $this->slug,
            'image' => CatalogImageUrl::make($illustration ?? $this->firstAvailableImagePath()),
            'is_illustration' => $illustration !== null,
            'price_min' => $grouped ? $family['price_min'] : ($prices->isNotEmpty() ? $prices->min() : null),
            'price_max' => $grouped ? $family['price_max'] : ($prices->isNotEmpty() ? $prices->max() : null),
            'in_stock' => $variants->contains(fn ($variant) => StockTracking::available($variant->stock ?? 0)),
            'sku' => $firstVariant?->sku,
            // Kosong bila barang tidak punya atribut ("Varian: Standar" tidak berarti apa-apa bagi pembeli).
            'variant_summary' => $firstVariant?->attributeValues->isNotEmpty() ? $firstVariant->attributeSummary() : '',
            'size_count' => $family['count'] ?? 1,
            'size_summary' => match (true) {
                $family === null => '',
                $grouped => __('storefront.size_range', ['count' => $family['count'], 'sizes' => $family['sizes']]),
                default => __('storefront.other_sizes', ['count' => $family['count'] - 1]),
            },
            'variants_count' => $variants->count(),
            'seller' => [
                'name' => (string) ($this->company?->name ?? ''),
                'slug' => (string) ($this->company?->slug ?? ''),
            ],
            'category' => [
                'name' => (string) ($this->categoryDetail?->name ?? $this->mainCategory?->name ?? ''),
                'slug' => (string) ($this->categoryDetail?->slug ?? $this->mainCategory?->slug ?? ''),
                'parent_name' => (string) ($this->mainCategory?->name ?? ''),
                'parent_slug' => (string) ($this->mainCategory?->slug ?? ''),
            ],
        ];
    }
}
