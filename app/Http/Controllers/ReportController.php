<?php

namespace App\Http\Controllers;

use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\ShipmentService;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $request, ShipmentService $svc)
    {
        $user = $request->user();
        $ships = Shipment::visibleTo($user)->get();
        $delivered = $ships->where('status', 'DELIVERED');
        $late = $ships->filter->wasLate();

        $onTime = $delivered->count() ? round($delivered->reject->wasLate()->count() / $delivered->count() * 100, 1) : 0;
        $avgDelay = $late->count() ? round($late->avg(fn ($s) => $s->delayHours()), 1) : 0;

        $resolved = ShipmentException::where('status', 'RESOLVED')->whereNotNull('resolved_at')
            ->whereHas('shipment', fn ($q) => $q->visibleTo($user))->get();
        $avgResolve = $resolved->count() ? round($resolved->avg(fn ($e) => $e->detected_at->diffInMinutes($e->resolved_at) / 60), 1) : 0;

        $byType = ShipmentException::whereHas('shipment', fn ($q) => $q->visibleTo($user))->get()->groupBy('type')
            ->map(fn ($g, $t) => ['label' => config('cargotrace.exception_types')[$t] ?? $t, 'n' => $g->count()])->values();

        $stats = $svc->stats($user);

        return view('pages.reports', [
            'kpi' => ['on_time' => $onTime, 'avg_delay' => $avgDelay, 'avg_resolve' => $avgResolve, 'delay_rate' => $stats['delay_rate']],
            'carriers' => $stats['carriers'],
            'byType' => $byType,
            'total' => $stats['total'],
        ]);
    }
}
