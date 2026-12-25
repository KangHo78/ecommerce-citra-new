<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MainCategory extends Model
{
    protected $fillable = ['name', 'slug', 'image', 'diagram_image', 'default_specification_template_id'];

    public function categoryDetails(): HasMany
    {
        return $this->hasMany(CategoryDetail::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /** Kategori yang punya produk tampil di toko (kategori kosong/lama tidak ditampilkan; ERP jadi patokan). */
    public function scopeWithStorefrontProducts($query)
    {
        return $query->whereHas('products', fn ($q) => $q->storefrontVisible());
    }

    /** Urutan tampil di toko: config storefront.category_order dulu, sisanya menurut abjad. */
    public function scopeStorefrontOrder($query)
    {
        return self::applyStorefrontOrder($query);
    }

    /** Sama dengan scope di atas, juga untuk query builder yang sudah join ke main_categories. */
    public static function applyStorefrontOrder($query)
    {
        $names = array_values((array) config('storefront.category_order', []));
        if ($names !== []) {
            $cases = implode(' ', array_map(fn (int $i) => "WHEN ? THEN {$i}", array_keys($names)));
            $query->orderByRaw(
                "CASE UPPER(main_categories.name) {$cases} ELSE ".count($names).' END',
                array_map(fn ($name) => mb_strtoupper((string) $name), $names)
            );
        }

        return $query->orderBy('main_categories.name');
    }

    public function diagramAreas(): HasMany
    {
        return $this->hasMany(MainCategoryDiagramArea::class)->orderBy('id');
    }

    public function defaultSpecificationTemplate()
    {
        return $this->belongsTo(SpecificationTemplate::class, 'default_specification_template_id');
    }
}
