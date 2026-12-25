<?php

namespace App\Support;

/**
 * Memisahkan ukuran dari nama barang: 'ELBOW 90 AW PVC 3"' = jenis 'ELBOW 90 AW PVC' + ukuran '3"'.
 * Di ERP setiap ukuran adalah barang sendiri; toko menampilkannya sebagai satu jenis dengan pilihan ukuran.
 * Hanya ukuran yang jelas yang dipisah (inci, mm/m, M12, DN50, pecahan); #150, SCH40, PN16, CL3000 tetap bagian nama.
 */
final class ProductFamily
{
    private const NUMBER = '\d+[-. ]\d+\/\d+|\d+\/\d+|\d+(?:[.,]\d+)?';

    private const FRACTION = '\d+[-.]\d+\/\d+|\d+\/\d+';

    /** @return array{name: string, size: string} size kosong bila nama tidak memuat ukuran */
    public static function parse(string $name): array
    {
        $name = trim((string) preg_replace('/\s+/u', ' ', str_replace(['”', '“', '″', "''"], '"', $name)));
        $number = self::NUMBER;
        $unit = '(?:"|MM(?![A-WYZ0-9])|M(?![A-WYZ0-9]))';
        // Rangkaian dimensi: 3"X2", 1/2" X 0.065" X 6M, 3"X1000MM, 3/8X150; tebal dinding di belakang ukuran (6" 7.11) ikut.
        $tail = "(?:\\s*X\\s*(?:ID\\s*|THK\\s*)?(?:{$number}){$unit}?)*(?:\\s\\d+[.,]\\d+(?=\\s|$))?";
        $pattern = '/(?<![\w\/.,#-])@?(?:'
            ."(?:{$number}){$unit}{$tail}"
            .'|M\d+(?:\s*X\s*\d+(?:[.,]\d+)?)*(?:MM)?\b'
            .'|DN\s?\d+\b'
            .'|(?:'.self::FRACTION.")(?![\\w\\/\"#]){$tail}"
            .'|(?:'.self::FRACTION.")(?=\\s*X\\s*\\d){$tail}"
            .')(?![\w\/#])/iu';

        if (preg_match_all($pattern, $name, $matches) < 1) {
            return ['name' => $name, 'size' => ''];
        }

        $size = implode(' ', array_map(fn (string $m) => preg_replace('/\s*X\s*/i', ' x ', trim($m, ' @')), $matches[0]));
        $family = (string) preg_replace($pattern, ' ', $name);
        // Sisa kata yang hanya menerangkan ukuran.
        $family = (string) preg_replace('/\b(?:SIZE|DIA)\b(?=\s*(?:$|BRAND|KLINGER|NPT|BSPT))/i', ' ', $family);
        $family = trim((string) preg_replace('/\s+/u', ' ', str_replace(['()', '( )'], '', $family)), ' ,-');

        return mb_strlen($family) < 4 ? ['name' => $name, 'size' => ''] : ['name' => $family, 'size' => trim($size)];
    }

    /** Kunci jenis: barang perusahaan dan kategori yang sama dengan nama jenis yang sama; null bila tanpa ukuran. */
    public static function key(?int $companyId, ?int $mainCategoryId, string $name): ?string
    {
        $parsed = self::parse($name);

        return $parsed['size'] === '' ? null : sha1($companyId.'|'.$mainCategoryId.'|'.mb_strtoupper($parsed['name']));
    }

    /**
     * Nilai untuk mengurutkan ukuran (mm per dimensi), mis. 1-1/2" sebelum 2", M8 sebelum M12.
     *
     * @return list<float>
     */
    public static function sortValue(string $size): array
    {
        preg_match_all('/('.self::NUMBER.')\s*("|MM|M)?/iu', $size, $dimensions, PREG_SET_ORDER);

        return array_map(function (array $d): float {
            $text = str_replace(',', '.', $d[1]);
            $value = preg_match('/^(?:(\d+)[-. ])?(\d+)\/(\d+)$/', $text, $f) === 1 && (int) $f[3] > 0
                ? (float) $f[1] + (int) $f[2] / (int) $f[3]
                : (float) $text;

            return match (strtoupper($d[2] ?? '')) {
                '"' => $value * 25.4,
                'M' => $value * 1000,
                'MM' => $value,
                default => str_contains($text, '/') ? $value * 25.4 : $value,
            };
        }, $dimensions);
    }
}
