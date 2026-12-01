<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ShipmentException;
use App\Services\ExceptionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ExceptionController extends Controller
{
    public function update(Request $r, ShipmentException $exception, ExceptionService $svc)
    {
        Gate::authorize('update', $exception->shipment);
        $d = $r->validate(['status' => ['required', 'in:INVESTIGATING,RESOLVED']]);

        return response()->json(['data' => $svc->changeStatus($exception, $d['status'])]);
    }
}
