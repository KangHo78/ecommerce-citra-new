<?php

namespace App\Support;

/**
 * Saklar pelacakan stok toko (config storefront.stock_tracking / env STOREFRONT_STOCK_TRACKING).
 *
 * Saat dimatikan, toko memperlakukan setiap varian aktif sebagai tersedia: stok tidak dicek atau dipotong,
 * dan angka stok yang dikirim ke tampilan diganti UNLIMITED supaya tombol beli dan batas jumlah tetap jalan,
 * sementara teks stoknya disembunyikan di tampilan.
 */
final class StockTracking
{
    /** Batas jumlah per varian di tampilan saat stok tidak dilacak. */
    public const UNLIMITED = 999;

    public static function enabled(): bool
    {
        return (bool) config('storefront.stock_tracking', true);
    }

    /** Angka stok untuk tampilan/batas jumlah. */
    public static function forDisplay($stock): int
    {
        return self::enabled() ? max(0, (int) $stock) : self::UNLIMITED;
    }

    /** Apakah varian dengan stok ini bisa dibeli. */
    public static function available($stock): bool
    {
        return ! self::enabled() || (int) $stock > 0;
    }
}
