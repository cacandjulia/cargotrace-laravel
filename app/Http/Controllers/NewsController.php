<?php

namespace App\Http\Controllers;

use App\Services\NewsService;
use Illuminate\Http\Request;

class NewsController extends Controller
{
    public function index(Request $request, NewsService $news)
    {
        $d = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'region' => ['nullable', 'string', 'max:10']]);
        $region = $d['region'] ?? 'world';
        $q = $d['q'] ?? '';

        return view('pages.news', [
            'items' => $news->search($q, $region, 24),
            'q' => $q,
            'region' => isset(NewsService::REGIONS[$region]) ? $region : 'world',
            'regions' => NewsService::REGIONS,
        ]);
    }
}
