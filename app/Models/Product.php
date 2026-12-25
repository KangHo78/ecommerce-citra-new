<?php

namespace App\Models;

use App\Models\Concerns\DefaultsToPrimaryCompany;
use App\Support\ProductFamily;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use DefaultsToPrimaryCompany;

    protected $fillable = ['company_id', 'erp_product_id', 'erp_synced_at', 'name', 'slug', 'family_key', 'category_id', 'main_category_id', 'category_detail_id', 'description', 'specification_image', 'is_redeem_product', 'redeem_points', 'status'];

    protected $casts = [
        'is_redeem_product' => 'boolean',
    ];

    protected static function booted(): void
    {
        // Kunci jenis selalu mengikuti nama, perusahaan, dan kategori (termasuk saat sinkron ERP).
        static::saving(function (self $product): void {
            if (! $product->exists || $product->isDirty(['name', 'company_id', 'main_category_id'])) {
                $product->family_key = ProductFamily::key($product->company_id, $product->main_category_id, (string) $product->name);
            }
        });
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Katalog gabungan storefront hanya menampilkan produk aktif milik perusahaan yang juga aktif
     * -- begitu perusahaan dinonaktifkan, produknya otomatis hilang dari storefront tanpa perlu
     * mengubah status produk satu-satu (lihat docs/prd-multi-company-foundation.md §Scope Functional 1).
     */
    public function scopeStorefrontVisible($query)
    {
        return $query->where('status', 'active')
            ->whereHas('company', fn ($q) => $q->where('is_active', true));
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function mainCategory()
    {
        return $this->belongsTo(MainCategory::class);
    }

    public function categoryDetail()
    {
        return $this->belongsTo(CategoryDetail::class);
    }

    public function productVariants()
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function flashSaleItems()
    {
        return $this->hasManyThrough(FlashSaleItem::class, ProductVariant::class);
    }

    public function wishlists()
    {
        return $this->hasMany(Wishlist::class);
    }

    public function transactionDetails()
    {
        return $this->hasMany(TransactionDetail::class);
    }

    public function firstAvailableImagePath(): ?string
    {
        if ($this->relationLoaded('productVariants')) {
            $image = $this->productVariants
                ->pluck('image')
                ->map(fn ($value) => trim((string) $value))
                ->first(fn ($value) => $value !== '');

            return $image ?: null;
        }

        $image = $this->productVariants()
            ->whereNotNull('image')
            ->where('image', '!=', '')
            ->value('image');

        return filled($image) ? (string) $image : null;
    }

    public function effectiveSpecificationTemplate(): ?SpecificationTemplate
    {
        $detailTemplate = $this->categoryDetail?->specificationTemplate;
        if ($detailTemplate?->is_active) {
            return $detailTemplate;
        }

        $mainTemplate = $this->mainCategory?->defaultSpecificationTemplate;

        return $mainTemplate?->is_active ? $mainTemplate : null;
    }
}
