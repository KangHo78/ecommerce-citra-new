<?php

namespace App\Services;

use App\Models\AttributeDefinition;
use App\Models\Product;
use App\Models\ProductVariantAttribute;
use App\Models\ProjectSector;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Menautkan produk ke bidang proyek (industri) dari nilai atribut varian bernama "Project" (atau Proyek/Industri/
 * Sektor). Atribut itu diisi di ERP dan ikut sinkron katalog. Nilai dicocokkan ke nama Indonesia, nama Inggris, atau
 * slug bidang proyek tanpa membedakan huruf besar; beberapa bidang dipisah koma, titik koma, atau garis tegak.
 */
class ProjectSectorLinks
{
    /** Nama atribut yang dibaca (huruf kecil). */
    public const ATTRIBUTE_NAMES = ['project', 'proyek', 'industri', 'industry', 'sektor', 'sector', 'bidang proyek'];

    /** Tautkan ulang satu produk. */
    public function forProduct(Product $product): void
    {
        $product->projectSectors()->sync($this->sectorIdsFor($product->id, $this->lookup()));
    }

    /** Tautkan ulang semua produk beratribut bidang proyek (setelah bidang proyek ditambah, diubah, atau dihapus). */
    public function relinkAll(): void
    {
        $lookup = $this->lookup();
        $productIds = $this->values()->pluck('product_id')->unique();
        foreach ($productIds as $productId) {
            Product::query()->find($productId)?->projectSectors()->sync($this->sectorIdsFor((int) $productId, $lookup));
        }
        // Produk yang atributnya sudah dihapus tidak lagi tertaut.
        Product::query()->whereHas('projectSectors')->whereNotIn('id', $productIds->all() ?: [0])
            ->each(fn (Product $product) => $product->projectSectors()->detach());
    }

    /** @param  array<string, int>  $lookup */
    private function sectorIdsFor(int $productId, array $lookup): array
    {
        return $this->values($productId)->pluck('value')
            ->flatMap(fn ($value) => preg_split('/[,;|]/', (string) $value) ?: [])
            ->map(fn ($part) => $lookup[mb_strtolower(trim($part))] ?? null)
            ->filter()->unique()->values()->all();
    }

    /** Nilai atribut bidang proyek: [product_id, value]. */
    private function values(?int $productId = null): Collection
    {
        $definitions = AttributeDefinition::query()
            ->whereIn(DB::raw('lower(name)'), self::ATTRIBUTE_NAMES)->pluck('id');
        if ($definitions->isEmpty()) {
            return collect();
        }

        return ProductVariantAttribute::query()
            ->join('product_variants', 'product_variants.id', '=', 'product_variant_attributes.product_variant_id')
            ->whereIn('product_variant_attributes.attribute_definition_id', $definitions)
            ->whereNotNull('product_variant_attributes.value_text')
            ->when($productId !== null, fn ($q) => $q->where('product_variants.product_id', $productId))
            ->get(['product_variants.product_id', 'product_variant_attributes.value_text as value']);
    }

    /** nama/nama Inggris/slug (huruf kecil) => id bidang proyek. @return array<string, int> */
    private function lookup(): array
    {
        $map = [];
        foreach (ProjectSector::query()->get(['id', 'name', 'name_en', 'slug']) as $sector) {
            foreach ([$sector->name, $sector->name_en, $sector->slug] as $key) {
                if (filled($key)) {
                    $map[mb_strtolower(trim((string) $key))] = (int) $sector->id;
                }
            }
        }

        return $map;
    }
}
