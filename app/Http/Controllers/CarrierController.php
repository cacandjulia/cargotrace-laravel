<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Carrier;
use Illuminate\Http\Request;

class CarrierController extends Controller
{
    public function index()
    {
        $carriers = Carrier::withCount('shipments')->orderBy('name')->get();

        return view('pages.carriers', ['carriers' => $carriers]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:carriers,name'],
            'code' => ['required', 'alpha_num', 'max:10', 'unique:carriers,code'],
            'contact_email' => ['nullable', 'email'],
        ]);
        $c = Carrier::create($data + ['active' => true]);
        AuditLog::record('carrier.create', $c);

        return back()->with('ok', 'Carrier ditambahkan.');
    }
}
