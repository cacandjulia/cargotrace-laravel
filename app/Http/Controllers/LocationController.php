<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Location;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    public function index()
    {
        return view('pages.locations', ['locations' => Location::orderBy('country')->orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $d = $request->validate([
            'name' => ['required', 'string', 'max:150', 'unique:locations,name'],
            'city' => ['required', 'string', 'max:100'],
            'country' => ['required', 'string', 'max:100'],
            'country_code' => ['required', 'alpha', 'size:2'],
            'type' => ['required', 'in:port,airport,warehouse'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ], [
            'name.unique' => 'Nama lokasi sudah ada.',
            'country_code.size' => 'Kode negara harus 2 huruf (contoh: ID).',
        ]);
        $d['country_code'] = strtoupper($d['country_code']);
        $l = Location::create($d);
        AuditLog::record('location.create', $l);

        return back()->with('ok', 'Lokasi '.$l->name.' ditambahkan.');
    }
}
