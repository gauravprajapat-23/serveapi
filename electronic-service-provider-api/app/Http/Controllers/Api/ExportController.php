<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ExportService;
use Illuminate\Http\Request;

class ExportController extends Controller
{
    protected ExportService $exportService;

    public function __construct(ExportService $exportService)
    {
        $this->exportService = $exportService;
    }

    public function exportUsers(Request $request)
    {
        if ($request->user()->role !== 'admin') {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        $filters = $request->only(['role', 'is_active', 'date_from', 'date_to', 'search']);

        return $this->exportService->exportUsers($filters);
    }

    public function exportBookings(Request $request)
    {
        if ($request->user()->role !== 'admin') {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        $filters = $request->only(['booking_status', 'payment_status', 'date_from', 'date_to']);

        return $this->exportService->exportBookings($filters);
    }

    public function exportServices(Request $request)
    {
        if ($request->user()->role !== 'admin') {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        $filters = $request->only(['is_active', 'is_featured', 'category_id', 'search']);

        return $this->exportService->exportServices($filters);
    }

    public function exportPayments(Request $request)
    {
        if ($request->user()->role !== 'admin') {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        $filters = $request->only(['payment_status', 'payment_method', 'date_from', 'date_to']);

        return $this->exportService->exportPayments($filters);
    }

    public function exportReviews(Request $request)
    {
        if ($request->user()->role !== 'admin') {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        $filters = $request->only(['rating', 'technician_id', 'date_from', 'date_to']);

        return $this->exportService->exportReviews($filters);
    }
}
