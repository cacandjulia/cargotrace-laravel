<?php

namespace App\Http\Controllers;

class OngkirController extends Controller
{
    public function index()
    {
        return view('pages.ongkir', ['countries' => config('ongkir.countries')]);
    }
}
