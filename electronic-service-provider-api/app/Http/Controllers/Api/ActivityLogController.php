<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use App\Services\ActivityLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    protected ActivityLogService $activityLogService;

    public function __construct(ActivityLogService $activityLogService)
    {
        $this->activityLogService = $activityLogService;
    }

    public function index(Request $request): JsonResponse
    {
        if ($request->user()->role !== 'admin') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $filters = $request->only([
            'admin_id',
            'module_name',
            'action',
            'date_from',
            'date_to',
        ]);

        $perPage = (int) $request->get('per_page', 20);

        $logs = $this->activityLogService->getLogs($filters, $perPage);

        return response()->json($logs);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        if ($request->user()->role !== 'admin') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $log = AdminActivityLog::with('admin')->find($id);

        if (!$log) {
            return response()->json(['message' => 'Activity log not found'], 404);
        }

        return response()->json(['data' => $log]);
    }

    public function getByModule(Request $request, string $module): JsonResponse
    {
        if ($request->user()->role !== 'admin') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $perPage = (int) $request->get('per_page', 20);

        $logs = $this->activityLogService->getLogsByModule($module, $perPage);

        return response()->json($logs);
    }
}
