<?php

namespace App\Http\Resources\Api\V1;

use App\Support\StockTracking;
use App\Models\Product;
use App\Support\CatalogImageUrl;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Produk ringkas untuk listing. TIDAK memuat stok (angka), poin/redeem,
 * atau company_id mentah. Lihat PRD §4 & §Keamanan.
 *
 * @mixin Product
 */
class ProductListResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $variants = $this->productVariants;
        $prices = $variants->pluck('price')->filter(fn ($p) => $p !== null)->map(fn ($p) => (int) $p);

        return [
            'id' => (int) $this->id,
            'name' => (string) $this->name,
            'slug' => (string) $this->slug,
            'category' => [
                'main_category_id' => $this->main_category_id !== null ? (int) $this->main_category_id : null,
                'main_category' => $this->mainCategory?->name,
                'category_detail_id' => $this->category_detail_id !== null ? (int) $this->category_detail_id : null,
                'category_detail' => $this->categoryDetail?->name,
            ],
            'image' => CatalogImageUrl::make($this->firstAvailableImagePath()),
            'price_min' => $prices->isNotEmpty() ? $prices->min() : null,
            'price_max' => $prices->isNotEmpty() ? $prices->max() : null,
            'in_stock' => $variants->contains(fn ($v) => StockTracking::available($v->stock ?? 0)),
            'created_at' => optional($this->created_at)->toIso8601String(),
        ];
    }
}
