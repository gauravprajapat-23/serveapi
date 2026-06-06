<?php

namespace App\Mail;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BookingConfirmedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Booking $booking,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Booking Confirmed - {$this->booking->booking_number}",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.booking.confirmed',
            with: [
                'customerName' => $this->booking->customer->full_name,
                'bookingNumber' => $this->booking->booking_number,
                'bookingDate' => $this->booking->booking_date->format('d M Y'),
                'timeSlot' => $this->booking->booking_time_slot ?? 'Not specified',
                'address' => $this->booking->address->address_line1 . ', ' . $this->booking->address->city,
                'items' => $this->booking->items->map(fn($item) => [
                    'name' => $item->service->service_name,
                    'quantity' => $item->quantity,
                    'price' => number_format($item->total_price, 2),
                ]),
                'subtotal' => number_format($this->booking->subtotal, 2),
                'tax' => number_format($this->booking->tax_amount, 2),
                'total' => number_format($this->booking->total_amount, 2),
                'specialInstructions' => $this->booking->special_instructions,
            ],
        );
    }
}
