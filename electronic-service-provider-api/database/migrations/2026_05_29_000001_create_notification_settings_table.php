<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('label');
            $table->boolean('email_enabled')->default(true);
            $table->boolean('sms_enabled')->default(false);
            $table->text('description')->nullable();
            $table->timestamps();
        });

        // Insert default settings
        $settings = [
            [
                'key' => 'booking_created',
                'label' => 'Booking Created',
                'email_enabled' => true,
                'sms_enabled' => true,
                'description' => 'Notify when a new booking is created',
            ],
            [
                'key' => 'booking_confirmed',
                'label' => 'Booking Confirmed',
                'email_enabled' => true,
                'sms_enabled' => true,
                'description' => 'Notify when booking is confirmed by admin',
            ],
            [
                'key' => 'booking_status_changed',
                'label' => 'Booking Status Changed',
                'email_enabled' => true,
                'sms_enabled' => true,
                'description' => 'Notify when booking status changes',
            ],
            [
                'key' => 'technician_assigned',
                'label' => 'Technician Assigned',
                'email_enabled' => true,
                'sms_enabled' => true,
                'description' => 'Notify when a technician is assigned',
            ],
            [
                'key' => 'booking_completed',
                'label' => 'Booking Completed',
                'email_enabled' => true,
                'sms_enabled' => true,
                'description' => 'Notify when booking is completed',
            ],
            [
                'key' => 'booking_cancelled',
                'label' => 'Booking Cancelled',
                'email_enabled' => true,
                'sms_enabled' => true,
                'description' => 'Notify when booking is cancelled',
            ],
            [
                'key' => 'payment_received',
                'label' => 'Payment Received',
                'email_enabled' => true,
                'sms_enabled' => true,
                'description' => 'Notify when payment is received',
            ],
            [
                'key' => 'payment_refunded',
                'label' => 'Payment Refunded',
                'email_enabled' => true,
                'sms_enabled' => true,
                'description' => 'Notify when payment is refunded',
            ],
            [
                'key' => 'user_registered',
                'label' => 'User Registered',
                'email_enabled' => true,
                'sms_enabled' => false,
                'description' => 'Send welcome email on registration',
            ],
            [
                'key' => 'otp_verification',
                'label' => 'OTP Verification',
                'email_enabled' => true,
                'sms_enabled' => true,
                'description' => 'Send OTP for phone/email verification',
            ],
        ];

        foreach ($settings as $setting) {
            \DB::table('notification_settings')->insert($setting);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_settings');
    }
};
