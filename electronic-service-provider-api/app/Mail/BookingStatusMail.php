<?php

namespace App\Mail;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BookingStatusMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Booking $booking,
        public string $oldStatus,
        public string $newStatus,
    ) {}

    public function envelope(): Envelope
    {
        $statusLabels = [
            'confirmed' => 'Confirmed',
            'technician_assigned' => 'Technician Assigned',
            'in_progress' => 'In Progress',
            'completed' => 'Completed',
            'cancelled' => 'Cancelled',
        ];

        $label = $statusLabels[$this->newStatus] ?? $this->newStatus;

        return new Envelope(
            subject: "Booking {$label} - {$this->booking->booking_number}",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.booking.status',
            with: [
                'customerName' => $this->booking->customer->full_name,
                'bookingNumber' => $this->booking->booking_number,
                'bookingDate' => $this->booking->booking_date->format('d M Y'),
                'oldStatus' => $this->oldStatus,
                'newStatus' => $this->newStatus,
                'total' => number_format($this->booking->total_amount, 2),
                'cancelledReason' => $this->booking->cancelled_reason,
            ],
        );
    }
}
