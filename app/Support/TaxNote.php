<?php

namespace App\Support;

use App\Models\Company;
use App\Models\CompanySetting;
use App\Services\CheckoutTaxCalculator;

/** Keterangan pajak di dekat harga, supaya total di checkout tidak mengejutkan. Harga katalog selalu sebelum pajak. */
final class TaxNote
{
    /** @return array{name: string, rate: float, label: string}|null null bila perusahaan tidak memungut pajak */
    public static function forCompany(?int $companyId): ?array
    {
        $tax = app(CheckoutTaxCalculator::class)->calculate(0, 0, 0, null, $companyId);
        if ($tax['tax_name'] === null || $tax['tax_rate'] <= 0) {
            return null;
        }
        $name = $tax['tax_name'].' '.rtrim(rtrim(number_format($tax['tax_rate'], 2, ',', ''), '0'), ',').'%';

        return ['name' => $name, 'rate' => $tax['tax_rate'], 'label' => __('storefront.price_excludes_tax', ['tax' => $name])];
    }

    /** Untuk daftar yang memuat produk beberapa perusahaan; kosong bila tidak ada perusahaan aktif yang memungut pajak. */
    public static function forCatalog(): string
    {
        $names = Company::query()->where('is_active', true)->pluck('id')
            ->map(fn ($id) => CompanySetting::taxSettings((int) $id))
            ->filter(fn (array $tax) => $tax['enabled'] && $tax['rate'] > 0)
            ->map(fn (array $tax) => trim($tax['name']) !== '' ? trim($tax['name']) : 'PPN')
            ->unique();

        return $names->isEmpty() ? '' : __('storefront.prices_exclude_tax', ['tax' => $names->implode('/')]);
    }
}
