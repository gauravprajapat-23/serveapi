<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\AddressController;
use App\Http\Controllers\Api\ServiceCategoryController;
use App\Http\Controllers\Api\ServiceController;
use App\Http\Controllers\Api\TechnicianController;
use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\CouponController;
use App\Http\Controllers\Api\ReviewController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\InvoiceController;
use App\Http\Controllers\Api\FavoriteServiceController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\UploadController;
use App\Http\Controllers\Api\NotificationSettingController;
use App\Http\Controllers\Api\ActivityLogController;
use App\Http\Controllers\Api\RazorpayController;
use App\Http\Controllers\Api\ForgotPasswordController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// ─── Public Routes ───────────────────────────────────────
Route::middleware('throttle:api-public')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/send-otp', [AuthController::class, 'sendOtp']);
    Route::post('/verify-otp', [AuthController::class, 'verifyOtp']);
    Route::post('/bookings/guest', [BookingController::class, 'guestBooking']);
    Route::post('/bookings/track', [BookingController::class, 'track']);
    Route::post('/forgot-password', [ForgotPasswordController::class, 'sendResetLink']);
    Route::post('/reset-password', [ForgotPasswordController::class, 'reset']);

    // Razorpay (order creation must be public for guest bookings)
    Route::post('/razorpay/order', [RazorpayController::class, 'createOrder']);

    // Coupon validation (public for guest checkout)
    Route::post('/coupons/apply', [CouponController::class, 'apply']);

    // Public read-only resources (landing page, catalog)
    Route::get('/services', [ServiceController::class, 'index']);
    Route::get('/services/featured', [ServiceController::class, 'featured']);
    Route::get('/services/{id}', [ServiceController::class, 'show']);
    Route::get('/service-categories', [ServiceCategoryController::class, 'index']);
    Route::get('/service-categories/{id}', [ServiceCategoryController::class, 'show']);
    Route::get('/reviews', [ReviewController::class, 'index']);
    Route::get('/technicians', [TechnicianController::class, 'index']);
    Route::get('/technicians/{id}', [TechnicianController::class, 'show']);
});

// ─── Protected Routes ────────────────────────────────────
Route::middleware(['auth:sanctum', 'throttle:api-authenticated'])->group(function () {

    // Auth
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/profile', [AuthController::class, 'profile']);
    Route::put('/profile', [AuthController::class, 'updateProfile']);
    Route::delete('/profile', [AuthController::class, 'deleteAccount']);

    // Users (admin)
    Route::get('/users', [UserController::class, 'index']);
    Route::get('/users/{id}', [UserController::class, 'show']);
    Route::put('/users/{id}', [UserController::class, 'update']);
    Route::delete('/users/{id}', [UserController::class, 'destroy']);

    // Addresses
    Route::apiResource('addresses', AddressController::class);

    // Service Categories (write only, reads are public)
    Route::post('/service-categories', [ServiceCategoryController::class, 'store']);
    Route::put('/service-categories/{id}', [ServiceCategoryController::class, 'update']);
    Route::delete('/service-categories/{id}', [ServiceCategoryController::class, 'destroy']);

    // Services (write only, reads are public)
    Route::post('/services', [ServiceController::class, 'store']);
    Route::put('/services/{id}', [ServiceController::class, 'update']);
    Route::delete('/services/{id}', [ServiceController::class, 'destroy']);

    // Technicians (write only, reads are public)
    Route::post('/technicians', [TechnicianController::class, 'store']);
    Route::put('/technicians/{id}', [TechnicianController::class, 'update']);
    Route::delete('/technicians/{id}', [TechnicianController::class, 'destroy']);
    Route::put('/technicians/profile', [TechnicianController::class, 'updateProfile']);

    // Bookings
    Route::get('/bookings', [BookingController::class, 'index']);
    Route::post('/bookings', [BookingController::class, 'store']);
    Route::get('/bookings/{id}', [BookingController::class, 'show']);
    Route::put('/bookings/{id}/status', [BookingController::class, 'updateStatus']);
    Route::post('/bookings/{id}/assign-technician', [BookingController::class, 'assignTechnician']);
    Route::post('/bookings/{id}/cancel', [BookingController::class, 'cancel']);

    // Payments
    Route::get('/bookings/{bookingId}/payments', [PaymentController::class, 'index']);
    Route::post('/bookings/{bookingId}/payments', [PaymentController::class, 'store']);
    Route::get('/payments/{id}', [PaymentController::class, 'show']);

    // Razorpay (verification must be authenticated)
    Route::post('/razorpay/verify', [RazorpayController::class, 'verifyPayment']);

    // Coupons
    Route::get('/coupons', [CouponController::class, 'index']);
    Route::get('/coupons/{id}', [CouponController::class, 'show']);
    Route::post('/coupons', [CouponController::class, 'store']);
    Route::put('/coupons/{id}', [CouponController::class, 'update']);
    Route::delete('/coupons/{id}', [CouponController::class, 'destroy']);

    // Reviews (write only, reads are public)
    Route::post('/reviews', [ReviewController::class, 'store']);
    Route::get('/reviews/{id}', [ReviewController::class, 'show']);

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::put('/notifications/{id}/read', [NotificationController::class, 'markRead']);
    Route::put('/notifications/read-all', [NotificationController::class, 'markAllRead']);
    Route::delete('/notifications/{id}', [NotificationController::class, 'destroy']);

    // Invoices
    Route::get('/invoices/{id}', [InvoiceController::class, 'show']);
    Route::post('/bookings/{bookingId}/invoice', [InvoiceController::class, 'generate']);

    // Favorites
    Route::get('/favorites', [FavoriteServiceController::class, 'index']);
    Route::post('/favorites/{serviceId}/toggle', [FavoriteServiceController::class, 'toggle']);
    Route::get('/favorites/{serviceId}/check', [FavoriteServiceController::class, 'check']);

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index']);

    // File Uploads
    Route::post('/upload/profile-image', [UploadController::class, 'uploadProfileImage']);
    Route::post('/upload/service-image/{serviceId}', [UploadController::class, 'uploadServiceImage']);
    Route::post('/upload/technician-doc/{technicianId}', [UploadController::class, 'uploadTechnicianDocument']);
    Route::delete('/upload/{type}/{id}', [UploadController::class, 'destroy']);

    // SMS (Admin)
    Route::post('/send-sms', [AuthController::class, 'sendSms']);

    // Notification Settings (any authenticated user)
    Route::get('/notification-settings', [NotificationSettingController::class, 'index']);
    Route::put('/notification-settings/{id}', [NotificationSettingController::class, 'update']);
    Route::put('/notification-settings-bulk', [NotificationSettingController::class, 'bulkUpdate']);
    Route::get('/notification-settings/{key}', [NotificationSettingController::class, 'getByKey']);

    // ─── Admin Routes (with admin check + activity logging) ──
    Route::middleware('admin')->middleware('log.activity')->group(function () {

        // Activity Logs (Admin)
        Route::get('/activity-logs', [ActivityLogController::class, 'index']);
        Route::get('/activity-logs/{id}', [ActivityLogController::class, 'show']);
        Route::get('/activity-logs/module/{module}', [ActivityLogController::class, 'getByModule']);
    });
});
