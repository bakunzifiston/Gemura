<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Services\Audit\AuditLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request, AuditLogger $audit): View
    {
        $f = $request->validate([
            'action' => ['nullable', 'string', 'max:100'], 'entity_type' => ['nullable', 'string', 'max:100'], 'entity_id' => ['nullable', 'string', 'max:100'],
            'user_id' => ['nullable', 'uuid'], 'from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $logs = AuditLog::query()->with('user:id,first_name,last_name')
            ->when($f['action'] ?? null, fn ($q, $v) => $q->where('action', 'ilike', addcslashes($v, '%_\\').'%'))
            ->when($f['entity_type'] ?? null, fn ($q, $v) => $q->where('entity_type', $v))->when($f['entity_id'] ?? null, fn ($q, $v) => $q->where('entity_id', $v))
            ->when($f['user_id'] ?? null, fn ($q, $v) => $q->where('user_id', $v))
            ->when($f['from'] ?? null, fn ($q, $v) => $q->where('created_at', '>=', $v))->when($f['to'] ?? null, fn ($q, $v) => $q->where('created_at', '<', \Illuminate\Support\Carbon::parse($v)->addDay()))
            ->orderByDesc('created_at')->orderByDesc('id')->paginate(50)->withQueryString();

        $audit->record('platform.audit_viewed', 'audit_logs', '*', $request->user(), ['filters' => array_filter($f)]);

        return view('admin.audit', ['logs' => $logs, 'filters' => $f]);
    }
}
