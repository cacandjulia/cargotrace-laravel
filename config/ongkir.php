<?php

// Negara untuk kalkulator ongkir. lat/lng = kota pelabuhan / pusat logistik utama.
return [
    // Dipakai bila layanan kurs tidak bisa dijangkau.
    'fallback_idr_per_usd' => (float) env('FALLBACK_IDR_PER_USD', 16000),

    'countries' => [
        'ID' => ['name' => 'Indonesia',       'cc' => 'id', 'cur' => 'IDR', 'lat' => -6.2088,  'lng' => 106.8456],
        'MY' => ['name' => 'Malaysia',        'cc' => 'my', 'cur' => 'MYR', 'lat' => 3.1390,   'lng' => 101.6869],
        'SG' => ['name' => 'Singapura',       'cc' => 'sg', 'cur' => 'SGD', 'lat' => 1.3521,   'lng' => 103.8198],
        'TH' => ['name' => 'Thailand',        'cc' => 'th', 'cur' => 'THB', 'lat' => 13.7563,  'lng' => 100.5018],
        'VN' => ['name' => 'Vietnam',         'cc' => 'vn', 'cur' => 'VND', 'lat' => 21.0278,  'lng' => 105.8342],
        'PH' => ['name' => 'Filipina',        'cc' => 'ph', 'cur' => 'PHP', 'lat' => 14.5995,  'lng' => 120.9842],
        'CN' => ['name' => 'Tiongkok',        'cc' => 'cn', 'cur' => 'CNY', 'lat' => 31.2304,  'lng' => 121.4737],
        'JP' => ['name' => 'Jepang',          'cc' => 'jp', 'cur' => 'JPY', 'lat' => 35.6762,  'lng' => 139.6503],
        'KR' => ['name' => 'Korea Selatan',   'cc' => 'kr', 'cur' => 'KRW', 'lat' => 37.5665,  'lng' => 126.9780],
        'IN' => ['name' => 'India',           'cc' => 'in', 'cur' => 'INR', 'lat' => 19.0760,  'lng' => 72.8777],
        'AU' => ['name' => 'Australia',       'cc' => 'au', 'cur' => 'AUD', 'lat' => -33.8688, 'lng' => 151.2093],
        'NZ' => ['name' => 'Selandia Baru',   'cc' => 'nz', 'cur' => 'NZD', 'lat' => -36.8485, 'lng' => 174.7633],
        'SA' => ['name' => 'Arab Saudi',      'cc' => 'sa', 'cur' => 'SAR', 'lat' => 24.7136,  'lng' => 46.6753],
        'AE' => ['name' => 'Uni Emirat Arab', 'cc' => 'ae', 'cur' => 'AED', 'lat' => 25.2048,  'lng' => 55.2708],
        'TR' => ['name' => 'Turki',           'cc' => 'tr', 'cur' => 'TRY', 'lat' => 41.0082,  'lng' => 28.9784],
        'EG' => ['name' => 'Mesir',           'cc' => 'eg', 'cur' => 'EGP', 'lat' => 30.0444,  'lng' => 31.2357],
        'ZA' => ['name' => 'Afrika Selatan',  'cc' => 'za', 'cur' => 'ZAR', 'lat' => -33.9249, 'lng' => 18.4241],
        'GB' => ['name' => 'Inggris',         'cc' => 'gb', 'cur' => 'GBP', 'lat' => 51.5074,  'lng' => -0.1278],
        'DE' => ['name' => 'Jerman',          'cc' => 'de', 'cur' => 'EUR', 'lat' => 53.5511,  'lng' => 9.9937],
        'NL' => ['name' => 'Belanda',         'cc' => 'nl', 'cur' => 'EUR', 'lat' => 51.9244,  'lng' => 4.4777],
        'FR' => ['name' => 'Prancis',         'cc' => 'fr', 'cur' => 'EUR', 'lat' => 48.8566,  'lng' => 2.3522],
        'IT' => ['name' => 'Italia',          'cc' => 'it', 'cur' => 'EUR', 'lat' => 41.9028,  'lng' => 12.4964],
        'ES' => ['name' => 'Spanyol',         'cc' => 'es', 'cur' => 'EUR', 'lat' => 40.4168,  'lng' => -3.7038],
        'US' => ['name' => 'Amerika Serikat', 'cc' => 'us', 'cur' => 'USD', 'lat' => 34.0522,  'lng' => -118.2437],
        'CA' => ['name' => 'Kanada',          'cc' => 'ca', 'cur' => 'CAD', 'lat' => 43.6532,  'lng' => -79.3832],
        'MX' => ['name' => 'Meksiko',         'cc' => 'mx', 'cur' => 'MXN', 'lat' => 19.4326,  'lng' => -99.1332],
        'BR' => ['name' => 'Brasil',          'cc' => 'br', 'cur' => 'BRL', 'lat' => -23.5505, 'lng' => -46.6333],
        'AR' => ['name' => 'Argentina',       'cc' => 'ar', 'cur' => 'ARS', 'lat' => -34.6037, 'lng' => -58.3816],
    ],

    // Mata uang di widget kurs: kode => [nama, kode bendera flagcdn]
    'kurs' => [
        'USD' => ['Dolar AS', 'us'], 'EUR' => ['Euro', 'eu'], 'SGD' => ['Dolar Singapura', 'sg'],
        'MYR' => ['Ringgit Malaysia', 'my'], 'JPY' => ['Yen Jepang', 'jp'], 'CNY' => ['Yuan Tiongkok', 'cn'],
        'AUD' => ['Dolar Australia', 'au'], 'GBP' => ['Pound Inggris', 'gb'], 'SAR' => ['Riyal Saudi', 'sa'],
        'KRW' => ['Won Korea', 'kr'],
    ],
];
