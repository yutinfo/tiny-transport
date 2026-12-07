<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use App\Support\DataTable;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index()
    {
        $users = User::query()
            ->orderBy('name')
            ->orderBy('username')
            ->get(['id', 'username', 'name', 'last_name']);

        $actions = ActivityLog::query()
            ->select('action')
            ->distinct()
            ->orderBy('action')
            ->pluck('action');

        return view('admin.audit-logs.index', [
            'users' => $users,
            'actions' => $actions,
        ]);
    }

    public function data(Request $request)
    {
        $base = ActivityLog::query()
            ->with('user')
            ->leftJoin('users', 'users.id', '=', 'activity_logs.user_id')
            ->select('activity_logs.*');

        if ($request->filled('user_id')) {
            $base->where('activity_logs.user_id', (int) $request->input('user_id'));
        }

        if ($request->filled('action')) {
            $base->where('activity_logs.action', $request->input('action'));
        }

        if ($request->filled('date_from')) {
            $base->whereDate('activity_logs.created_at', '>=', $request->input('date_from'));
        }

        if ($request->filled('date_to')) {
            $base->whereDate('activity_logs.created_at', '<=', $request->input('date_to'));
        }

        $columns = [
            ['key' => 'created_at', 'db' => 'activity_logs.created_at', 'orderable' => true, 'searchable' => false],
            ['key' => 'user_name', 'db' => 'users.name', 'orderable' => false, 'searchable' => true],
            ['key' => 'action', 'db' => 'activity_logs.action', 'orderable' => true, 'searchable' => true],
            ['key' => 'subject', 'db' => 'activity_logs.subject_type', 'orderable' => false, 'searchable' => true],
            ['key' => 'ip_address', 'db' => 'activity_logs.ip_address', 'orderable' => false, 'searchable' => true],
            ['key' => 'actions', 'orderable' => false, 'searchable' => false],
        ];

        $payload = DataTable::respond($request, $base, $columns, function (ActivityLog $log) {
            $userLabel = '-';
            if ($log->user) {
                $fullName = trim(($log->user->name ?? '') . ' ' . ($log->user->last_name ?? ''));
                $userLabel = $fullName !== ''
                    ? $fullName . ' (' . $log->user->username . ')'
                    : $log->user->username;
            }

            $subjectLabel = '-';
            if ($log->subject_type) {
                $subjectLabel = class_basename($log->subject_type)
                    . ($log->subject_id ? ' #' . $log->subject_id : '');
            }

            return [
                'id' => $log->id,
                'created_at' => $log->created_at ? $log->created_at->format('Y-m-d H:i:s') : '-',
                'user_name' => $userLabel,
                'action' => $log->action,
                'subject' => $subjectLabel,
                'ip_address' => $log->ip_address ?: '-',
                'user_agent' => $log->user_agent ?: '-',
                'description' => $log->description ?: '-',
                'old_values' => $log->old_values ?? [],
                'new_values' => $log->new_values ?? [],
                'actions' => '',
            ];
        });

        return response()->json($payload);
    }
}
