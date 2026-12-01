<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\Location;
use Illuminate\Http\Request;

class MasterController extends Controller
{
    public function carriers() { return response()->json(['data' => Carrier::orderBy('name')->get()]); }
    public function locations() { return response()->json(['data' => Location::orderBy('name')->get()]); }

    public function storeCarrier(Request $r)
    {
        $d = $r->validate([
            'name' => ['required', 'string', 'max:100', 'unique:carriers,name'],
            'code' => ['required', 'alpha_num', 'max:10', 'unique:carriers,code'],
            'contact_email' => ['nullable', 'email'],
        ]);
        $c = Carrier::create($d + ['active' => true]);
        AuditLog::record('carrier.create', $c);

        return response()->json(['data' => $c], 201);
    }

    public function storeLocation(Request $r)
    {
        $d = $r->validate([
            'name' => ['required', 'string', 'max:150', 'unique:locations,name'],
            'city' => ['required', 'string', 'max:100'],
            'country' => ['required', 'string', 'max:100'],
            'country_code' => ['required', 'alpha', 'size:2'],
            'type' => ['nullable', 'in:port,airport,warehouse'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);
        $l = Location::create($d + ['type' => $d['type'] ?? 'port']);
        AuditLog::record('location.create', $l);

        return response()->json(['data' => $l], 201);
    }
}
