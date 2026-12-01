<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditController extends Controller
{
    public function index(Request $request)
    {
        $logs = AuditLog::with('user')
            ->when($request->action, fn ($q, $v) => $q->where('action', $v))
            ->latest()->latest('id')->paginate(20)->withQueryString();

        return view('pages.audit', [
            'logs' => $logs,
            'actions' => AuditLog::select('action')->distinct()->orderBy('action')->pluck('action'),
            'f' => $request->all(),
        ]);
    }
}
