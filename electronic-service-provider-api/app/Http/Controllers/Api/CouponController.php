<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\Booking;
use App\Models\BookingCoupon;
use App\Services\ActivityLogService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class CouponController extends Controller
{
    use ApiResponse;

    public function index(Request $request)
    {
        if ($request->user()->role !== 'admin') {
            return $this->sendError('Unauthorized', 403);
        }

        $coupons = Coupon::orderByDesc('created_at')->get();

        return $this->sendResponse($coupons, 'Coupons retrieved successfully');
    }

    public function show(Request $request, string $id)
    {
        if ($request->user()->role !== 'admin') {
            return $this->sendError('Unauthorized', 403);
        }

        $coupon = Coupon::find($id);

        if (!$coupon) {
            return $this->sendError('Coupon not found', 404);
        }

        return $this->sendResponse($coupon, 'Coupon retrieved successfully');
    }

    public function store(Request $request)
    {
        if ($request->user()->role !== 'admin') {
            return $this->sendError('Unauthorized', 403);
        }

        $request->validate([
            'code' => 'required|string|max:50|unique:coupons,code',
            'description' => 'sometimes|nullable|string',
            'discount_type' => 'required|in:percentage,fixed',
            'discount_value' => 'required|numeric|min:0',
            'minimum_order_amount' => 'sometimes|numeric|min:0',
            'max_discount_amount' => 'sometimes|nullable|numeric|min:0',
            'usage_limit' => 'sometimes|nullable|integer|min:1',
            'starts_at' => 'sometimes|nullable|date',
            'expires_at' => 'sometimes|nullable|date|after:starts_at',
            'is_active' => 'sometimes|boolean',
        ]);

        $coupon = Coupon::create([
            'code' => strtoupper($request->code),
            'description' => $request->description,
            'discount_type' => $request->discount_type,
            'discount_value' => $request->discount_value,
            'minimum_order_amount' => $request->minimum_order_amount ?? 0,
            'max_discount_amount' => $request->max_discount_amount,
            'usage_limit' => $request->usage_limit,
            'starts_at' => $request->starts_at,
            'expires_at' => $request->expires_at,
            'is_active' => $request->boolean('is_active', true),
        ]);

        app(ActivityLogService::class)->log(
            adminId: $request->user()->id,
            action: 'created',
            moduleName: 'coupons',
            recordId: $coupon->id,
            description: "Created coupon {$coupon->code}",
            ipAddress: $request->ip()
        );

        return $this->sendResponse($coupon, 'Coupon created successfully', 201);
    }

    public function update(Request $request, string $id)
    {
        if ($request->user()->role !== 'admin') {
            return $this->sendError('Unauthorized', 403);
        }

        $coupon = Coupon::find($id);

        if (!$coupon) {
            return $this->sendError('Coupon not found', 404);
        }

        $request->validate([
            'code' => 'sometimes|required|string|max:50|unique:coupons,code,' . $id,
            'description' => 'sometimes|nullable|string',
            'discount_type' => 'sometimes|in:percentage,fixed',
            'discount_value' => 'sometimes|numeric|min:0',
            'minimum_order_amount' => 'sometimes|numeric|min:0',
            'max_discount_amount' => 'sometimes|nullable|numeric|min:0',
            'usage_limit' => 'sometimes|nullable|integer|min:1',
            'starts_at' => 'sometimes|nullable|date',
            'expires_at' => 'sometimes|nullable|date',
            'is_active' => 'sometimes|boolean',
        ]);

        $data = $request->only([
            'description', 'discount_type', 'discount_value', 'minimum_order_amount',
            'max_discount_amount', 'usage_limit', 'starts_at', 'expires_at', 'is_active',
        ]);

        if ($request->filled('code')) {
            $data['code'] = strtoupper($request->code);
        }

        $coupon->update($data);

        app(ActivityLogService::class)->log(
            adminId: $request->user()->id,
            action: 'updated',
            moduleName: 'coupons',
            recordId: $coupon->id,
            description: "Updated coupon {$coupon->code}",
            ipAddress: $request->ip()
        );

        return $this->sendResponse($coupon->fresh(), 'Coupon updated successfully');
    }

    public function destroy(Request $request, string $id)
    {
        if ($request->user()->role !== 'admin') {
            return $this->sendError('Unauthorized', 403);
        }

        $coupon = Coupon::find($id);

        if (!$coupon) {
            return $this->sendError('Coupon not found', 404);
        }

        $couponCode = $coupon->code;
        $coupon->delete();

        app(ActivityLogService::class)->log(
            adminId: $request->user()->id,
            action: 'deleted',
            moduleName: 'coupons',
            recordId: $id,
            description: "Deleted coupon {$couponCode}",
            ipAddress: $request->ip()
        );

        return $this->sendResponse(null, 'Coupon deleted successfully');
    }

    public function apply(Request $request)
    {
        $request->validate([
            'code' => 'required|string|max:50',
            'booking_id' => 'sometimes|exists:bookings,id',
            'booking_amount' => 'sometimes|numeric|min:0',
        ]);

        if (!$request->filled('booking_id') && !$request->filled('booking_amount')) {
            return $this->sendError('Either booking_id or booking_amount is required', 422);
        }

        $coupon = Coupon::where('code', strtoupper($request->code))
            ->where('is_active', true)
            ->first();

        if (!$coupon) {
            return $this->sendError('Invalid coupon code', 422);
        }

        $now = now();

        if ($coupon->starts_at && $now->lt($coupon->starts_at)) {
            return $this->sendError('Coupon is not yet active', 422);
        }

        if ($coupon->expires_at && $now->gt($coupon->expires_at)) {
            return $this->sendError('Coupon has expired', 422);
        }

        if ($coupon->usage_limit && $coupon->used_count >= $coupon->usage_limit) {
            return $this->sendError('Coupon usage limit reached', 422);
        }

        if ($request->filled('booking_id')) {
            $booking = Booking::find($request->booking_id);
            $subtotal = $booking->subtotal;

            $alreadyUsed = BookingCoupon::where('booking_id', $request->booking_id)
                ->where('coupon_id', $coupon->id)
                ->exists();

            if ($alreadyUsed) {
                return $this->sendError('Coupon already applied to this booking', 422);
            }
        } else {
            $subtotal = $request->booking_amount;
        }

        if ($subtotal < $coupon->minimum_order_amount) {
            return $this->sendError("Minimum order amount of {$coupon->minimum_order_amount} required", 422);
        }

        if ($coupon->discount_type === 'percentage') {
            $discountAmount = ($subtotal * $coupon->discount_value) / 100;
            if ($coupon->max_discount_amount && $discountAmount > $coupon->max_discount_amount) {
                $discountAmount = $coupon->max_discount_amount;
            }
        } else {
            $discountAmount = min($coupon->discount_value, $subtotal);
        }

        $discountAmount = round($discountAmount, 2);

        return $this->sendResponse([
            'coupon_id' => $coupon->id,
            'code' => $coupon->code,
            'discount_type' => $coupon->discount_type,
            'discount_value' => $coupon->discount_value,
            'discount_amount' => $discountAmount,
            'subtotal' => $subtotal,
            'total_after_discount' => round($subtotal - $discountAmount, 2),
        ], 'Coupon applied successfully');
    }
}
