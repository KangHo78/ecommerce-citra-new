<?php

namespace App\Support;

/**
 * Data teknis yang sudah tertulis di nama barang ('BLIND FLANGE ANSI #150 A182-F304 BLRF 2"'), untuk barang ERP yang
 * atributnya belum diisi. Hanya kode yang dikenal pasti; tidak ada nilai yang ditebak.
 */
final class ProductNameSpecs
{
    private const CONNECTIONS = [
        'NPT' => 'Drat NPT', 'BSPT' => 'Drat BSPT', 'BSP' => 'Drat BSP', 'BW' => 'Las tumpul (BW)', 'SW' => 'Las soket (SW)',
    ];

    /** @return list<array{key: string, value: string}> */
    public static function parse(string $name): array
    {
        $parsed = ProductFamily::parse($name);
        $text = ' '.mb_strtoupper($parsed['name']).' ';
        $find = function (string $pattern) use ($text): string {
            preg_match_all($pattern, $text, $matches);

            return implode(', ', array_unique(array_map('trim', $matches[1] ?? [])));
        };

        $connections = array_filter(self::CONNECTIONS, fn (string $code) => preg_match('/(?<![\w-])'.$code.'(?![\w-])/', $text) === 1, ARRAY_FILTER_USE_KEY);

        return collect([
            'size' => $parsed['size'],
            'material' => $find('/(?<![\w-])((?:SS|SUS)\s?3\d{2}L?(?:\/L)?|A182-F3\d{2}L?|SS400|STKM\s?\d+|(?:SA|S\/A|A)\s?105|A194-2H|A234|C?PVC(?:\/EPDM)?|HDPE|PP-R|BRASS|EPDM|NBR|GRAPHITE)(?![\w-])/'),
            'standard' => $find('/(?<![\w-])(ASTM(?:\s+A\d+)?|ANSI|JIS|DIN|ASME(?:\s+BPE)?|API\s?5L)(?![\w-])/'),
            'pressure' => $find('/(?<![\w-])(#\s?\d{3,4}|\d{3,4}#|CL\.?\s?\d{3,5}|PN\s?\d{1,3}|(?<=JIS )\d{1,2}K|\d{1,2}K(?= ))(?![\w])/'),
            'schedule' => $find('/(?<![\w-])(SCH\s?(?:\d{1,3}S?|STD|XXS|XS))(?![\w-])/'),
            'connection' => implode(', ', $connections),
            'finish' => $find('/(?<![\w-])(GALV(?:ANIZED|ANIS)?|HDG)(?![\w-])/'),
        ])->filter(fn (string $value) => $value !== '')->map(fn (string $value, string $key) => ['key' => $key, 'value' => $value])->values()->all();
    }
}
