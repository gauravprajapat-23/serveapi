<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Payment;
use App\Services\ActivityLogService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Razorpay\Api\Api as RazorpayApi;
use Razorpay\Api\Errors\SignatureVerificationError;

class RazorpayController extends Controller
{
    use ApiResponse;

    protected RazorpayApi $razorpay;

    public function __construct()
    {
        $this->razorpay = new RazorpayApi(
            config('services.razorpay.key_id'),
            config('services.razorpay.key_secret')
        );
    }

    public function createOrder(Request $request)
    {
        $request->validate([
            'amount' => 'required|numeric|min:1',
            'booking_id' => 'sometimes|nullable',
        ]);

        $amountInPaise = (int) round($request->amount * 100);

        try {
            $order = $this->razorpay->order->create([
                'receipt' => 'booking_' . ($request->booking_id ?? 'guest_' . uniqid()),
                'amount' => $amountInPaise,
                'currency' => config('services.razorpay.currency', 'INR'),
                'payment_capture' => 1,
            ]);

            return $this->sendResponse([
                'order_id' => $order->id,
                'amount' => $order->amount,
                'currency' => $order->currency,
            ], 'Razorpay order created successfully', 201);
        } catch (\Exception $e) {
            \Log::error('Razorpay order creation failed: ' . $e->getMessage());
            return $this->sendError('Failed to create payment order. Please try again.', 500);
        }
    }

    public function verifyPayment(Request $request)
    {
        $request->validate([
            'razorpay_order_id' => 'required|string',
            'razorpay_payment_id' => 'required|string',
            'razorpay_signature' => 'required|string',
            'booking_id' => 'required',
        ]);

        $attributes = [
            'razorpay_order_id' => $request->razorpay_order_id,
            'razorpay_payment_id' => $request->razorpay_payment_id,
            'razorpay_signature' => $request->razorpay_signature,
        ];

        try {
            $this->razorpay->utility->verifyPaymentSignature($attributes);
        } catch (SignatureVerificationError $e) {
            \Log::warning('Razorpay signature verification failed: ' . $e->getMessage());
            return $this->sendError('Payment verification failed. The payment may not have been processed correctly.', 400);
        }

        try {
            $payment = $this->razorpay->payment->fetch($request->razorpay_payment_id);
            $paymentAmount = $payment->amount / 100;
            $paymentStatus = $payment->status === 'captured' ? 'success' : 'pending';
        } catch (\Exception $e) {
            $paymentAmount = $request->amount ?? 0;
            $paymentStatus = 'success';
        }

        $booking = Booking::find($request->booking_id);
        if (!$booking) {
            return $this->sendError('Booking not found', 404);
        }

        $existingPayment = Payment::where('booking_id', $booking->id)
            ->where('transaction_id', $request->razorpay_payment_id)
            ->first();

        if ($existingPayment) {
            return $this->sendResponse([
                'verified' => true,
                'payment' => $existingPayment,
            ], 'Payment already recorded');
        }

        $record = Payment::create([
            'booking_id' => $booking->id,
            'payment_method' => 'card',
            'transaction_id' => $request->razorpay_payment_id,
            'gateway_name' => 'razorpay',
            'amount' => $paymentAmount ?: $booking->total_amount,
            'payment_status' => $paymentStatus,
            'paid_at' => $paymentStatus === 'success' ? now() : null,
            'created_at' => now(),
        ]);

        if ($paymentStatus === 'success') {
            $paidTotal = Payment::where('booking_id', $booking->id)
                ->where('payment_status', 'success')
                ->sum('amount');

            if ($paidTotal >= $booking->total_amount) {
                $booking->update(['payment_status' => 'paid']);
            }
        }

        $user = $request->user();
        if ($user && $user->role === 'admin') {
            app(ActivityLogService::class)->log(
                adminId: $user->id,
                action: 'created',
                moduleName: 'payments',
                recordId: $record->id,
                description: "Razorpay payment of {$record->amount} for booking {$booking->booking_number}",
                ipAddress: $request->ip()
            );
        }

        return $this->sendResponse([
            'verified' => true,
            'payment' => $record,
        ], 'Payment verified and recorded successfully');
    }
}
