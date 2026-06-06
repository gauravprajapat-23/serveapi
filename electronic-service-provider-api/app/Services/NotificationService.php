<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\Booking;
use App\Models\User;
use App\Models\Technician;
use App\Models\TechnicianAssignment;

class NotificationService
{
    /**
     * Create a notification for a user.
     */
    public function create(int $userId, string $title, string $message, string $type = 'system'): Notification
    {
        return Notification::create([
            'user_id' => $userId,
            'title' => $title,
            'message' => $message,
            'notification_type' => $type,
            'is_read' => false,
            'created_at' => now(),
        ]);
    }

    /**
     * Notify admin(s) about a new booking.
     */
    public function bookingCreated(Booking $booking): void
    {
        $admins = User::where('role', 'admin')->get();

        foreach ($admins as $admin) {
            $this->create(
                $admin->id,
                'New Booking Received',
                "Booking #{$booking->booking_number} has been created. Total: $" . number_format($booking->total_amount, 2),
                'booking'
            );
        }
    }

    /**
     * Notify customer about booking confirmation.
     */
    public function bookingConfirmed(Booking $booking): void
    {
        if ($booking->customer_id) {
            $this->create(
                $booking->customer_id,
                'Booking Confirmed',
                "Your booking #{$booking->booking_number} has been confirmed. Scheduled for " . $booking->booking_date->format('M d, Y'),
                'booking'
            );
        }
    }

    /**
     * Notify customer and admin about technician assignment.
     */
    public function technicianAssigned(Booking $booking, Technician $technician): void
    {
        $techName = $technician->user->full_name ?? 'A technician';

        if ($booking->customer_id) {
            $this->create(
                $booking->customer_id,
                'Technician Assigned',
                "{$techName} has been assigned to your booking #{$booking->booking_number}.",
                'booking'
            );
        }

        // Notify the technician
        $this->create(
            $technician->user_id,
            'New Assignment',
            "You have been assigned to booking #{$booking->booking_number} scheduled for " . $booking->booking_date->format('M d, Y'),
            'booking'
        );

        // Notify admins
        $admins = User::where('role', 'admin')->get();
        foreach ($admins as $admin) {
            $this->create(
                $admin->id,
                'Technician Assigned',
                "{$techName} assigned to booking #{$booking->booking_number}.",
                'booking'
            );
        }
    }

    /**
     * Notify about booking status change.
     */
    public function bookingStatusChanged(Booking $booking, string $oldStatus, string $newStatus): void
    {
        $statusLabels = [
            'pending' => 'Pending',
            'confirmed' => 'Confirmed',
            'technician_assigned' => 'Technician Assigned',
            'in_progress' => 'In Progress',
            'completed' => 'Completed',
            'cancelled' => 'Cancelled',
            'refunded' => 'Refunded',
        ];

        $newStatusLabel = $statusLabels[$newStatus] ?? $newStatus;

        if ($booking->customer_id) {
            $this->create(
                $booking->customer_id,
                "Booking {$newStatusLabel}",
                "Your booking #{$booking->booking_number} status has been updated to {$newStatusLabel}.",
                'booking'
            );
        }

        // Notify admins
        $admins = User::where('role', 'admin')->get();
        foreach ($admins as $admin) {
            $this->create(
                $admin->id,
                "Booking Status Updated",
                "Booking #{$booking->booking_number} status changed from {$oldStatus} to {$newStatusLabel}.",
                'booking'
            );
        }

        // Notify assigned technician if status changed
        if (in_array($newStatus, ['confirmed', 'cancelled'])) {
            $assignment = TechnicianAssignment::where('booking_id', $booking->id)
                ->whereIn('assignment_status', ['assigned', 'accepted'])
                ->first();

            if ($assignment) {
                $this->create(
                    $assignment->technician->user_id,
                    "Booking {$newStatusLabel}",
                    "Booking #{$booking->booking_number} has been {$newStatusLabel}.",
                    'booking'
                );
            }
        }
    }

    /**
     * Notify about payment received.
     */
    public function paymentReceived(Booking $booking, float $amount): void
    {
        if ($booking->customer_id) {
            $this->create(
                $booking->customer_id,
                'Payment Received',
                "Payment of $" . number_format($amount, 2) . " received for booking #{$booking->booking_number}.",
                'payment'
            );
        }

        $admins = User::where('role', 'admin')->get();
        foreach ($admins as $admin) {
            $this->create(
                $admin->id,
                'Payment Received',
                "Payment of $" . number_format($amount, 2) . " received for booking #{$booking->booking_number}.",
                'payment'
            );
        }
    }

    /**
     * Notify about booking cancellation with refund.
     */
    public function bookingCancelled(Booking $booking, bool $refundInitiated = false): void
    {
        $message = "Booking #{$booking->booking_number} has been cancelled.";
        if ($refundInitiated) {
            $message .= " A refund of $" . number_format($booking->total_amount, 2) . " has been initiated.";
        }

        if ($booking->customer_id) {
            $this->create(
                $booking->customer_id,
                'Booking Cancelled',
                $message,
                'booking'
            );
        }

        $admins = User::where('role', 'admin')->get();
        foreach ($admins as $admin) {
            $this->create(
                $admin->id,
                'Booking Cancelled',
                $message,
                'booking'
            );
        }

        // Notify assigned technician
        $assignment = TechnicianAssignment::where('booking_id', $booking->id)
            ->whereIn('assignment_status', ['assigned', 'accepted'])
            ->first();

        if ($assignment && $assignment->technician) {
            $this->create(
                $assignment->technician->user_id,
                'Booking Cancelled',
                "Booking #{$booking->booking_number} has been cancelled.",
                'booking'
            );
        }
    }

    /**
     * Notify technician about new assignment with details.
     */
    public function notifyTechnicianAssignment(TechnicianAssignment $assignment): void
    {
        $booking = $assignment->booking;
        $technician = $assignment->technician;

        if (!$technician || !$booking) return;

        $this->create(
            $technician->user_id,
            'New Booking Assignment',
            "You have been assigned booking #{$booking->booking_number} for " .
            $booking->booking_date->format('M d, Y') . " at " . ($booking->booking_time_slot ?? 'TBD') .
            ". Total: $" . number_format($booking->total_amount, 2),
            'booking'
        );
    }

    /**
     * Notify user about user registration.
     */
    public function userRegistered(User $user): void
    {
        $this->create(
            $user->id,
            'Welcome to ElectroServe!',
            "Hi {$user->full_name}, your account has been created successfully. Explore our services!",
            'system'
        );

        $admins = User::where('role', 'admin')->get();
        foreach ($admins as $admin) {
            $this->create(
                $admin->id,
                'New User Registered',
                "{$user->full_name} ({$user->email}) has registered an account.",
                'system'
            );
        }
    }

    /**
     * Send a bulk notification to multiple users.
     */
    public function sendBulk(array $userIds, string $title, string $message, string $type = 'system'): void
    {
        foreach ($userIds as $userId) {
            $this->create($userId, $title, $message, $type);
        }
    }
}
