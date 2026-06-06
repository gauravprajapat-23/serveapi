<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Service;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BulkController extends Controller
{
    public function bulkUpdateServices(Request $request)
    {
        if ($request->user()->role !== 'admin') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer|exists:services,id',
            'data' => 'required|array',
            'data.category_id' => 'sometimes|integer|exists:service_categories,id',
            'data.service_name' => 'sometimes|string|max:200',
            'data.short_description' => 'sometimes|nullable|string|max:255',
            'data.description' => 'sometimes|nullable|string',
            'data.base_price' => 'sometimes|numeric|min:0',
            'data.estimated_duration_minutes' => 'sometimes|nullable|integer|min:0',
            'data.thumbnail_image' => 'sometimes|nullable|string|max:255',
            'data.is_featured' => 'sometimes|boolean',
            'data.is_active' => 'sometimes|boolean',
        ]);

        $data = $validated['data'];

        DB::beginTransaction();

        try {
            $count = Service::whereIn('id', $validated['ids'])->update($data);

            DB::commit();

            return response()->json([
                'message' => "{$count} service(s) updated successfully",
                'count' => $count,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Bulk service update failed: ' . $e->getMessage());
            return response()->json([
                'message' => 'Failed to update services. Please try again.',
            ], 500);
        }
    }

    public function bulkDeleteServices(Request $request)
    {
        if ($request->user()->role !== 'admin') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer|exists:services,id',
        ]);

        DB::beginTransaction();

        try {
            $services = Service::whereIn('id', $validated['ids'])->get();
            $count = 0;

            foreach ($services as $service) {
                $service->delete();
                $count++;
            }

            DB::commit();

            return response()->json([
                'message' => "{$count} service(s) deleted successfully",
                'count' => $count,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Bulk service delete failed: ' . $e->getMessage());
            return response()->json([
                'message' => 'Failed to delete services. Please try again.',
            ], 500);
        }
    }

    public function bulkUpdateBookings(Request $request)
    {
        if ($request->user()->role !== 'admin') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer|exists:bookings,id',
            'booking_status' => 'required|in:pending,confirmed,cancelled,completed,in_progress,technician_assigned',
        ]);

        DB::beginTransaction();

        try {
            $count = Booking::whereIn('id', $validated['ids'])->update([
                'booking_status' => $validated['booking_status'],
            ]);

            DB::commit();

            return response()->json([
                'message' => "{$count} booking(s) updated successfully",
                'count' => $count,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Bulk booking update failed: ' . $e->getMessage());
            return response()->json([
                'message' => 'Failed to update bookings. Please try again.',
            ], 500);
        }
    }

    public function bulkUpdateUsers(Request $request)
    {
        if ($request->user()->role !== 'admin') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer|exists:users,id',
            'is_active' => 'required|boolean',
        ]);

        DB::beginTransaction();

        try {
            $count = DB::table('users')
                ->whereIn('id', $validated['ids'])
                ->update(['is_active' => $validated['is_active']]);

            DB::commit();

            return response()->json([
                'message' => "{$count} user(s) updated successfully",
                'count' => $count,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Bulk user update failed: ' . $e->getMessage());
            return response()->json([
                'message' => 'Failed to update users. Please try again.',
            ], 500);
        }
    }

    public function bulkDeleteUsers(Request $request)
    {
        if ($request->user()->role !== 'admin') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer|exists:users,id',
        ]);

        DB::beginTransaction();

        try {
            $users = User::whereIn('id', $validated['ids'])->get();
            $count = 0;

            foreach ($users as $user) {
                $user->delete();
                $count++;
            }

            DB::commit();

            return response()->json([
                'message' => "{$count} user(s) deleted successfully",
                'count' => $count,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Bulk user delete failed: ' . $e->getMessage());
            return response()->json([
                'message' => 'Failed to delete users. Please try again.',
            ], 500);
        }
    }
}
