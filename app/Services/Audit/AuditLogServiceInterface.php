<?php

namespace App\Services\Audit;

use App\Support\ServiceResponse;

interface AuditLogServiceInterface
{
    /** data: paginated audit logs (params: search, action, per_page). */
    public function getUserAuditLogs(int $userId, array $params): ServiceResponse;

    /** data: the log's changes without internal fields. */
    public function getFilteredChanges(int $userId, int $logId): ServiceResponse;
}
