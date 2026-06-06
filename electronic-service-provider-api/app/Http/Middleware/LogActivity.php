<?php

namespace App\Http\Middleware;

use App\Services\ActivityLogService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LogActivity
{
    public function __construct(
        protected ActivityLogService $activityLogService
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        if ($request->user() && in_array($request->method(), ['POST', 'PUT', 'DELETE'])) {
            $this->logAdminAction($request, $response);
        }

        return $response;
    }

    protected function logAdminAction(Request $request, Response $response): void
    {
        $user = $request->user();

        $action = match ($request->method()) {
            'POST' => 'create',
            'PUT' => 'update',
            'DELETE' => 'delete',
            default => $request->method(),
        };

        $module = $this->extractModule($request);
        $recordId = $this->extractRecordId($request);

        $this->activityLogService->log(
            adminId: $user->id,
            action: $action,
            moduleName: $module,
            recordId: $recordId,
            description: $this->buildDescription($request, $action, $module),
            ipAddress: $request->ip()
        );
    }

    protected function extractModule(Request $request): string
    {
        $segments = $request->segments();
        $apiIndex = array_search('api', $segments);

        if ($apiIndex !== false && isset($segments[$apiIndex + 1])) {
            $module = $segments[$apiIndex + 1];
            return str_replace('-', '_', ucfirst($module));
        }

        return 'Unknown';
    }

    protected function extractRecordId(Request $request): ?int
    {
        $segments = $request->segments();
        $last = end($segments);

        return is_numeric($last) ? (int) $last : null;
    }

    protected function buildDescription(Request $request, string $action, string $module): string
    {
        $user = $request->user();

        return strtolower($action) . ' on ' . $module . ' by ' . $user->full_name;
    }
}
