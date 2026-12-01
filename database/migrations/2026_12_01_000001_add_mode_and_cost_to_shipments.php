<?php

use App\Services\ShippingRateService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $t) {
            $t->string('transport_mode', 10)->default('sea')->after('cargo_type'); // sea | air
            $t->unsignedBigInteger('freight_cost_idr')->nullable()->after('volume_cbm');
        });

        // Bandara (untuk pengiriman udara). Aman dijalankan ulang.
        $now = now();
        foreach ([
            ['Bandara Soekarno-Hatta (CGK)', 'Jakarta', 'Indonesia', 'ID', -6.1256, 106.6559],
            ['Bandara Juanda (SUB)', 'Surabaya', 'Indonesia', 'ID', -7.3798, 112.7869],
            ['Bandara Changi (SIN)', 'Singapura', 'Singapura', 'SG', 1.3644, 103.9915],
            ['Bandara Pudong (PVG)', 'Shanghai', 'Tiongkok', 'CN', 31.1443, 121.8083],
            ['Bandara Schiphol (AMS)', 'Amsterdam', 'Belanda', 'NL', 52.3105, 4.7683],
            ['Bandara JFK (JFK)', 'New York', 'Amerika Serikat', 'US', 40.6413, -73.7781],
            ['Bandara Sydney (SYD)', 'Sydney', 'Australia', 'AU', -33.9399, 151.1753],
            ['Bandara Dubai (DXB)', 'Dubai', 'Uni Emirat Arab', 'AE', 25.2532, 55.3657],
            ['Bandara Narita (NRT)', 'Tokyo', 'Jepang', 'JP', 35.7720, 140.3929],
            ['Bandara Mumbai (BOM)', 'Mumbai', 'India', 'IN', 19.0896, 72.8656],
            ['Bandara Incheon (ICN)', 'Seoul', 'Korea Selatan', 'KR', 37.4602, 126.4407],
            ['Bandara Los Angeles (LAX)', 'Los Angeles', 'Amerika Serikat', 'US', 33.9416, -118.4085],
        ] as [$n, $city, $country, $cc, $lat, $lng]) {
            DB::table('locations')->insertOrIgnore([
                'name' => $n, 'city' => $city, 'country' => $country, 'country_code' => $cc, 'type' => 'airport',
                'latitude' => $lat, 'longitude' => $lng, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        // Isi biaya untuk pengiriman lama (semua dianggap laut), kurs cadangan agar tidak butuh internet.
        $rate = (float) config('ongkir.fallback_idr_per_usd', 16000);
        $rows = DB::table('shipments')
            ->join('locations as o', 'o.id', '=', 'shipments.origin_id')
            ->join('locations as d', 'd.id', '=', 'shipments.destination_id')
            ->select('shipments.id', 'shipments.weight_kg', 'shipments.volume_cbm', 'o.latitude as olat', 'o.longitude as olng', 'd.latitude as dlat', 'd.longitude as dlng')
            ->get();
        foreach ($rows as $r) {
            $km = ShippingRateService::haversineKm((float) $r->olat, (float) $r->olng, (float) $r->dlat, (float) $r->dlng);
            $usd = ShippingRateService::estimateUsd($km, (float) $r->weight_kg, (float) $r->volume_cbm, 'sea');
            DB::table('shipments')->where('id', $r->id)->update(['freight_cost_idr' => (int) round($usd * $rate, -3)]);
        }
    }

    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $t) {
            $t->dropColumn(['transport_mode', 'freight_cost_idr']);
        });
    }
};
