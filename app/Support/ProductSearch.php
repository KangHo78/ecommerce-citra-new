<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Pencarian produk per kata: setiap kata wajib cocok di salah satu kolom (AND antar kata, OR antar kolom),
 * sehingga "blind flange 2" tetap menemukan "BLIND FLANGE STL A105 #150 RF 2"".
 * Penulisan inci (2", 2in, 2 inch, 2'') disamakan menjadi 2".
 * Istilah sehari-hari dan istilah katalog (baut = bolt, flens = flange) dianggap sama, lihat config storefront.search_synonyms.
 */
final class ProductSearch
{
    private const MAX_TERMS = 8;

    /** @return list<string> */
    public static function terms(string $query): array
    {
        $query = mb_strtolower(trim($query));
        $query = str_replace(['”', '“', '″', "''"], '"', $query);
        $query = preg_replace('/(\d(?:[\d\/.\-]*\d)?)\s*(?:inches|inch|in)(?=\s|$)/u', '$1"', $query) ?? $query;
        $query = preg_replace('/(\d)\s+"/u', '$1"', $query) ?? $query;

        $terms = preg_split('/\s+/u', $query, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_slice(array_values(array_unique($terms)), 0, self::MAX_TERMS);
    }

    /**
     * Kata itu sendiri beserta padanannya.
     *
     * @return list<string>
     */
    public static function alternatives(string $term): array
    {
        $words = [$term];
        foreach ((array) config('storefront.search_synonyms', []) as $group) {
            if (in_array($term, $group, true)) {
                array_push($words, ...$group);
            }
        }

        return array_values(array_unique($words));
    }

    /**
     * @param  list<string>  $extra  kolom tambahan: 'company' (nama penjual), 'attribute_name' (nama atribut)
     */
    public static function apply(Builder $query, string $search, array $extra = []): void
    {
        if (self::terms($search) !== []) {
            $query->whereIntegerInRaw('products.id', self::ids($search, $extra));
        }
    }

    /**
     * Id produk yang memuat semua kata. Tiap tabel dipindai sekali per kata lalu hasilnya digabung di sini; satu query
     * dengan banyak subquery (cara lama) butuh beberapa detik untuk ribuan barang di MySQL.
     *
     * @param  list<string>  $extra
     * @return list<int>
     */
    public static function ids(string $search, array $extra = []): array
    {
        $result = null;
        foreach (self::terms($search) as $term) {
            $likes = self::likes($term);
            $matched = self::idsForTerm($likes, $extra);
            $result = $result === null ? $matched : array_intersect_key($result, $matched);
            if ($result === []) {
                break;
            }
        }

        return array_keys($result ?? []);
    }

    /** @return list<string> pola LIKE untuk satu kata */
    private static function likes(string $term): array
    {
        if (preg_match('/^\d[\d\/.\-]*"$/', $term) === 1) {
            // Ukuran inci dicocokkan utuh: 2" bukan bagian dari 1/2" atau 2-1/2".
            return [$term.'%', '% '.$term.'%', '%x'.$term.'%', '%d'.$term.'%', '%('.$term.'%'];
        }

        return array_map(fn (string $word) => '%'.$word.'%', self::alternatives($term));
    }

    /**
     * @param  list<string>  $likes
     * @return array<int, int> id produk sebagai kunci
     */
    private static function idsForTerm(array $likes, array $extra): array
    {
        $any = fn (array $columns) => function ($where) use ($columns, $likes): void {
            foreach ($columns as $column) {
                foreach ($likes as $like) {
                    $where->orWhereRaw('LOWER('.$column.') like ?', [$like]);
                }
            }
        };
        $idsOf = fn (string $table, array $columns) => DB::table($table)->where($any($columns))->pluck('id');

        $mainCategories = $idsOf('main_categories', ['name']);
        $categoryDetails = $idsOf('category_details', ['name']);
        $companies = in_array('company', $extra, true) ? $idsOf('companies', ['name']) : collect();
        $variants = $idsOf('variants', ['name', 'value']);
        $definitions = in_array('attribute_name', $extra, true) ? $idsOf('attribute_definitions', ['name']) : collect();

        $products = DB::table('products')->where(fn ($where) => $where->where($any(['name', 'description']))
            ->when($mainCategories->isNotEmpty(), fn ($q) => $q->orWhereIn('main_category_id', $mainCategories))
            ->when($categoryDetails->isNotEmpty(), fn ($q) => $q->orWhereIn('category_detail_id', $categoryDetails))
            ->when($companies->isNotEmpty(), fn ($q) => $q->orWhereIn('company_id', $companies)))
            ->pluck('id');
        $bySku = DB::table('product_variants')->where(fn ($where) => $where->where($any(['sku']))
            ->when($variants->isNotEmpty(), fn ($q) => $q->orWhereIn('variant_id', $variants)))
            ->pluck('product_id');
        $byAttribute = DB::table('product_variant_attributes')
            ->join('product_variants', 'product_variants.id', '=', 'product_variant_attributes.product_variant_id')
            ->where(fn ($where) => $where->where($any(['product_variant_attributes.value_text', 'CAST(product_variant_attributes.value_number AS CHAR)']))
                ->when($definitions->isNotEmpty(), fn ($q) => $q->orWhereIn('product_variant_attributes.attribute_definition_id', $definitions)))
            ->pluck('product_variants.product_id');

        return $products->concat($bySku)->concat($byAttribute)->mapWithKeys(fn ($id) => [(int) $id => 1])->all();
    }

    /** Urutkan: semua kata ada di nama (angka dibaca sebagai ukuran inci), lalu semua kata ada di nama, lalu sisanya; frasa utuh didahulukan di tiap kelompok. */
    public static function orderByRelevance(Builder $query, string $search, string $nameColumn = 'products.name'): void
    {
        $terms = self::terms($search);
        if ($terms === []) {
            return;
        }

        $name = 'LOWER('.$nameColumn.')';
        $phrase = '%'.implode(' ', $terms).'%';
        $sizeConditions = [];
        $sizeBindings = [];
        $plainConditions = [];
        $plainBindings = [];

        foreach ($terms as $term) {
            $words = array_map(fn (string $word) => '%'.$word.'%', self::alternatives($term));
            $nameHasTerm = '('.implode(' or ', array_fill(0, count($words), $name.' like ?')).')';
            $plainConditions[] = $nameHasTerm;
            array_push($plainBindings, ...$words);

            if (preg_match('/^\d[\d\/.\-]*"?$/', $term) === 1) {
                // Angka dianggap ukuran utuh: 2 atau 2" → 2" (bukan 2-1/2", #1500, atau A105).
                $size = rtrim($term, '"').'"';
                $sizeConditions[] = '('.$name.' like ? or '.$name.' like ?)';
                array_push($sizeBindings, '% '.$size.'%', $size.'%');
            } else {
                $sizeConditions[] = $nameHasTerm;
                array_push($sizeBindings, ...$words);
            }
        }

        $query
            ->orderByRaw(
                'case when '.implode(' and ', $sizeConditions).' then 0 when '.implode(' and ', $plainConditions).' then 1 else 2 end',
                [...$sizeBindings, ...$plainBindings]
            )
            ->orderByRaw('case when '.$name.' like ? then 0 else 1 end', [$phrase]);
    }
}
