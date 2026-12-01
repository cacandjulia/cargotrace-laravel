<?php

namespace App\Http\Controllers;

use App\Models\Shipment;
use App\Services\WeatherService;
use Illuminate\Http\Request;

class TrackingController extends Controller
{
    public function index()
    {
        return view('pages.tracking');
    }

    public function data(Request $request, WeatherService $wx)
    {
        $ships = Shipment::visibleTo($request->user())
            ->with(['carrier', 'origin', 'destination', 'events'])
            ->where('status', '!=', 'CANCELLED')
            ->when(!$request->boolean('semua'), fn ($q) => $q->active())
            ->latest()->limit(60)->get();

        $points = [];
        foreach ($ships as $s) {
            $e = $s->currentEvent();
            $points[$s->id] = [$e?->latitude ?? $s->origin->latitude, $e?->longitude ?? $s->origin->longitude];
        }
        $weather = $wx->forPoints($points);

        $out = $ships->map(function ($s) use ($points, $weather) {
            $e = $s->currentEvent();

            return [
                'id' => $s->id,
                'number' => $s->shipment_number,
                'status' => $s->status,
                'status_label' => $s->statusLabel(),
                'carrier' => $s->carrier->name,
                'mode' => $s->transport_mode,
                'mode_label' => $s->modeLabel(),
                'cost' => \App\Support\Fmt::idr($s->freight_cost_idr ?? 0),
                'delayed' => $s->isDelayed(),
                'delay_hours' => $s->delayHours(),
                'eta' => \App\Support\Fmt::dt($s->estimated_arrival),
                'origin' => ['name' => $s->origin->name, 'lat' => $s->origin->latitude, 'lng' => $s->origin->longitude],
                'dest' => ['name' => $s->destination->name, 'lat' => $s->destination->latitude, 'lng' => $s->destination->longitude],
                'current' => ['lat' => $points[$s->id][0], 'lng' => $points[$s->id][1],
                    'desc' => $e?->description ?? $e?->label(), 'time' => $e ? \App\Support\Fmt::dt($e->occurred_at) : null],
                'path' => $s->events->filter(fn ($x) => $x->latitude !== null)->map(fn ($x) => [$x->latitude, $x->longitude])->values(),
                'weather' => $weather[$s->id] ?? null,
            ];
        });

        return response()->json(['shipments' => $out, 'updated_at' => now()->timezone('Asia/Jakarta')->format('H:i:s')]);
    }
}
