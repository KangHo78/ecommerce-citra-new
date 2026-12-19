<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ProjectSector extends Model
{
    /**
     * Icons an admin may choose. The storefront only declares these Remix Icon
     * glyphs (see resources/css/storefront-icons.css), so keep both lists in sync.
     */
    public const ICONS = [
        'ri-oil-line' => 'Minyak / Oli',
        'ri-hammer-line' => 'Palu / Tambang',
        'ri-flashlight-line' => 'Listrik',
        'ri-drop-line' => 'Air',
        'ri-water-flash-line' => 'Air & Energi',
        'ri-gas-station-line' => 'Gas / SPBU',
        'ri-flask-line' => 'Kimia',
        'ri-microscope-line' => 'Laboratorium',
        'ri-capsule-line' => 'Farmasi',
        'ri-hospital-line' => 'Rumah Sakit',
        'ri-windy-line' => 'Udara / HVAC',
        'ri-temp-cold-line' => 'Pendingin',
        'ri-fire-line' => 'Api / Hidran',
        'ri-shield-check-line' => 'Keselamatan',
        'ri-building-2-line' => 'Gedung',
        'ri-building-4-line' => 'Pabrik / Industri',
        'ri-home-gear-line' => 'Perumahan / MEP',
        'ri-government-line' => 'Pemerintahan',
        'ri-store-2-line' => 'Komersial / Toko',
        'ri-tools-line' => 'Perkakas / Bengkel',
        'ri-settings-3-line' => 'Mesin',
        'ri-cpu-line' => 'Elektronik',
        'ri-truck-line' => 'Logistik',
        'ri-car-line' => 'Otomotif',
        'ri-train-line' => 'Perkeretaapian',
        'ri-plane-line' => 'Penerbangan',
        'ri-ship-line' => 'Perkapalan',
        'ri-anchor-line' => 'Pelabuhan / Marine',
        'ri-leaf-line' => 'Lingkungan',
        'ri-plant-line' => 'Pertanian / Perkebunan',
        'ri-recycle-line' => 'Daur Ulang / Limbah',
    ];

    protected $fillable = [
        'name',
        'name_en',
        'slug',
        'icon',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function products()
    {
        return $this->belongsToMany(Product::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function localizedName(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        if ($locale === 'en' && filled($this->name_en)) {
            return (string) $this->name_en;
        }

        return (string) $this->name;
    }
}
