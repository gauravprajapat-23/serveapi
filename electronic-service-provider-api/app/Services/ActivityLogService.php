<?php

namespace App\Services;

use App\Models\AdminActivityLog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ActivityLogService
{
    public function log(
        int $adminId,
        string $action,
        string $moduleName,
        ?int $recordId = null,
        ?string $description = null,
        ?string $ipAddress = null
    ): AdminActivityLog {
        return AdminActivityLog::create([
            'admin_id' => $adminId,
            'action' => $action,
            'module_name' => $moduleName,
            'record_id' => $recordId,
            'description' => $description,
            'ip_address' => $ipAddress,
        ]);
    }

    public function getLogs(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $query = AdminActivityLog::with('admin');

        if (!empty($filters['admin_id'])) {
            $query->where('admin_id', $filters['admin_id']);
        }

        if (!empty($filters['module_name'])) {
            $query->where('module_name', $filters['module_name']);
        }

        if (!empty($filters['action'])) {
            $query->where('action', $filters['action']);
        }

        if (!empty($filters['date_from'])) {
            $query->where('created_at', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $query->where('created_at', '<=', $filters['date_to']);
        }

        return $query->orderByDesc('created_at')->paginate($perPage);
    }

    public function getLogsByAdmin(int $adminId, int $perPage = 20): LengthAwarePaginator
    {
        return AdminActivityLog::with('admin')
            ->where('admin_id', $adminId)
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    public function getLogsByModule(string $moduleName, int $perPage = 20): LengthAwarePaginator
    {
        return AdminActivityLog::with('admin')
            ->where('module_name', $moduleName)
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }
}
