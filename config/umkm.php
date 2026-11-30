<?php

return [
    // Tab yang tersedia; kuncinya sama dengan kolom hak_akses.modul dan nama rute
    'tabs' => [
        'stok'      => '1 Stok barang',
        'penjualan' => '2 Penjualan',
        'pelanggan' => '3 Pelanggan',
        'laporan'   => '4 Laporan',
        'akses'     => '5 Akses & cadangan',
    ],

    'interval_cadangan' => ['Harian' => 1, 'Mingguan' => 7, 'Bulanan' => 30],
    'maks_cadangan'     => 5,
    'mysqldump'         => env('MYSQLDUMP_PATH', 'mysqldump'),
    'mysql'             => env('MYSQL_PATH', 'mysql'),
];
