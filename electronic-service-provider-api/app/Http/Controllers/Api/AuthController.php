<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\WelcomeMail;
use App\Models\NotificationSetting;
use App\Models\User;
use App\Services\OtpService;
use App\Services\SmsService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    use ApiResponse;

    protected OtpService $otpService;

    public function __construct(OtpService $otpService)
    {
        $this->otpService = $otpService;
    }

    public function register(Request $request)
    {
        $request->validate([
            'full_name' => 'required|string|max:150',
            'email' => 'nullable|string|email|max:150|unique:users,email',
            'phone' => 'required|string|max:20|unique:users,phone',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = User::create([
            'full_name' => $request->full_name,
            'email' => $request->email,
            'phone' => $request->phone,
            'password_hash' => Hash::make($request->password),
            'role' => 'customer',
        ]);

        $token = $user->createToken('auth-token')->plainTextToken;

        try {
            Mail::to($user->email)->send(new WelcomeMail($user));
        } catch (\Exception $e) {
            \Log::error('Failed to send welcome email: ' . $e->getMessage());
        }

        return $this->sendResponse([
            'user' => [
                'id' => $user->id,
                'full_name' => $user->full_name,
                'email' => $user->email,
                'phone' => $user->phone,
                'role' => $user->role,
                'created_at' => $user->created_at,
                'updated_at' => $user->updated_at,
            ],
            'token' => $token,
        ], 'User registered successfully', 201);
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => 'nullable|string|email',
            'phone' => 'nullable|string|max:20',
            'password' => 'required|string',
        ]);

        if (!$request->filled('email') && !$request->filled('phone')) {
            throw ValidationException::withMessages([
                'login' => ['Either email or phone is required.'],
            ]);
        }

        $user = User::where('email', $request->email)
            ->orWhere('phone', $request->phone)
            ->first();

        if (!$user || !Hash::check($request->password, $user->password_hash)) {
            throw ValidationException::withMessages([
                'credentials' => ['The provided credentials are incorrect.'],
            ]);
        }

        if (!$user->is_active) {
            throw ValidationException::withMessages([
                'account' => ['Your account has been deactivated.'],
            ]);
        }

        $user->update(['last_login_at' => now()]);

        $user->tokens()->delete();
        $token = $user->createToken('auth-token')->plainTextToken;

        return $this->sendResponse([
            'user' => [
                'id' => $user->id,
                'full_name' => $user->full_name,
                'email' => $user->email,
                'phone' => $user->phone,
                'role' => $user->role,
                'profile_image' => $user->profile_image,
                'created_at' => $user->created_at,
                'updated_at' => $user->updated_at,
            ],
            'token' => $token,
        ], 'Login successful');
    }

    public function logout(Request $request)
    {
        Auth::user()->currentAccessToken()->delete();

        return $this->sendResponse(null, 'Logged out successfully');
    }

    public function deleteAccount(Request $request)
    {
        $user = Auth::user();

        if (!$user) {
            return $this->sendError('Unauthenticated.', 401);
        }

        $user->tokens()->delete();
        $user->delete();

        return $this->sendResponse(null, 'Account deleted successfully');
    }

    public function profile(Request $request)
    {
        $user = Auth::user();

        if (!$user) {
            return $this->sendError('Unauthenticated.', 401);
        }

        return $this->sendResponse([
            'id' => $user->id,
            'full_name' => $user->full_name,
            'email' => $user->email,
            'phone' => $user->phone,
            'role' => $user->role,
            'profile_image' => $user->profile_image,
            'is_active' => $user->is_active,
            'is_verified' => $user->is_verified,
            'created_at' => $user->created_at,
            'updated_at' => $user->updated_at,
        ], 'Profile retrieved successfully');
    }

    public function updateProfile(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'full_name' => 'sometimes|required|string|max:150',
            'email' => 'sometimes|required|string|email|max:150|unique:users,email,' . $user->id,
            'phone' => 'sometimes|required|string|max:20|unique:users,phone,' . $user->id,
            'profile_image' => 'sometimes|nullable|string|max:255',
            'password' => 'sometimes|string|min:8|confirmed',
        ]);

        $data = $request->only('full_name', 'email', 'phone', 'profile_image');

        if ($request->filled('password')) {
            $data['password_hash'] = Hash::make($request->password);
        }

        $user->update($data);

        return $this->sendResponse([
            'user' => [
                'id' => $user->id,
                'full_name' => $user->full_name,
                'email' => $user->email,
                'phone' => $user->phone,
                'role' => $user->role,
                'profile_image' => $user->profile_image,
                'updated_at' => $user->updated_at,
            ],
        ], 'Profile updated successfully');
    }

    public function sendOtp(Request $request)
    {
        $request->validate([
            'phone' => 'required|string|max:20',
        ]);

        $result = $this->otpService->sendOtp($request->phone);

        if ($result['success']) {
            return $this->sendResponse($result, $result['message'] ?? 'OTP sent successfully');
        }

        return $this->sendError($result['message'] ?? 'Failed to send OTP', 422);
    }

    public function verifyOtp(Request $request)
    {
        $request->validate([
            'phone' => 'required|string|max:20',
            'otp' => 'required|string|size:6',
        ]);

        $result = $this->otpService->verifyOtp($request->phone, $request->otp);

        if ($result['success']) {
            User::where('phone', $request->phone)->update(['is_verified' => true]);
            return $this->sendResponse($result, $result['message'] ?? 'OTP verified successfully');
        }

        return $this->sendError($result['message'] ?? 'OTP verification failed', 422);
    }

    public function sendSms(Request $request)
    {
        if (Auth::user()->role !== 'admin') {
            return $this->sendError('Forbidden', 403);
        }

        $request->validate([
            'phone' => 'required|string|max:20',
            'message' => 'required|string|max:500',
        ]);

        $smsService = app(SmsService::class);
        $sent = $smsService->send($request->phone, $request->message);

        if ($sent) {
            return $this->sendResponse(null, 'SMS sent successfully');
        }

        return $this->sendError('Failed to send SMS', 500);
    }
}
