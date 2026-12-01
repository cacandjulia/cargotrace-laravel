<?php

namespace App\Http\Controllers;

use App\Models\Shipment;
use App\Services\CurrencyService;
use App\Services\NewsService;
use App\Services\ShipmentService;
use App\Services\WeatherService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        return view('pages.dashboard');
    }

    public function data(Request $request, ShipmentService $svc, WeatherService $wx, CurrencyService $fx, NewsService $news)
    {
        $user = $request->user();
        $stats = $svc->stats($user);

        $recent = Shipment::visibleTo($user)->with(['customer', 'carrier', 'origin', 'destination'])
            ->latest()->limit(5)->get()->map(fn ($s) => [
                'id' => $s->id,
                'number' => $s->shipment_number,
                'customer' => $s->customer->name,
                'carrier' => $s->carrier->name,
                'mode' => $s->transport_mode,
                'cost' => \App\Support\Fmt::idr($s->freight_cost_idr ?? 0),
                'origin' => $s->origin->city.', '.$s->origin->country_code,
                'destination' => $s->destination->city.', '.$s->destination->country_code,
                'eta' => \App\Support\Fmt::dt($s->estimated_arrival, 'd M Y'),
                'status' => $s->status,
                'delayed' => $s->isDelayed(),
            ]);

        $active = Shipment::visibleTo($user)->where('status', 'IN_TRANSIT')->with(['events', 'origin', 'destination'])->latest()->limit(40)->get();
        $markers = [];
        $points = [];
        foreach ($active as $s) {
            $e = $s->currentEvent();
            $lat = $e?->latitude ?? $s->origin->latitude;
            $lng = $e?->longitude ?? $s->origin->longitude;
            $markers[] = ['id' => $s->id, 'number' => $s->shipment_number, 'lat' => $lat, 'lng' => $lng, 'delayed' => $s->isDelayed(),
                'mode' => $s->transport_mode, 'dlat' => $s->destination->latitude, 'dlng' => $s->destination->longitude];
            if (count($points) < 4) {
                $points[$s->shipment_number] = [$lat, $lng];
            }
        }
        $weather = [];
        foreach ($wx->forPoints($points) as $num => $w) {
            if ($w) {
                $weather[] = $w + ['number' => $num];
            }
        }

        return response()->json([
            'stats' => $stats,
            'status_chart' => [
                'labels' => ['Dalam Perjalanan', 'Terkirim', 'Terlambat', 'Exception Terbuka'],
                'values' => [$stats['in_transit'], $stats['delivered'], $stats['delayed'], $stats['open_exceptions']],
            ],
            'recent' => $recent,
            'markers' => $markers,
            'weather' => $weather,
            'kurs' => $fx->list(),
            'news' => $news->latest(),
            'updated_at' => now()->timezone('Asia/Jakarta')->format('H:i:s'),
        ]);
    }
}
