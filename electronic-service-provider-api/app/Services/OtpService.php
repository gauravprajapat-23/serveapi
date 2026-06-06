<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class OtpService
{
    protected SmsService $smsService;
    protected int $otpLength = 6;
    protected int $expiryMinutes = 10;
    protected int $maxAttempts = 3;

    public function __construct(SmsService $smsService)
    {
        $this->smsService = $smsService;
    }

    /**
     * Generate and send OTP to phone number.
     */
    public function sendOtp(string $phone): array
    {
        $otp = $this->generateOtp();
        $cacheKey = $this->getCacheKey($phone);

        // Store OTP in cache
        Cache::put($cacheKey, [
            'otp' => $otp,
            'attempts' => 0,
            'created_at' => now()->timestamp,
        ], $this->expiryMinutes * 60);

        // Send OTP via SMS
        $sent = $this->smsService->sendOtp($phone, $otp);

        if ($sent) {
            return [
                'success' => true,
                'message' => 'OTP sent successfully',
                'expires_in' => $this->expiryMinutes * 60,
            ];
        }

        return [
            'success' => false,
            'message' => 'Failed to send OTP. Please try again.',
        ];
    }

    /**
     * Verify OTP.
     */
    public function verifyOtp(string $phone, string $otp): array
    {
        $cacheKey = $this->getCacheKey($phone);
        $stored = Cache::get($cacheKey);

        if (!$stored) {
            return [
                'success' => false,
                'message' => 'OTP has expired. Please request a new one.',
            ];
        }

        // Check max attempts
        if ($stored['attempts'] >= $this->maxAttempts) {
            Cache::forget($cacheKey);
            return [
                'success' => false,
                'message' => 'Maximum verification attempts exceeded. Please request a new OTP.',
            ];
        }

        // Increment attempts
        $stored['attempts']++;
        Cache::put($cacheKey, $stored, $this->expiryMinutes * 60);

        // Verify OTP
        if ($stored['otp'] === $otp) {
            Cache::forget($cacheKey);
            return [
                'success' => true,
                'message' => 'Phone verified successfully',
            ];
        }

        return [
            'success' => false,
            'message' => 'Invalid OTP. ' . ($this->maxAttempts - $stored['attempts']) . ' attempts remaining.',
        ];
    }

    /**
     * Generate random OTP.
     */
    protected function generateOtp(): string
    {
        $otp = '';
        for ($i = 0; $i < $this->otpLength; $i++) {
            $otp .= rand(0, 9);
        }
        return $otp;
    }

    /**
     * Get cache key for phone.
     */
    protected function getCacheKey(string $phone): string
    {
        return 'otp_' . preg_replace('/[^0-9]/', '', $phone);
    }
}
