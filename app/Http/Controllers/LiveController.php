<?php

namespace App\Http\Controllers;

use App\Services\CurrencyService;
use App\Services\ShippingRateService;
use Illuminate\Http\Request;

class LiveController extends Controller
{
    public function kurs(CurrencyService $fx)
    {
        return response()->json($fx->list());
    }

    public function ongkir(Request $request, ShippingRateService $svc)
    {
        $codes = implode(',', array_keys(config('ongkir.countries')));
        $d = $request->validate([
            'asal' => ['required', 'in:'.$codes],
            'tujuan' => ['required', 'in:'.$codes],
            'berat' => ['required', 'numeric', 'min:0.1', 'max:100000'],
            'p' => ['nullable', 'numeric', 'min:1', 'max:1000'],
            'l' => ['nullable', 'numeric', 'min:1', 'max:1000'],
            't' => ['nullable', 'numeric', 'min:1', 'max:1000'],
        ]);

        return response()->json($svc->quote($d['asal'], $d['tujuan'], (float) $d['berat'],
            isset($d['p']) ? (float) $d['p'] : null, isset($d['l']) ? (float) $d['l'] : null, isset($d['t']) ? (float) $d['t'] : null));
    }

    public function ongkirAll(Request $request, ShippingRateService $svc)
    {
        $codes = implode(',', array_keys(config('ongkir.countries')));
        $d = $request->validate(['asal' => ['required', 'in:'.$codes], 'berat' => ['required', 'numeric', 'min:0.1', 'max:100000']]);

        return response()->json(['rows' => $svc->all($d['asal'], (float) $d['berat'])]);
    }
}
