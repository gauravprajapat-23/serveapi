<?php

namespace App\Observers;

use App\Mail\PaymentReceiptMail;
use App\Models\NotificationSetting;
use App\Models\Payment;
use App\Services\SmsService;
use Illuminate\Support\Facades\Mail;

class PaymentObserver
{
    protected SmsService $smsService;

    public function __construct(SmsService $smsService)
    {
        $this->smsService = $smsService;
    }

    public function created(Payment $payment): void
    {
        if ($payment->payment_status === 'success') {
            $this->sendPaymentNotification($payment);
        }
    }

    public function updated(Payment $payment): void
    {
        $oldStatus = $payment->getOriginal('payment_status');
        $newStatus = $payment->payment_status;

        if ($oldStatus !== 'success' && $newStatus === 'success') {
            $this->sendPaymentNotification($payment);
        }

        // Handle refund notification
        if ($oldStatus !== 'refunded' && $newStatus === 'refunded') {
            $this->sendRefundNotification($payment);
        }
    }

    protected function sendPaymentNotification(Payment $payment): void
    {
        // Send email
        if (NotificationSetting::isEmailEnabled('payment_received')) {
            try {
                Mail::to($payment->booking->customer->email)
                    ->send(new PaymentReceiptMail($payment));
            } catch (\Exception $e) {
                \Log::error('Failed to send payment receipt email: ' . $e->getMessage());
            }
        }

        // Send SMS
        if (NotificationSetting::isSmsEnabled('payment_received')) {
            try {
                $phone = $payment->booking->customer->phone;
                $message = "Payment of ₹{$payment->amount} received for booking {$payment->booking->booking_number}. Transaction ID: {$payment->transaction_id}";
                $this->smsService->send($phone, $message);
            } catch (\Exception $e) {
                \Log::error('Failed to send payment receipt SMS: ' . $e->getMessage());
            }
        }
    }

    protected function sendRefundNotification(Payment $payment): void
    {
        // Send email
        if (NotificationSetting::isEmailEnabled('payment_refunded')) {
            try {
                // Reuse payment receipt mail with refund context
                Mail::to($payment->booking->customer->email)
                    ->send(new PaymentReceiptMail($payment));
            } catch (\Exception $e) {
                \Log::error('Failed to send refund notification email: ' . $e->getMessage());
            }
        }

        // Send SMS
        if (NotificationSetting::isSmsEnabled('payment_refunded')) {
            try {
                $phone = $payment->booking->customer->phone;
                $message = "Refund of ₹{$payment->amount} initiated for booking {$payment->booking->booking_number}. It may take 5-7 business days to reflect.";
                $this->smsService->send($phone, $message);
            } catch (\Exception $e) {
                \Log::error('Failed to send refund notification SMS: ' . $e->getMessage());
            }
        }
    }
}
