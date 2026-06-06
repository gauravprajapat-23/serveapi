<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SmsService
{
    protected string $provider;
    protected string $apiKey;
    protected string $senderId;
    protected string $baseUrl;

    public function __construct()
    {
        $this->provider = config('services.sms.provider', 'msg91');
        $this->apiKey = config('services.sms.api_key', '');
        $this->senderId = config('services.sms.sender_id', '');
        $this->baseUrl = config('services.sms.base_url', '');
    }

    /**
     * Send SMS to a phone number.
     */
    public function send(string $phone, string $message): bool
    {
        try {
            $phone = $this->formatPhone($phone);

            return match ($this->provider) {
                'msg91' => $this->sendViaMsg91($phone, $message),
                'twilio' => $this->sendViaTwilio($phone, $message),
                'log' => $this->sendViaLog($phone, $message),
                default => false,
            };
        } catch (\Exception $e) {
            Log::error('SMS sending failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Send OTP via SMS.
     */
    public function sendOtp(string $phone, string $otp): bool
    {
        $message = "Your verification code is: {$otp}. Valid for 10 minutes. Do not share this code with anyone.";
        return $this->send($phone, $message);
    }

    /**
     * Send booking alert via SMS.
     */
    public function sendBookingAlert(string $phone, string $bookingNumber, string $status): bool
    {
        $message = "Your booking {$bookingNumber} has been {$status}. Check your email for details.";
        return $this->send($phone, $message);
    }

    /**
     * Send via MSG91.
     */
    protected function sendViaMsg91(string $phone, string $message): bool
    {
        $response = Http::withHeaders([
            'authkey' => $this->apiKey,
            'Content-Type' => 'application/json',
        ])->post('https://api.msg91.com/api/v5/otp', [
            'mobile' => $phone,
            'message' => $message,
            'sender' => $this->senderId,
            'route' => '4',
        ]);

        return $response->successful();
    }

    /**
     * Send via Twilio.
     */
    protected function sendViaTwilio(string $phone, string $message): bool
    {
        $accountSid = config('services.sms.twilio_sid', '');
        $authToken = config('services.sms.twilio_token', '');
        $fromNumber = config('services.sms.twilio_from', '');

        $response = Http::withBasicAuth($accountSid, $authToken)
            ->post("https://api.twilio.com/2010-04-01/Accounts/{$accountSid}/Messages.json", [
                'To' => $phone,
                'From' => $fromNumber,
                'Body' => $message,
            ]);

        return $response->successful();
    }

    /**
     * Log SMS for testing.
     */
    protected function sendViaLog(string $phone, string $message): bool
    {
        Log::info('SMS Sent', [
            'to' => $phone,
            'message' => $message,
            'provider' => 'log',
        ]);

        return true;
    }

    /**
     * Format phone number to international format.
     */
    protected function formatPhone(string $phone): string
    {
        $phone = preg_replace('/[^0-9]/', '', $phone);

        // If starts with 0, remove it
        if (str_starts_with($phone, '0')) {
            $phone = substr($phone, 1);
        }

        // If doesn't start with country code, add +91 for India
        if (!str_starts_with($phone, '91') && strlen($phone) === 10) {
            $phone = '91' . $phone;
        }

        return '+' . $phone;
    }
}
