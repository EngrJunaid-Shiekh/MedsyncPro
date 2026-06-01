<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $query = AuditLog::with('user');

        if ($request->filled('search')) {
            $query->where(function($q) use ($request) {
                $q->where('description', 'like', '%' . $request->search . '%')
                  ->orWhere('action', 'like', '%' . $request->search . '%');
            });
        }

        if ($request->filled('action') && $request->action !== 'all') {
            $query->where('action', $request->action);
        }

        if ($request->filled('user_id') && $request->user_id !== 'all') {
            $query->where('user_id', $request->user_id);
        }

        $logs = $query->latest()->paginate(20)->withQueryString();
        
        $users = User::all(['id', 'name']);
        $actions = AuditLog::select('action')->distinct()->pluck('action');

        return Inertia::render('AuditLogs/Index', [
            'logs' => $logs,
            'users' => $users,
            'actions' => $actions,
            'filters' => $request->only(['search', 'action', 'user_id']),
        ]);
    }

    public function clear()
    {
        AuditLog::query()->delete();
        return redirect()->back()->with('success', 'All audit logs have been cleared.');
    }
}
