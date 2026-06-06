<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\ForgotPasswordMail;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class ForgotPasswordController extends Controller
{
    use ApiResponse;

    public function sendResetLink(Request $request)
    {
        $request->validate([
            'email' => 'required|email|max:150',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return $this->sendResponse(null, 'If an account exists with that email, a password reset link has been sent.');
        }

        $token = Str::random(64);

        \DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            [
                'token' => Hash::make($token),
                'created_at' => now(),
            ]
        );

        $resetUrl = config('app.frontend_url', 'http://localhost:3000') . '/reset-password?token=' . $token . '&email=' . urlencode($user->email);

        try {
            Mail::to($user->email)->send(new ForgotPasswordMail(
                name: $user->full_name,
                resetUrl: $resetUrl,
            ));
        } catch (\Exception $e) {
            \Log::error('Failed to send password reset email: ' . $e->getMessage());
        }

        return $this->sendResponse(null, 'If an account exists with that email, a password reset link has been sent.');
    }

    public function reset(Request $request)
    {
        $request->validate([
            'email' => 'required|email|max:150',
            'token' => 'required|string',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $resetRecord = \DB::table('password_reset_tokens')
            ->where('email', $request->email)
            ->first();

        if (!$resetRecord || !Hash::check($request->token, $resetRecord->token)) {
            return $this->sendError('Invalid or expired reset token.', 400);
        }

        $createdAt = new \Carbon\Carbon($resetRecord->created_at);
        if ($createdAt->diffInMinutes(now()) > 60) {
            \DB::table('password_reset_tokens')->where('email', $request->email)->delete();
            return $this->sendError('Reset token has expired. Please request a new one.', 400);
        }

        $user = User::where('email', $request->email)->first();
        if (!$user) {
            return $this->sendError('User not found.', 404);
        }

        $user->update(['password_hash' => Hash::make($request->password)]);
        \DB::table('password_reset_tokens')->where('email', $request->email)->delete();

        return $this->sendResponse(null, 'Password has been reset successfully. You can now log in with your new password.');
    }
}
