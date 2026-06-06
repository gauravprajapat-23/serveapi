<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotificationSetting extends Model
{
    public $timestamps = false;

    protected $table = 'notification_settings';

    protected $fillable = [
        'key',
        'label',
        'email_enabled',
        'sms_enabled',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'email_enabled' => 'boolean',
            'sms_enabled' => 'boolean',
        ];
    }

    /**
     * Check if email is enabled for a setting.
     */
    public static function isEmailEnabled(string $key): bool
    {
        $setting = static::where('key', $key)->first();
        return $setting ? $setting->email_enabled : false;
    }

    /**
     * Check if SMS is enabled for a setting.
     */
    public static function isSmsEnabled(string $key): bool
    {
        $setting = static::where('key', $key)->first();
        return $setting ? $setting->sms_enabled : false;
    }
}
