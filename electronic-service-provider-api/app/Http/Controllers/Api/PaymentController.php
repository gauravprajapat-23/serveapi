<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Booking;
use App\Services\ActivityLogService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    use ApiResponse;

    public function store(Request $request, string $bookingId)
    {
        $request->validate([
            'payment_method' => 'required|in:cash,upi,card,net_banking,wallet',
            'transaction_id' => 'sometimes|nullable|string|max:255',
            'gateway_name' => 'sometimes|nullable|string|max:100',
            'amount' => 'required|numeric|min:0',
            'payment_status' => 'sometimes|in:pending,success,failed,refunded',
        ]);

        $booking = Booking::find($bookingId);

        if (!$booking) {
            return $this->sendError('Booking not found', 404);
        }

        if ($request->user()->role === 'customer' && $booking->customer_id !== $request->user()->id) {
            return $this->sendError('Forbidden', 403);
        }

        $payment = Payment::create([
            'booking_id' => $bookingId,
            'payment_method' => $request->payment_method,
            'transaction_id' => $request->transaction_id,
            'gateway_name' => $request->gateway_name,
            'amount' => $request->amount,
            'payment_status' => $request->payment_status ?? 'pending',
            'paid_at' => $request->payment_status === 'success' ? now() : null,
            'created_at' => now(),
        ]);

        if ($request->payment_status === 'success') {
            $paidTotal = Payment::where('booking_id', $bookingId)
                ->where('payment_status', 'success')
                ->sum('amount');

            if ($paidTotal >= $booking->total_amount) {
                $booking->update(['payment_status' => 'paid']);
            }
        }

        if ($request->user()->role === 'admin') {
            app(ActivityLogService::class)->log(
                adminId: $request->user()->id,
                action: 'created',
                moduleName: 'payments',
                recordId: $payment->id,
                description: "Recorded payment of {$payment->amount} for booking {$booking->booking_number}",
                ipAddress: $request->ip()
            );
        }

        return $this->sendResponse($payment, 'Payment recorded successfully', 201);
    }

    public function index(Request $request, string $bookingId)
    {
        $booking = Booking::find($bookingId);

        if (!$booking) {
            return $this->sendError('Booking not found', 404);
        }

        $user = $request->user();

        if ($user->role === 'customer' && $booking->customer_id !== $user->id) {
            return $this->sendError('Forbidden', 403);
        }

        $payments = Payment::where('booking_id', $bookingId)
            ->orderByDesc('created_at')
            ->get();

        return $this->sendResponse($payments, 'Payments retrieved successfully');
    }

    public function show(Request $request, string $id)
    {
        $payment = Payment::with('booking')->where('id', $id)->first();

        if (!$payment) {
            return $this->sendError('Payment not found', 404);
        }

        $user = $request->user();

        if ($user->role === 'customer' && $payment->booking->customer_id !== $user->id) {
            return $this->sendError('Forbidden', 403);
        }

        return $this->sendResponse($payment, 'Payment retrieved successfully');
    }
}
