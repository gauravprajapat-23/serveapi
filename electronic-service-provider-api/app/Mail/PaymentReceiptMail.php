<?php

namespace App\Mail;

use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PaymentReceiptMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Payment $payment,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Payment Receipt - {$this->payment->booking->booking_number}",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.payment.receipt',
            with: [
                'customerName' => $this->payment->booking->customer->full_name,
                'bookingNumber' => $this->payment->booking->booking_number,
                'amount' => number_format($this->payment->amount, 2),
                'paymentMethod' => ucfirst(str_replace('_', ' ', $this->payment->payment_method)),
                'transactionId' => $this->payment->transaction_id,
                'gatewayName' => $this->payment->gateway_name,
                'paidAt' => $this->payment->paid_at?->format('d M Y, h:i A'),
            ],
        );
    }
}
