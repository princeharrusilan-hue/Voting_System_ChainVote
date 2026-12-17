<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function __invoke(Request $request): View
    {
        $action = (string) $request->query('action', '');
        $role = (string) $request->query('role', '');

        $logs = AuditLog::with('user')
            ->when($action !== '', fn ($q) => $q->where('action', 'like', $action.'%'))
            ->when(in_array($role, ['admin', 'comelec'], true), fn ($q) => $q->where('role', $role))
            ->latest('created_at')
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('admin.audit-logs.index', [
            'logs' => $logs,
            'action' => $action,
            'role' => $role,
            'groups' => AuditLog::query()->selectRaw("DISTINCT SUBSTR(action, 1, INSTR(action, '.') - 1) AS grp")->pluck('grp')->filter()->sort()->values(),
        ]);
    }
}
