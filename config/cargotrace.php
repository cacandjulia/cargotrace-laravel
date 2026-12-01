<?php

return [
    // Aturan keterlambatan (jam). Ubah lewat .env sesuai skenario kelompok dari dosen.
    'delay' => [
        'low_max'    => (int) env('DELAY_LOW_MAX', 6),     // 0 - 6 jam   : LOW
        'medium_max' => (int) env('DELAY_MEDIUM_MAX', 24), // >6 - 24 jam : MEDIUM, >24 jam : HIGH
    ],

    // Akun demo untuk penguji/dosen. Semua data sintetis, bukan akun sungguhan.
    // Matikan di produksi sungguhan dengan SHOW_DEMO_ACCOUNTS=false di .env.
    'demo' => [
        'enabled' => (bool) env('SHOW_DEMO_ACCOUNTS', true),
        'accounts' => [
            ['role' => 'Administrator',      'name' => 'Caca Nurul Dwi Julia', 'email' => 'caca@gmail.com',       'password' => 'cacabaikhati'],
            ['role' => 'Operator Logistik',  'name' => 'Operator Logistik', 'email' => 'operator@cargotrace.test', 'password' => 'password123'],
            ['role' => 'Customer',           'name' => 'Global Industries', 'email' => 'global@contoh.test',       'password' => 'password123'],
        ],
    ],

    'statuses' => [
        'CREATED'    => 'Dibuat',
        'BOOKED'     => 'Dipesan',
        'PICKED_UP'  => 'Diambil',
        'IN_TRANSIT' => 'Dalam Perjalanan',
        'DELIVERED'  => 'Terkirim',
        'CANCELLED'  => 'Dibatalkan',
    ],

    // Alur status yang valid (divalidasi di backend)
    'transitions' => [
        'CREATED'    => ['BOOKED', 'CANCELLED'],
        'BOOKED'     => ['PICKED_UP', 'CANCELLED'],
        'PICKED_UP'  => ['IN_TRANSIT'],
        'IN_TRANSIT' => ['DELIVERED'],
        'DELIVERED'  => [],
        'CANCELLED'  => [],
    ],

    'exception_types' => [
        'CUSTOMS_HOLD'        => 'Tertahan Bea Cukai',
        'WEATHER_DELAY'       => 'Cuaca Buruk',
        'PORT_CONGESTION'     => 'Pelabuhan Padat',
        'DAMAGED'             => 'Barang Rusak',
        'MISROUTED'           => 'Salah Rute',
        'DOCUMENTATION_ISSUE' => 'Masalah Dokumen',
    ],

    'severities' => ['LOW' => 'Rendah', 'MEDIUM' => 'Sedang', 'HIGH' => 'Tinggi'],

    'exception_statuses' => ['OPEN' => 'Terbuka', 'INVESTIGATING' => 'Diselidiki', 'RESOLVED' => 'Selesai'],
    'exception_transitions' => [
        'OPEN'          => ['INVESTIGATING', 'RESOLVED'],
        'INVESTIGATING' => ['RESOLVED'],
        'RESOLVED'      => [],
    ],

    'roles' => ['admin' => 'Administrator', 'operator' => 'Operator Logistik', 'customer' => 'Pelanggan'],
];
