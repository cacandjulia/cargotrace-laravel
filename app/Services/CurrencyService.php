<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/** Kurs real-time dari open.er-api.com (gratis, tanpa API key). Basis USD. */
class CurrencyService
{
    public function rates(): ?array
    {
        $fresh = Cache::get('fx:fresh');
        if ($fresh) {
            return $fresh;
        }
        try {
            $res = Http::timeout(6)->get('https://open.er-api.com/v6/latest/USD');
            $j = $res->json();
            if ($res->successful() && ($j['result'] ?? '') === 'success' && !empty($j['rates']['IDR'])) {
                $data = ['rates' => $j['rates'], 'updated' => $j['time_last_update_utc'] ?? null, 'stale' => false];
                Cache::put('fx:fresh', $data, now()->addMinutes(30));
                Cache::forever('fx:stale', $data);

                return $data;
            }
        } catch (\Throwable $e) {
            // jatuh ke data lama
        }
        $stale = Cache::get('fx:stale');

        return $stale ? $stale + ['stale' => true] : null;
    }

    /** Nilai 1 unit mata uang $code dalam Rupiah. */
    public function idrPer(string $code, ?array $fx = null): ?float
    {
        $fx ??= $this->rates();
        $r = $fx['rates'] ?? null;
        if (!$r || empty($r[$code]) || empty($r['IDR'])) {
            return null;
        }

        return $r['IDR'] / $r[$code];
    }

    public function list(): array
    {
        $fx = $this->rates();
        if (!$fx) {
            return ['ok' => false, 'items' => []];
        }
        $items = [];
        foreach (config('ongkir.kurs') as $code => [$name, $cc]) {
            $v = $this->idrPer($code, $fx);
            if ($v !== null) {
                $items[] = ['code' => $code, 'name' => $name, 'cc' => $cc, 'idr' => round($v, 4)];
            }
        }

        return ['ok' => true, 'stale' => $fx['stale'] ?? false, 'updated' => $fx['updated'] ?? null, 'items' => $items];
    }
}
