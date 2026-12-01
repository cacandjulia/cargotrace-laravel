<?php

namespace App\Http\Controllers;

use App\Models\ShipmentException;
use App\Services\ExceptionService;
use Illuminate\Http\Request;

class ExceptionController extends Controller
{
    public function index(Request $request)
    {
        $q = ShipmentException::with('shipment')
            ->whereHas('shipment', fn ($s) => $s->visibleTo($request->user()))
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->when($request->severity, fn ($q, $v) => $q->where('severity', $v))
            ->orderByRaw("CASE status WHEN 'OPEN' THEN 0 WHEN 'INVESTIGATING' THEN 1 ELSE 2 END")
            ->latest('detected_at');

        return view('pages.exceptions', ['items' => $q->paginate(12)->withQueryString(), 'f' => $request->all()]);
    }

    public function update(Request $request, ShipmentException $exception, ExceptionService $svc)
    {
        $data = $request->validate(['status' => ['required', 'in:INVESTIGATING,RESOLVED']]);
        $svc->changeStatus($exception, $data['status']);

        return back()->with('ok', 'Status exception diperbarui.');
    }
}
