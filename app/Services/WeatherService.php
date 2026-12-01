<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/** Cuaca real-time dari Open-Meteo (gratis, tanpa API key). */
class WeatherService
{
    private const CODES = [
        0 => ['Cerah', '☀️'], 1 => ['Cerah berawan', '🌤️'], 2 => ['Berawan sebagian', '⛅'], 3 => ['Mendung', '☁️'],
        45 => ['Berkabut', '🌫️'], 48 => ['Kabut beku', '🌫️'],
        51 => ['Gerimis ringan', '🌦️'], 53 => ['Gerimis', '🌦️'], 55 => ['Gerimis lebat', '🌦️'],
        56 => ['Gerimis beku', '🌦️'], 57 => ['Gerimis beku', '🌦️'],
        61 => ['Hujan ringan', '🌧️'], 63 => ['Hujan sedang', '🌧️'], 65 => ['Hujan lebat', '🌧️'],
        66 => ['Hujan beku', '🌧️'], 67 => ['Hujan beku', '🌧️'],
        71 => ['Salju ringan', '❄️'], 73 => ['Salju', '❄️'], 75 => ['Salju lebat', '❄️'], 77 => ['Butiran salju', '❄️'],
        80 => ['Hujan sesaat', '🌧️'], 81 => ['Hujan sesaat lebat', '🌧️'], 82 => ['Hujan sangat lebat', '⛈️'],
        85 => ['Salju sesaat', '❄️'], 86 => ['Salju sesaat lebat', '❄️'],
        95 => ['Badai petir', '⛈️'], 96 => ['Badai petir & es', '⛈️'], 99 => ['Badai petir & es', '⛈️'],
    ];

    /**
     * @param array<string|int,array{0:float,1:float}> $points key => [lat,lng]
     * @return array<string|int,array|null> key => data cuaca (null jika gagal)
     */
    public function forPoints(array $points): array
    {
        $points = array_slice($points, 0, 50, true);
        if (!$points) {
            return [];
        }
        $keys = array_keys($points);
        $lats = $lngs = [];
        foreach ($points as $p) {
            $lats[] = round($p[0], 1);
            $lngs[] = round($p[1], 1);
        }
        $cacheKey = 'wx:'.md5(implode(',', $lats).'|'.implode(',', $lngs));

        $rows = Cache::get($cacheKey);
        if ($rows === null) {
            try {
                $res = Http::timeout(6)->retry(1, 200, throw: false)->get('https://api.open-meteo.com/v1/forecast', [
                    'latitude' => implode(',', $lats),
                    'longitude' => implode(',', $lngs),
                    'current' => 'temperature_2m,relative_humidity_2m,weather_code,wind_speed_10m',
                    'timezone' => 'auto',
                ]);
                if ($res->successful()) {
                    $json = $res->json();
                    $rows = isset($json['current']) ? [$json] : $json;
                    if (is_array($rows) && $rows) {
                        Cache::put($cacheKey, $rows, now()->addMinutes(10));
                    } else {
                        $rows = null;
                    }
                }
            } catch (\Throwable $e) {
                $rows = null;
            }
        }

        $out = [];
        foreach ($keys as $i => $k) {
            $out[$k] = isset($rows[$i]['current']) ? $this->shape($rows[$i]['current']) : null;
        }

        return $out;
    }

    public function forPoint(float $lat, float $lng): ?array
    {
        return $this->forPoints(['p' => [$lat, $lng]])['p'] ?? null;
    }

    private function shape(array $c): array
    {
        [$label, $icon] = self::CODES[$c['weather_code'] ?? -1] ?? ['Tidak diketahui', '🌡️'];

        return [
            'temp' => isset($c['temperature_2m']) ? round($c['temperature_2m']) : null,
            'humidity' => $c['relative_humidity_2m'] ?? null,
            'wind' => isset($c['wind_speed_10m']) ? round($c['wind_speed_10m']) : null,
            'label' => $label,
            'icon' => $icon,
        ];
    }
}
