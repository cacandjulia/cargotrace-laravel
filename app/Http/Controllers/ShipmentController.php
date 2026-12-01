<?php

namespace App\Http\Controllers;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use App\Services\ExceptionService;
use App\Services\ShipmentService;
use App\Services\TrackingService;
use App\Services\WeatherService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;

class ShipmentController extends Controller
{
    private function filters(Request $r): array
    {
        return $r->only(['q', 'status', 'carrier_id', 'origin_id', 'destination_id', 'transport_mode', 'delayed', 'date_from', 'date_to', 'sort', 'dir']);
    }

    public function index(Request $request)
    {
        $query = Shipment::visibleTo($request->user())->filter($this->filters($request));

        // Ringkasan transaksi mengikuti filter yang sedang aktif (pengiriman batal tidak dihitung nilainya).
        $valued = (clone $query)->reorder()->where('status', '!=', 'CANCELLED');
        $summary = [
            'count' => (clone $query)->reorder()->count(),
            'total_cost' => (int) (clone $valued)->sum('freight_cost_idr'),
            'sea' => (clone $query)->reorder()->where('transport_mode', 'sea')->count(),
            'air' => (clone $query)->reorder()->where('transport_mode', 'air')->count(),
        ];
        $valuedCount = (clone $valued)->count();
        $summary['avg_cost'] = $valuedCount ? (int) round($summary['total_cost'] / $valuedCount) : 0;

        $shipments = $query->with(['customer', 'carrier', 'origin', 'destination'])
            ->paginate(10)->withQueryString();

        return view('shipments.index', [
            'summary' => $summary,
            'shipments' => $shipments,
            'carriers' => Carrier::orderBy('name')->get(),
            'locations' => Location::orderBy('name')->get(),
            'f' => $request->all(),
        ]);
    }

    public function export(Request $request)
    {
        $rows = Shipment::visibleTo($request->user())->with(['customer', 'carrier', 'origin', 'destination'])
            ->filter($this->filters($request))->limit(5000)->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['No. Pengiriman', 'Pelanggan', 'Carrier', 'Moda', 'Asal', 'Tujuan', 'Biaya (Rp)', 'Status', 'ETA', 'Terlambat (jam)']);
            foreach ($rows as $s) {
                fputcsv($out, [$s->shipment_number, $s->customer->name, $s->carrier->name, $s->modeLabel(), $s->origin->name, $s->destination->name,
                    $s->freight_cost_idr, $s->statusLabel(), $s->estimated_arrival?->toDateTimeString(), $s->delayHours()]);
            }
            fclose($out);
        }, 'pengiriman-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv']);
    }

    public function create()
    {
        Gate::authorize('create', Shipment::class);

        return view('shipments.create', [
            'customers' => User::where('role', 'customer')->orderBy('name')->get(),
            'carriers' => Carrier::where('active', true)->orderBy('name')->get(),
            'locations' => Location::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, ShipmentService $svc)
    {
        Gate::authorize('create', Shipment::class);
        $data = $request->validate(ShipmentService::rules(), ShipmentService::messages());
        if ($err = ShipmentService::locationModeError($data['transport_mode'], Location::find($data['origin_id']), Location::find($data['destination_id']))) {
            return back()->withInput()->withErrors(['transport_mode' => $err]);
        }
        $data['expected_departure'] = Carbon::parse($data['expected_departure'], 'Asia/Jakarta')->utc();
        $data['expected_arrival'] = Carbon::parse($data['expected_arrival'], 'Asia/Jakarta')->utc();
        $s = $svc->create($data, $request->user());

        return redirect()->route('shipments.show', $s)->with('ok', 'Pengiriman '.$s->shipment_number.' berhasil dibuat.');
    }

    public function show(Shipment $shipment, WeatherService $wx)
    {
        Gate::authorize('view', $shipment);
        $shipment->load(['customer', 'carrier', 'origin', 'destination', 'items', 'events.location', 'events.creator', 'exceptions.reporter']);

        $cur = $shipment->currentEvent();
        $lat = $cur?->latitude ?? $shipment->origin->latitude;
        $lng = $cur?->longitude ?? $shipment->origin->longitude;

        return view('shipments.show', [
            's' => $shipment,
            'weather' => $wx->forPoint($lat, $lng),
            'weatherPlace' => $cur?->location?->name ?? ($cur ? 'Posisi terakhir' : $shipment->origin->name),
            'locations' => Location::orderBy('name')->get(),
            'mapData' => [
                'mode' => $shipment->transport_mode,
                'origin' => ['name' => $shipment->origin->name, 'lat' => $shipment->origin->latitude, 'lng' => $shipment->origin->longitude],
                'dest' => ['name' => $shipment->destination->name, 'lat' => $shipment->destination->latitude, 'lng' => $shipment->destination->longitude],
                'points' => $shipment->events->filter(fn ($e) => $e->latitude !== null)->map(fn ($e) => [
                    'lat' => $e->latitude, 'lng' => $e->longitude, 'label' => $e->label(),
                    'time' => \App\Support\Fmt::dt($e->occurred_at), 'ex' => $e->is_exception,
                ])->values(),
                'done' => in_array($shipment->status, ['DELIVERED', 'CANCELLED'], true),
            ],
        ]);
    }

    public function edit(Shipment $shipment)
    {
        Gate::authorize('update', $shipment);
        if (in_array($shipment->status, ['DELIVERED', 'CANCELLED'], true)) {
            return redirect()->route('shipments.show', $shipment)->withErrors(['status' => 'Pengiriman yang sudah selesai atau dibatalkan tidak bisa diubah.']);
        }

        return view('shipments.edit', ['s' => $shipment, 'carriers' => Carrier::where('active', true)->orderBy('name')->get()]);
    }

    public function update(Request $request, Shipment $shipment, ShipmentService $svc)
    {
        Gate::authorize('update', $shipment);
        if (in_array($shipment->status, ['DELIVERED', 'CANCELLED'], true)) {
            return redirect()->route('shipments.show', $shipment)->withErrors(['status' => 'Pengiriman yang sudah selesai atau dibatalkan tidak bisa diubah.']);
        }
        $rules = Arr::only(ShipmentService::rules(), ['carrier_id', 'cargo_type', 'weight_kg', 'volume_cbm', 'freight_cost_idr', 'expected_departure', 'expected_arrival']);
        $data = $request->validate($rules, ShipmentService::messages());
        $data['expected_departure'] = Carbon::parse($data['expected_departure'], 'Asia/Jakarta')->utc();
        $data['expected_arrival'] = Carbon::parse($data['expected_arrival'], 'Asia/Jakarta')->utc();
        $svc->update($shipment, $data);

        return redirect()->route('shipments.show', $shipment)->with('ok', 'Data pengiriman diperbarui.');
    }

    public function addTracking(Request $request, Shipment $shipment, TrackingService $tracking)
    {
        Gate::authorize('update', $shipment);
        $data = $request->validate(TrackingService::rules());
        $data['occurred_at'] = Carbon::parse($data['occurred_at'], 'Asia/Jakarta')->utc();
        if (!empty($data['estimated_arrival'])) {
            $data['estimated_arrival'] = Carbon::parse($data['estimated_arrival'], 'Asia/Jakarta')->utc();
        }
        $tracking->add($shipment, $data, $request->user());

        return back()->with('ok', 'Event tracking berhasil ditambahkan.');
    }

    public function addException(Request $request, Shipment $shipment, ExceptionService $svc)
    {
        Gate::authorize('update', $shipment);
        $data = $request->validate(ExceptionService::rules());
        $svc->create($shipment, $data, $request->user());

        return back()->with('ok', 'Exception berhasil dicatat.');
    }
}
