<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;

/**
 * Pencarian produk per kata: setiap kata wajib cocok di salah satu kolom (AND antar kata, OR antar kolom),
 * sehingga "blind flange 2" tetap menemukan "BLIND FLANGE STL A105 #150 RF 2"".
 * Penulisan inci (2", 2in, 2 inch, 2'') disamakan menjadi 2".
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
     * @param  callable(Builder, string): void  $matchTerm  menerima pola LIKE satu kata dan menambahkan kolom-kolom yang dicari.
     */
    public static function apply(Builder $query, string $search, callable $matchTerm): void
    {
        foreach (self::terms($search) as $term) {
            $like = '%'.$term.'%';
            $query->where(function (Builder $group) use ($matchTerm, $like): void {
                $matchTerm($group, $like);
            });
        }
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
            $plainConditions[] = $name.' like ?';
            $plainBindings[] = '%'.$term.'%';

            if (preg_match('/^\d[\d\/.\-]*"?$/', $term) === 1) {
                // Angka dianggap ukuran utuh: 2 atau 2" → 2" (bukan 2-1/2", #1500, atau A105).
                $size = rtrim($term, '"').'"';
                $sizeConditions[] = '('.$name.' like ? or '.$name.' like ?)';
                array_push($sizeBindings, '% '.$size.'%', $size.'%');
            } else {
                $sizeConditions[] = $name.' like ?';
                $sizeBindings[] = '%'.$term.'%';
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
