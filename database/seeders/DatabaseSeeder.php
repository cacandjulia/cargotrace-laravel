<?php

namespace Database\Seeders;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use App\Services\ShippingRateService;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        mt_srand(2026);

        // ---- Akun ----
        User::create(['name' => 'Caca Nurul Dwi Julia', 'email' => 'caca@gmail.com', 'password' => env('ADMIN_PASSWORD', 'cacabaikhati'), 'role' => 'admin']);
        $operator = User::create(['name' => 'Operator Logistik', 'email' => 'operator@cargotrace.test', 'password' => 'password123', 'role' => 'operator']);
        $customers = [];
        foreach ([['Global Industries', 'global'], ['Tech Solutions', 'tech'], ['Retail Hub', 'retail'], ['Alpha Manufacturing', 'alpha'], ['Omega Retail', 'omega']] as [$n, $k]) {
            $customers[] = User::create(['name' => $n, 'email' => "$k@contoh.test", 'password' => 'password123', 'role' => 'customer']);
        }

        // ---- Carrier (fiktif) ----
        $carriers = [];
        foreach ([['Samudera Link', 'SLK'], ['Nusa Cargo Express', 'NCE'], ['Pasifik Logistik', 'PSL'], ['Borneo Freight', 'BFR']] as [$n, $c]) {
            $carriers[] = Carrier::create(['name' => $n, 'code' => $c, 'contact_email' => strtolower($c).'@contoh.test', 'active' => true]);
        }

        // ---- Lokasi (pelabuhan) ----
        $locs = [];
        foreach ([
            ['Tanjung Priok', 'Jakarta', 'Indonesia', 'ID', -6.1060, 106.8800],
            ['Tanjung Perak', 'Surabaya', 'Indonesia', 'ID', -7.2000, 112.7300],
            ['Pelabuhan Singapura', 'Singapura', 'Singapura', 'SG', 1.2650, 103.8400],
            ['Pelabuhan Shanghai', 'Shanghai', 'Tiongkok', 'CN', 31.2300, 121.5000],
            ['Pelabuhan Rotterdam', 'Rotterdam', 'Belanda', 'NL', 51.9500, 4.1400],
            ['Pelabuhan New York', 'New York', 'Amerika Serikat', 'US', 40.6700, -74.0400],
            ['Pelabuhan Sydney', 'Sydney', 'Australia', 'AU', -33.8500, 151.2300],
            ['Jebel Ali', 'Dubai', 'Uni Emirat Arab', 'AE', 25.0100, 55.0600],
            ['Pelabuhan Yokohama', 'Yokohama', 'Jepang', 'JP', 35.4500, 139.6500],
            ['Pelabuhan Mumbai', 'Mumbai', 'India', 'IN', 18.9500, 72.8400],
            ['Pelabuhan Los Angeles', 'Los Angeles', 'Amerika Serikat', 'US', 33.7300, -118.2600],
            ['Pelabuhan Busan', 'Busan', 'Korea Selatan', 'KR', 35.1000, 129.0400],
            ['Pelabuhan Durban', 'Durban', 'Afrika Selatan', 'ZA', -29.8700, 31.0300],
            ['Pelabuhan Santos', 'Santos', 'Brasil', 'BR', -23.9600, -46.3000],
        ] as [$n, $city, $country, $cc, $lat, $lng]) {
            $locs[$n] = Location::create(['name' => $n, 'city' => $city, 'country' => $country, 'country_code' => $cc, 'type' => 'port', 'latitude' => $lat, 'longitude' => $lng]);
        }

        // ---- Rute dengan titik jalur laut (lat, lng) ----
        $routes = [
            ['Tanjung Priok', 'Pelabuhan Rotterdam', 28, [[-4,106.8],[-0.5,104.8],[1.26,103.85],[2.5,101.0],[5.5,96.5],[6.2,90],[5.2,80],[12,60],[12.6,45],[20,38],[29.9,32.6],[31.3,32.4],[33.5,28],[34.5,20],[38,10],[37.5,0],[36,-5.6],[46,-6],[50,0.5]]],
            ['Tanjung Perak', 'Pelabuhan Shanghai', 12, [[-5.5,112.5],[0,107.5],[5,109.5],[12,112],[19,116],[24.5,119.8],[28,123]]],
            ['Pelabuhan Shanghai', 'Pelabuhan Singapura', 9, [[28,123],[24.5,119.8],[19,116],[12,111],[6,108]]],
            ['Tanjung Priok', 'Pelabuhan Sydney', 14, [[-5.8,110],[-7.5,115],[-8.7,115.7],[-10.5,120],[-9.5,128],[-9.5,137],[-10.6,142.1],[-14,146.5],[-20,150.5],[-27,154.2]]],
            ['Tanjung Priok', 'Jebel Ali', 16, [[-6.2,105.5],[-1,95],[2,88],[4,80],[8,73],[14,66],[20,61],[24.5,58.5],[26.4,56.6]]],
            ['Pelabuhan Rotterdam', 'Pelabuhan New York', 11, [[51.6,2.2],[50.2,-1.5],[49.4,-7],[48,-20],[45,-40],[42,-55],[40,-68],[40.3,-72.5]]],
            ['Tanjung Priok', 'Pelabuhan Yokohama', 13, [[-4,106.8],[0,106.5],[5,108.5],[12,112],[19,118],[24,124],[30,132],[33.5,137.5]]],
            ['Pelabuhan Singapura', 'Pelabuhan Mumbai', 9, [[2.5,101.0],[5.5,96.5],[6.2,90],[5.2,80],[8,74],[13,72.6]]],
        ];

        $cargo = ['Elektronik', 'Tekstil', 'Suku Cadang Otomotif', 'Makanan Beku', 'Furnitur', 'Mesin Industri', 'Kopi & Rempah', 'Peralatan Medis'];
        $kinds = array_merge(
            array_fill(0, 12, 'delivered'), array_fill(0, 8, 'transit_ok'), array_fill(0, 6, 'transit_late'),
            array_fill(0, 2, 'picked'), array_fill(0, 3, 'booked'), array_fill(0, 2, 'created'),
        );
        $lateHours = [4, 9, 15, 22, 30, 41, 55];
        $exTypes = array_keys(config('cargotrace.exception_types'));
        $now = now();
        $lateIdx = 0;

        foreach ($kinds as $i => $kind) {
            [$from, $to, $days, $wp] = $routes[$i % count($routes)];
            $o = $locs[$from];
            $d = $locs[$to];
            $n = count($wp);
            $travelH = $days * 24;
            $reached = 0;
            $status = 'CREATED';
            $delivered = null;
            $est = null;

            if ($kind === 'delivered') {
                $dep = $now->copy()->subHours($travelH + mt_rand(200, 700));
                $exp = $dep->copy()->addHours($travelH);
                $delivered = $exp->copy()->addHours(mt_rand(-24, 20));
                $est = $delivered;
                $status = 'DELIVERED';
                $reached = $n;
            } elseif ($kind === 'transit_ok' || $kind === 'transit_late') {
                $p = mt_rand(20, 85) / 100;
                $dep = $now->copy()->subHours((int) ($travelH * $p));
                $exp = $dep->copy()->addHours($travelH);
                $est = $exp->copy();
                if ($kind === 'transit_late') {
                    $est = $exp->copy()->addHours($lateHours[$lateIdx++ % count($lateHours)]);
                }
                $status = 'IN_TRANSIT';
                $reached = (int) floor($p * ($n + 1));
                $reached = max(0, min($n, $reached));
            } elseif ($kind === 'picked') {
                $dep = $now->copy()->addHours(8);
                $exp = $dep->copy()->addHours($travelH);
                $est = $exp->copy();
                $status = 'PICKED_UP';
            } elseif ($kind === 'booked') {
                $dep = $now->copy()->addDays(mt_rand(2, 6));
                $exp = $dep->copy()->addHours($travelH);
                $est = $exp->copy();
                $status = 'BOOKED';
            } else {
                $dep = $now->copy()->addDays(mt_rand(5, 10));
                $exp = $dep->copy()->addHours($travelH);
                $est = $exp->copy();
            }

            $s = Shipment::create([
                'shipment_number' => 'SHP-2026-'.str_pad((string) ($i + 1), 6, '0', STR_PAD_LEFT),
                'customer_id' => $customers[$i % 5]->id,
                'carrier_id' => $carriers[$i % 4]->id,
                'origin_id' => $o->id,
                'destination_id' => $d->id,
                'cargo_type' => $cargo[$i % count($cargo)],
                'transport_mode' => 'sea',
                'weight_kg' => $w = mt_rand(500, 24000),
                'volume_cbm' => $v = mt_rand(10, 70),
                'freight_cost_idr' => (int) round(ShippingRateService::estimateUsd(ShippingRateService::haversineKm((float) $o->latitude, (float) $o->longitude, (float) $d->latitude, (float) $d->longitude), $w, $v, 'sea') * (float) config('ongkir.fallback_idr_per_usd', 16000), -3),
                'expected_departure' => $dep,
                'expected_arrival' => $exp,
                'estimated_arrival' => $est,
                'status' => $status,
                'delivered_at' => $delivered,
                'created_by' => $operator->id,
            ]);
            $s->items()->create(['description' => $s->cargo_type.' (palet)', 'quantity' => mt_rand(4, 40), 'weight_kg' => $s->weight_kg]);

            $ev = function (string $type, $at, $lat, $lng, string $desc, $loc = null) use ($s, $operator) {
                return $s->events()->create([
                    'event_type' => $type, 'occurred_at' => $at, 'location_id' => $loc?->id,
                    'latitude' => $lat, 'longitude' => $lng, 'description' => $desc, 'created_by' => $operator->id,
                ]);
            };

            // Event awal
            $t0 = in_array($kind, ['delivered', 'transit_ok', 'transit_late'], true) ? $dep->copy() : $now->copy();
            $c = $kind === 'created' ? $now->copy()->subHours(2) : $t0->copy()->subDays(3);
            if ($kind === 'picked') { $c = $now->copy()->subDays(3); }
            if ($kind === 'booked') { $c = $now->copy()->subDays(2); }
            $ev('CREATED', $c, $o->latitude, $o->longitude, 'Pengiriman dibuat.', $o);
            $lastAt = $c;
            if ($status !== 'CREATED') {
                $b = in_array($kind, ['delivered', 'transit_ok', 'transit_late'], true) ? $dep->copy()->subDays(2) : ($kind === 'booked' ? $now->copy()->subHours(5) : $now->copy()->subDays(2));
                $ev('BOOKED', $b, $o->latitude, $o->longitude, 'Slot kapal dipesan di '.$o->city.'.', $o);
                $lastAt = $b;
            }
            if (in_array($status, ['PICKED_UP', 'IN_TRANSIT', 'DELIVERED'], true)) {
                $pk = in_array($kind, ['delivered', 'transit_ok', 'transit_late'], true) ? $dep->copy()->subDays(1) : $now->copy()->subHours(4);
                $ev('PICKED_UP', $pk, $o->latitude, $o->longitude, 'Kargo diambil dan dimuat di pelabuhan.', $o);
                $lastAt = $pk;
            }
            if (in_array($status, ['IN_TRANSIT', 'DELIVERED'], true)) {
                $ev('IN_TRANSIT', $dep, $o->latitude, $o->longitude, 'Kapal berangkat dari '.$o->city.'.', $o);
                $lastAt = $dep->copy();
                for ($k = 0; $k < $reached; $k++) {
                    $f = ($k + 1) / ($n + 1);
                    $at = $dep->copy()->addMinutes((int) ($f * $travelH * 60));
                    $ev('LOCATION_UPDATE', $at, $wp[$k][0], $wp[$k][1], 'Kapal melewati titik pantau ke-'.($k + 1).'.');
                    $lastAt = $at;
                }
            }
            if ($status === 'DELIVERED') {
                $ev('DELIVERED', $delivered, $d->latitude, $d->longitude, 'Kargo tiba dan diserahkan di '.$d->city.'.', $d);
            }

            // Exception demo
            $makeEx = function (string $type, string $sev, string $st, string $txt) use ($s, $operator, $ev, $lastAt, $now) {
                $at = $lastAt->copy()->addMinutes(30);
                if ($at->gt($now)) { $at = $now->copy()->subMinute(); }
                if ($at->lt($lastAt)) { $at = $lastAt->copy(); }
                $last = $s->events()->whereNotNull('latitude')->latest('occurred_at')->first();
                $e = $ev('EXCEPTION', $at, $last?->latitude, $last?->longitude, $txt);
                $e->update(['is_exception' => true]);
                ShipmentException::create([
                    'shipment_id' => $s->id, 'type' => $type, 'severity' => $sev, 'status' => $st, 'description' => $txt,
                    'detected_at' => $at, 'resolved_at' => $st === 'RESOLVED' ? $at->copy()->addHours(mt_rand(5, 40)) : null,
                    'reported_by' => $operator->id,
                ]);
            };

            if ($kind === 'transit_late') {
                $sev = Shipment::severityFor((float) $exp->diffInHours($est)) ?? 'LOW';
                $makeEx($exTypes[$i % count($exTypes)], $sev, $lateIdx % 3 === 0 ? 'INVESTIGATING' : 'OPEN', 'Jadwal tiba mundur dari rencana semula.');
            } elseif ($kind === 'transit_ok' && $i % 4 === 0) {
                $makeEx('DOCUMENTATION_ISSUE', 'LOW', 'OPEN', 'Dokumen invoice menunggu verifikasi.');
            } elseif ($kind === 'delivered' && $i % 3 === 0) {
                $makeEx('PORT_CONGESTION', 'MEDIUM', 'RESOLVED', 'Antrean bongkar di pelabuhan tujuan.');
            }
        }

        $this->call(DemoAccountsSeeder::class);
        $this->call(AirDemoSeeder::class);
        $this->call(NotificationSeeder::class);
    }
}
