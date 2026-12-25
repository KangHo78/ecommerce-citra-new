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

    /*
     * Urutan kategori utama di toko (kartu kategori, filter, menu, aplikasi HP), dicocokkan dengan nama
     * kategori tanpa membedakan huruf besar/kecil. Kategori di luar daftar tampil sesudahnya menurut abjad.
     */
    'category_order' => [
        'PIPE',
        'FLANGE',
        'FITTING',
        'GASKET',
        'VALVE',
        'BOLT NUT',
        'PIPING SUPPORT',
        'METAL PROFILE',
        'MADE TO SPEC',
        'OPEN PROJECT',
    ],

    /*
     * Padanan kata pencarian. Kata dalam satu baris dianggap sama (huruf kecil), jadi "baut" juga menemukan "BOLT".
     */
    'search_synonyms' => [
        ['baut', 'bolt'],
        ['mur', 'nut'],
        ['ring', 'washer'],
        ['flens', 'flensa', 'flange'],
        ['katup', 'kran', 'keran', 'valve'],
        ['pipa', 'pipe'],
        ['paking', 'gasket'],
        ['klem', 'clamp'],
        ['sambungan', 'fitting'],
        ['knee', 'keni', 'siku', 'elbow'],
        ['sok', 'soket', 'socket'],
        ['kopling', 'coupling'],
        ['nipel', 'nepel', 'nipple'],
        ['reduser', 'reducer'],
        ['dop', 'tutup', 'cap'],
        ['galvanis', 'galvanized'],
        ['angkur', 'angkor', 'anchor'],
    ],

    /*
     * Label kartu produk. "Terlaris" = maksimal best_max produk dengan penjualan >= best_min_sold.
     * "Baru" = ditambahkan dalam new_days hari; tidak dipasang bila lebih dari new_max produk masuk sekaligus.
     */
    'badges' => [
        'best_min_sold' => 5,
        'best_max' => 12,
        'new_days' => 30,
        'new_max' => 60,
    ],
];
