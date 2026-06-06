<?php

namespace App\Observers;

use App\Mail\BookingConfirmedMail;
use App\Mail\BookingStatusMail;
use App\Models\Booking;
use App\Models\NotificationSetting;
use App\Services\SmsService;
use Illuminate\Support\Facades\Mail;

class BookingObserver
{
    protected SmsService $smsService;

    public function __construct(SmsService $smsService)
    {
        $this->smsService = $smsService;
    }

    public function created(Booking $booking): void
    {
        // Send email
        if (NotificationSetting::isEmailEnabled('booking_created')) {
            try {
                Mail::to($booking->customer->email)
                    ->send(new BookingConfirmedMail($booking));
            } catch (\Exception $e) {
                \Log::error('Failed to send booking confirmation email: ' . $e->getMessage());
            }
        }

        // Send SMS
        if (NotificationSetting::isSmsEnabled('booking_created')) {
            try {
                $this->smsService->sendBookingAlert(
                    $booking->customer->phone,
                    $booking->booking_number,
                    'created'
                );
            } catch (\Exception $e) {
                \Log::error('Failed to send booking confirmation SMS: ' . $e->getMessage());
            }
        }
    }

    public function updated(Booking $booking): void
    {
        $oldStatus = $booking->getOriginal('booking_status');
        $newStatus = $booking->booking_status;

        if ($oldStatus !== $newStatus) {
            // Determine the setting key based on new status
            $settingKey = match ($newStatus) {
                'confirmed' => 'booking_confirmed',
                'technician_assigned' => 'technician_assigned',
                'completed' => 'booking_completed',
                'cancelled' => 'booking_cancelled',
                default => 'booking_status_changed',
            };

            // Send email
            if (NotificationSetting::isEmailEnabled($settingKey)) {
                try {
                    Mail::to($booking->customer->email)
                        ->send(new BookingStatusMail($booking, $oldStatus, $newStatus));
                } catch (\Exception $e) {
                    \Log::error('Failed to send booking status email: ' . $e->getMessage());
                }
            }

            // Send SMS
            if (NotificationSetting::isSmsEnabled($settingKey)) {
                try {
                    $this->smsService->sendBookingAlert(
                        $booking->customer->phone,
                        $booking->booking_number,
                        $newStatus
                    );
                } catch (\Exception $e) {
                    \Log::error('Failed to send booking status SMS: ' . $e->getMessage());
                }
            }
        }
    }
}
