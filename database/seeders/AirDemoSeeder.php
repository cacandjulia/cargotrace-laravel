<?php

namespace Database\Seeders;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use App\Services\ShippingRateService;
use Illuminate\Database\Seeder;

/**
 * Contoh pengiriman UDARA (pesawat). Aman dijalankan pada database yang sudah ada:
 *   php artisan db:seed --class=AirDemoSeeder
 * Pengiriman yang sama tidak dibuat dua kali (dicek lewat nomor pengiriman).
 */
class AirDemoSeeder extends Seeder
{
    public function run(): void
    {
        $operator = User::where('role', 'operator')->first() ?? User::first();
        $customers = User::where('role', 'customer')->get();
        $carriers = Carrier::all();
        if (!$operator || $customers->isEmpty() || $carriers->isEmpty()) {
            return;
        }

        // [asal, tujuan, jam terbang, progres 0..1 (null = belum berangkat), kargo, kg, m3]
        $flights = [
            ['Bandara Soekarno-Hatta (CGK)', 'Bandara Schiphol (AMS)', 16, 0.45, 'Elektronik', 1800, 9],
            ['Bandara Changi (SIN)', 'Bandara JFK (JFK)', 19, 0.30, 'Peralatan Medis', 950, 6],
            ['Bandara Pudong (PVG)', 'Bandara Dubai (DXB)', 9, 0.70, 'Suku Cadang Otomotif', 2400, 12],
            ['Bandara Soekarno-Hatta (CGK)', 'Bandara Narita (NRT)', 8, 0.55, 'Kopi & Rempah', 1200, 7],
            ['Bandara Sydney (SYD)', 'Bandara Los Angeles (LAX)', 14, null, 'Makanan Beku', 700, 5],
        ];
        $fx = (float) config('ongkir.fallback_idr_per_usd', 16000);
        $now = now();

        foreach ($flights as $i => [$from, $to, $hours, $progress, $cargo, $kg, $cbm]) {
            $number = 'SHP-AIR-'.str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT);
            $o = Location::where('name', $from)->first();
            $d = Location::where('name', $to)->first();
            if (!$o || !$d || Shipment::where('shipment_number', $number)->exists()) {
                continue;
            }
            $dep = $progress === null ? $now->copy()->addDays(2) : $now->copy()->subMinutes((int) ($hours * 60 * $progress));
            $arr = $dep->copy()->addHours($hours);
            $usd = ShippingRateService::estimateUsd(ShippingRateService::haversineKm((float) $o->latitude, (float) $o->longitude, (float) $d->latitude, (float) $d->longitude), $kg, $cbm, 'air');

            $s = Shipment::create([
                'shipment_number' => $number, 'customer_id' => $customers[$i % $customers->count()]->id,
                'carrier_id' => $carriers[$i % $carriers->count()]->id, 'origin_id' => $o->id, 'destination_id' => $d->id,
                'cargo_type' => $cargo, 'transport_mode' => 'air', 'weight_kg' => $kg, 'volume_cbm' => $cbm,
                'freight_cost_idr' => (int) round($usd * $fx, -3),
                'expected_departure' => $dep, 'expected_arrival' => $arr, 'estimated_arrival' => $arr,
                'status' => $progress === null ? 'BOOKED' : 'IN_TRANSIT', 'created_by' => $operator->id,
            ]);
            $s->items()->create(['description' => $cargo.' (kardus)', 'quantity' => 20, 'weight_kg' => $kg]);

            $ev = fn (string $type, $at, $lat, $lng, string $desc, $loc = null) => $s->events()->create([
                'event_type' => $type, 'occurred_at' => $at, 'location_id' => $loc?->id,
                'latitude' => $lat, 'longitude' => $lng, 'description' => $desc, 'created_by' => $operator->id,
            ]);
            $ev('CREATED', $dep->copy()->subDays(2), $o->latitude, $o->longitude, 'Pengiriman dibuat.', $o);
            $ev('BOOKED', $dep->copy()->subDays(1), $o->latitude, $o->longitude, 'Ruang kargo pesawat dipesan di '.$o->city.'.', $o);
            if ($progress !== null) {
                $ev('PICKED_UP', $dep->copy()->subHours(4), $o->latitude, $o->longitude, 'Kargo diterima di terminal kargo bandara.', $o);
                $ev('IN_TRANSIT', $dep, $o->latitude, $o->longitude, 'Pesawat lepas landas dari '.$o->city.'.', $o);
                // titik pantau sepanjang lintasan lurus (cukup untuk demo; peta menggambar busur untuk sisa rute)
                $steps = max(1, (int) floor($progress * 6));
                for ($k = 1; $k <= $steps; $k++) {
                    $f = $progress * $k / $steps;
                    $ev('LOCATION_UPDATE', $dep->copy()->addMinutes((int) ($hours * 60 * $f)),
                        $o->latitude + ($d->latitude - $o->latitude) * $f, $o->longitude + ($d->longitude - $o->longitude) * $f,
                        'Pesawat melintas titik pantau ke-'.$k.'.');
                }
            }
        }
    }
}
