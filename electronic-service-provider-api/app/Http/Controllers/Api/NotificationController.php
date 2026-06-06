<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    use ApiResponse;

    public function index(Request $request)
    {
        $notifications = Notification::where('user_id', $request->user()->id)
            ->orderByDesc('created_at')
            ->paginate($request->get('per_page', 20));

        $unreadCount = Notification::where('user_id', $request->user()->id)
            ->where('is_read', false)
            ->count();

        return $this->sendResponse([
            'data' => $notifications,
            'unread_count' => $unreadCount,
        ], 'Notifications retrieved successfully');
    }

    public function markRead(Request $request, string $id)
    {
        $notification = Notification::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->first();

        if (!$notification) {
            return $this->sendError('Notification not found', 404);
        }

        $notification->update(['is_read' => true]);

        return $this->sendResponse($notification->fresh(), 'Notification marked as read');
    }

    public function markAllRead(Request $request)
    {
        Notification::where('user_id', $request->user()->id)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return $this->sendResponse(null, 'All notifications marked as read');
    }

    public function destroy(Request $request, string $id)
    {
        $notification = Notification::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->first();

        if (!$notification) {
            return $this->sendError('Notification not found', 404);
        }

        $notification->delete();

        return $this->sendResponse(null, 'Notification deleted successfully');
    }
}
