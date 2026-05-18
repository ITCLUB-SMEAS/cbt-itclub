<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;

class AuditLogController extends Controller
{
    public function __invoke()
    {
        $auditLogs = AuditLog::with('user')
            ->when(request()->q, function ($auditLogs) {
                $auditLogs->where(function ($query) {
                    $query->where('event', 'like', '%'.request()->q.'%')
                        ->orWhere('description', 'like', '%'.request()->q.'%');
                });
            })
            ->latest()
            ->paginate(15);

        $auditLogs->appends(['q' => request()->q]);

        return inertia('Admin/AuditLogs/Index', [
            'audit_logs' => $auditLogs,
            'filters' => [
                'q' => request()->q,
            ],
        ]);
    }
}
