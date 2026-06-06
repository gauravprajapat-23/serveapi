<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\NotificationSetting;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class NotificationSettingController extends Controller
{
    use ApiResponse;

    /**
     * Get all notification settings.
     */
    public function index(Request $request)
    {
        if ($request->user()->role !== 'admin') {
            return $this->sendError('Unauthorized', 403);
        }

        $settings = NotificationSetting::orderBy('key')->get();

        return $this->sendResponse($settings, 'Notification settings retrieved successfully');
    }

    /**
     * Update a notification setting.
     */
    public function update(Request $request, string $id)
    {
        if ($request->user()->role !== 'admin') {
            return $this->sendError('Unauthorized', 403);
        }

        $setting = NotificationSetting::find($id);

        if (!$setting) {
            return $this->sendError('Setting not found', 404);
        }

        $request->validate([
            'email_enabled' => 'sometimes|boolean',
            'sms_enabled' => 'sometimes|boolean',
        ]);

        $setting->update($request->only(['email_enabled', 'sms_enabled']));

        return $this->sendResponse($setting, 'Notification setting updated successfully');
    }

    /**
     * Bulk update notification settings.
     */
    public function bulkUpdate(Request $request)
    {
        if ($request->user()->role !== 'admin') {
            return $this->sendError('Unauthorized', 403);
        }

        $request->validate([
            'settings' => 'required|array',
            'settings.*.key' => 'required|string|exists:notification_settings,key',
            'settings.*.email_enabled' => 'sometimes|boolean',
            'settings.*.sms_enabled' => 'sometimes|boolean',
        ]);

        foreach ($request->settings as $item) {
            NotificationSetting::where('key', $item['key'])->update(
                array_filter([
                    'email_enabled' => $item['email_enabled'] ?? null,
                    'sms_enabled' => $item['sms_enabled'] ?? null,
                ])
            );
        }

        $settings = NotificationSetting::orderBy('key')->get();

        return $this->sendResponse($settings, 'Notification settings updated successfully');
    }

    /**
     * Get settings for a specific event.
     */
    public function getByKey(Request $request, string $key)
    {
        $setting = NotificationSetting::where('key', $key)->first();

        if (!$setting) {
            return $this->sendError('Setting not found', 404);
        }

        return $this->sendResponse($setting, 'Setting retrieved successfully');
    }
}
