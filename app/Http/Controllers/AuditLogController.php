<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('lihat-audit-log');

        $logs = AuditLog::query()
            ->with('user:id,name,role')
            ->when($request->filled('aksi'), fn ($q) => $q->where('aksi', $request->aksi))
            ->when($request->filled('model'), fn ($q) => $q->where('model_type', 'like', '%'.$request->model))
            ->latest('created_at')
            ->paginate(25)
            ->withQueryString();

        return view('audit.index', compact('logs'));
    }
}
