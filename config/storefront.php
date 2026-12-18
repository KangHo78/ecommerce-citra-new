<?php

return [
    /*
     * Pelacakan stok toko.
     *
     * true  : stok tampil di toko, dicek saat masuk keranjang/checkout, dipotong saat pesanan diproses,
     *         dan produk tanpa stok disembunyikan dari beranda.
     * false : semua produk tampil dan bisa dipesan tanpa melihat stok; teks stok disembunyikan dan stok
     *         tidak dipotong (pesanan dikirim ke ERP sebagai backorder bila stok ERP kurang).
     */
    'stock_tracking' => (bool) env('STOREFRONT_STOCK_TRACKING', true),
];
