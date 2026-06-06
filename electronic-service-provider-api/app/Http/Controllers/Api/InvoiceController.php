<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Booking;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    use ApiResponse;

    public function show(Request $request, string $bookingId)
    {
        $booking = Booking::with(['customer', 'address', 'items.service', 'payments'])
            ->where('id', $bookingId)
            ->first();

        if (!$booking) {
            return $this->sendError('Booking not found', 404);
        }

        $user = $request->user();

        if ($user->role === 'customer' && $booking->customer_id !== $user->id) {
            return $this->sendError('Forbidden', 403);
        }

        $invoice = Invoice::where('booking_id', $bookingId)->first();

        if (!$invoice) {
            return $this->sendError('Invoice not found for this booking', 404);
        }

        return $this->sendResponse([
            'invoice' => $invoice,
            'booking' => $booking,
        ], 'Invoice retrieved successfully');
    }

    public function generate(Request $request, string $bookingId)
    {
        $user = $request->user();

        if ($user->role !== 'admin') {
            return $this->sendError('Unauthorized', 403);
        }

        $booking = Booking::with(['customer', 'address', 'items.service', 'payments'])
            ->where('id', $bookingId)
            ->first();

        if (!$booking) {
            return $this->sendError('Booking not found', 404);
        }

        if ($booking->booking_status !== 'completed') {
            return $this->sendError('Invoice can only be generated for completed bookings', 422);
        }

        $existingInvoice = Invoice::where('booking_id', $bookingId)->first();

        if ($existingInvoice) {
            return $this->sendResponse($existingInvoice, 'Invoice already exists for this booking');
        }

        $invoice = Invoice::create([
            'booking_id' => $bookingId,
            'invoice_number' => 'INV-' . time(),
            'generated_at' => now(),
        ]);

        return $this->sendResponse([
            'invoice' => $invoice,
            'booking' => $booking,
        ], 'Invoice generated successfully', 201);
    }
}
