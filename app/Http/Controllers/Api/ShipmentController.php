<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Services\ExceptionService;
use App\Services\ShipmentService;
use App\Services\TrackingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ShipmentController extends Controller
{
    private function load(Shipment $s): Shipment
    {
        return $s->load(['customer', 'carrier', 'origin', 'destination']);
    }

    public function index(Request $r)
    {
        $p = Shipment::visibleTo($r->user())->with(['customer', 'carrier', 'origin', 'destination'])
            ->filter($r->only(['q', 'status', 'carrier_id', 'origin_id', 'destination_id', 'delayed', 'date_from', 'date_to', 'sort', 'dir']))
            ->paginate(min((int) $r->input('per_page', 10), 50));

        return response()->json([
            'data' => $p->getCollection()->map->toApi()->values(),
            'meta' => ['current_page' => $p->currentPage(), 'last_page' => $p->lastPage(), 'per_page' => $p->perPage(), 'total' => $p->total()],
        ]);
    }

    public function store(Request $r, ShipmentService $svc)
    {
        Gate::authorize('create', Shipment::class);
        $d = $r->validate(ShipmentService::rules());
        $s = $svc->create($d, $r->user());

        return response()->json(['data' => $this->load($s)->toApi()], 201);
    }

    public function show(Shipment $shipment)
    {
        Gate::authorize('view', $shipment);

        return response()->json(['data' => $this->load($shipment)->toApi()]);
    }

    public function update(Request $r, Shipment $shipment, ShipmentService $svc)
    {
        Gate::authorize('update', $shipment);
        if ($r->has('expected_arrival') && !$r->has('expected_departure')) {
            $r->merge(['expected_departure' => $shipment->expected_departure->toIso8601String()]);
        }
        if ($r->has('expected_departure') && !$r->has('expected_arrival')) {
            $r->merge(['expected_arrival' => $shipment->expected_arrival->toIso8601String()]);
        }
        $d = $r->validate(ShipmentService::rules(true));

        return response()->json(['data' => $this->load($svc->update($shipment, $d))->toApi()]);
    }

    public function destroy(Shipment $shipment)
    {
        Gate::authorize('delete', $shipment);
        $shipment->delete();

        return response()->json(null, 204);
    }

    public function tracking(Shipment $shipment)
    {
        Gate::authorize('view', $shipment);
        $events = $shipment->events()->with('location')->get()->map(fn ($e) => [
            'id' => $e->id, 'event_type' => $e->event_type, 'occurred_at' => $e->occurred_at->toIso8601String(),
            'location' => $e->location?->name, 'latitude' => $e->latitude, 'longitude' => $e->longitude,
            'description' => $e->description, 'is_exception' => $e->is_exception,
        ]);

        return response()->json(['data' => $events]);
    }

    public function addTracking(Request $r, Shipment $shipment, TrackingService $svc)
    {
        Gate::authorize('update', $shipment);
        $e = $svc->add($shipment, $r->validate(TrackingService::rules()), $r->user());

        return response()->json(['data' => $e, 'shipment' => $shipment->fresh()->toApi()], 201);
    }

    public function exceptions(Shipment $shipment)
    {
        Gate::authorize('view', $shipment);

        return response()->json(['data' => $shipment->exceptions()->get()]);
    }

    public function addException(Request $r, Shipment $shipment, ExceptionService $svc)
    {
        Gate::authorize('update', $shipment);
        $ex = $svc->create($shipment, $r->validate(ExceptionService::rules()), $r->user());

        return response()->json(['data' => $ex], 201);
    }
}
