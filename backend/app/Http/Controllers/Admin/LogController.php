<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\LoginLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LogController extends Controller
{
    public function audit(Request $request): View
    {
        $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date'], 'action' => ['nullable', 'string', 'max:80'], 'user' => ['nullable', 'string', 'max:100']]);

        $logs = AuditLog::with('user:id,name,email')
            ->when($request->filled('action'), fn ($q) => $q->where('action', 'like', $request->input('action').'%'))
            ->when($request->filled('user'), fn ($q) => $q->whereHas('user', fn ($u) => $u->where('name', 'like', '%'.$request->input('user').'%')->orWhere('email', 'like', '%'.$request->input('user').'%')))
            ->when($request->filled('from'), fn ($q) => $q->where('created_at', '>=', to_utc($request->input('from').' 00:00:00')))
            ->when($request->filled('to'), fn ($q) => $q->where('created_at', '<=', to_utc($request->input('to').' 23:59:59')))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.logs.audit', compact('logs'));
    }

    public function logins(Request $request): View
    {
        $request->validate(['event' => ['nullable', 'in:LOGIN,LOGOUT,FAILED,LOCKED'], 'search' => ['nullable', 'string', 'max:100']]);

        $logs = LoginLog::with('user:id,name,email,user_type')
            ->when($request->filled('event'), fn ($q) => $q->where('event', $request->input('event')))
            ->when($request->filled('search'), fn ($q) => $q->where('identifier', 'like', '%'.$request->input('search').'%'))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.logs.logins', compact('logs'));
    }
}
