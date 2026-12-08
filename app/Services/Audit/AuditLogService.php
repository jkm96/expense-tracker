<?php

namespace App\Services\Audit;

use App\Models\AuditLog;
use App\Support\BaseService;
use App\Support\ServiceResponse;
use Illuminate\Support\Arr;

class AuditLogService extends BaseService implements AuditLogServiceInterface
{
    private const EXCLUDED_FIELDS = [
        'user_id', 'created_at', 'updated_at', 'last_processed_at',
        'next_process_at', 'schedule_config', 'recurring_expense_id',
    ];

    public function getUserAuditLogs(int $userId, array $params): ServiceResponse
    {
        return $this->execute(function () use ($userId, $params) {
            $search = $params['search'] ?? null;
            $action = $params['action'] ?? 'all';
            $perPage = $params['per_page'] ?? 10;

            $query = AuditLog::with('user')->where('user_id', $userId);

            if ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('model_type', 'like', "%{$search}%")
                        ->orWhere('activity', 'like', "%{$search}%");
                });
            }

            if ($action && $action !== 'all') {
                $query->where('action', $action);
            }

            return $query->latest()->paginate($perPage);
        }, 'Unable to load audit logs.', ['user_id' => $userId]);
    }

    public function getFilteredChanges(int $userId, int $logId): ServiceResponse
    {
        return $this->execute(function () use ($userId, $logId) {
            $log = AuditLog::where('id', $logId)->where('user_id', $userId)->firstOrFail();

            $changes = is_array($log->changes) ? $log->changes : json_decode($log->changes, true);

            return Arr::except($changes ?? [], self::EXCLUDED_FIELDS);
        },
            'Unable to load audit log changes.',
            ['user_id' => $userId, 'log_id' => $logId],
            $this->notFound('Audit log not found.')
        );
    }
}
