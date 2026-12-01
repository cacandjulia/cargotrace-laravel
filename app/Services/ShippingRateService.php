<?php

namespace App\Services;

/**
 * Estimasi ongkir internasional. Tarif SIMULASI berdasarkan jarak antar negara dan berat
 * (bukan tarif resmi kurir). Nilai tukar memakai kurs real-time dari CurrencyService.
 */
class ShippingRateService
{
    public function __construct(private CurrencyService $fx) {}

    /** Jarak great-circle (km) antar dua koordinat. */
    public static function haversineKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $h = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 2 * 6371 * asin(min(1, sqrt($h)));
    }

    /**
     * Estimasi biaya pengiriman (USD) untuk satu moda, tanpa jaringan.
     * $mode: 'sea' | 'air'. Tarif simulasi, rumus sama dengan kalkulator Ongkir.
     * Udara memakai berat volumetrik (1 m³ = 167 kg); laut memakai berat aktual.
     */
    public static function estimateUsd(float $km, float $kg, float $cbm, string $mode): float
    {
        $km = max(300, $km);
        if ($mode === 'air') {
            $w = max($kg, $cbm * 167, 0.1);

            return 35 + $w * (1.20 + $km * 0.00035);
        }
        $w = max($kg, 0.1);

        return 15 + $w * (0.18 + $km * 0.00006);
    }

    /** Estimasi biaya dalam Rupiah (kurs real-time, jatuh ke kurs cadangan bila offline). */
    public function estimateIdr(float $lat1, float $lng1, float $lat2, float $lng2, float $kg, float $cbm, string $mode): int
    {
        $usd = self::estimateUsd(self::haversineKm($lat1, $lng1, $lat2, $lng2), $kg, $cbm, $mode);
        $rate = $this->fx->idrPer('USD') ?: (float) config('ongkir.fallback_idr_per_usd', 16000);

        return (int) round($usd * $rate, -3);
    }

    public function distanceKm(array $a, array $b): float
    {
        $r = 6371;
        $dLat = deg2rad($b['lat'] - $a['lat']);
        $dLng = deg2rad($b['lng'] - $a['lng']);
        $h = sin($dLat / 2) ** 2 + cos(deg2rad($a['lat'])) * cos(deg2rad($b['lat'])) * sin($dLng / 2) ** 2;

        return 2 * $r * asin(min(1, sqrt($h)));
    }

    /** Berat dikenakan = max(berat aktual, berat volumetrik). */
    public function chargeable(float $kg, ?float $p, ?float $l, ?float $t): float
    {
        $vol = ($p && $l && $t) ? ($p * $l * $t) / 5000 : 0;

        return max($kg, $vol, 0.1);
    }

    public function quote(string $from, string $to, float $kg, ?float $p = null, ?float $l = null, ?float $t = null): ?array
    {
        $cs = config('ongkir.countries');
        if (!isset($cs[$from], $cs[$to])) {
            return null;
        }
        $km = $from === $to ? 300 : max(300, $this->distanceKm($cs[$from], $cs[$to]));
        $w = $this->chargeable($kg, $p, $l, $t);

        $services = [
            'laut'    => ['Kargo Laut',     15 + $w * (0.18 + $km * 0.00006), 7 + (int) ceil($km / 800)],
            'udara'   => ['Kargo Udara',    35 + $w * (1.20 + $km * 0.00035), 2 + (int) ceil($km / 6000)],
            'ekspres' => ['Ekspres Udara',  55 + $w * (2.40 + $km * 0.00060), 1 + (int) ceil($km / 9000)],
        ];

        $fx = $this->fx->rates();
        $idrPerUsd = $this->fx->idrPer('USD', $fx);
        $cur = $cs[$to]['cur'];
        $usdToLocal = $fx['rates'][$cur] ?? null;

        $out = [];
        foreach ($services as $key => [$label, $usd, $days]) {
            $out[] = [
                'service' => $key,
                'label' => $label,
                'usd' => round($usd, 2),
                'idr' => $idrPerUsd ? round($usd * $idrPerUsd) : null,
                'local' => $usdToLocal ? round($usd * $usdToLocal, 2) : null,
                'local_cur' => $cur,
                'days' => $days,
            ];
        }

        return [
            'from' => $cs[$from]['name'],
            'to' => $cs[$to]['name'],
            'km' => round($km),
            'chargeable_kg' => round($w, 2),
            'services' => $out,
            'rates_ok' => (bool) $idrPerUsd,
        ];
    }

    /** Tabel semua negara tujuan dari satu negara asal. */
    public function all(string $from, float $kg): array
    {
        $rows = [];
        foreach (config('ongkir.countries') as $code => $c) {
            if ($code === $from) {
                continue;
            }
            $q = $this->quote($from, $code, $kg);
            if (!$q) {
                continue;
            }
            $s = collect($q['services'])->keyBy('service');
            $rows[] = [
                'code' => $code, 'name' => $c['name'], 'cc' => $c['cc'], 'km' => $q['km'],
                'laut' => $s['laut']['idr'], 'laut_days' => $s['laut']['days'],
                'udara' => $s['udara']['idr'], 'udara_days' => $s['udara']['days'],
                'ekspres' => $s['ekspres']['idr'], 'ekspres_days' => $s['ekspres']['days'],
            ];
        }
        usort($rows, fn ($a, $b) => $a['km'] <=> $b['km']);

        return $rows;
    }
}
