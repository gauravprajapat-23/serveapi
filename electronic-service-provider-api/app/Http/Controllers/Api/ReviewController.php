<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Models\Booking;
use App\Models\Technician;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    use ApiResponse;

    public function store(Request $request)
    {
        $request->validate([
            'booking_id' => 'required|exists:bookings,id',
            'technician_id' => 'sometimes|nullable|exists:technicians,id',
            'rating' => 'required|integer|between:1,5',
            'review' => 'sometimes|nullable|string',
        ]);

        $booking = Booking::find($request->booking_id);

        if ($booking->customer_id !== $request->user()->id) {
            return $this->sendError('You can only review your own bookings', 403);
        }

        if ($booking->booking_status !== 'completed') {
            return $this->sendError('Reviews can only be submitted for completed bookings', 422);
        }

        $existingReview = Review::where('booking_id', $request->booking_id)->first();

        if ($existingReview) {
            return $this->sendError('A review already exists for this booking', 422);
        }

        $review = Review::create([
            'booking_id' => $request->booking_id,
            'customer_id' => $request->user()->id,
            'technician_id' => $request->technician_id,
            'rating' => $request->rating,
            'review' => $request->review,
            'created_at' => now(),
        ]);

        if ($request->filled('technician_id')) {
            $technician = Technician::find($request->technician_id);
            if ($technician) {
                $avgRating = Review::where('technician_id', $technician->id)->avg('rating');
                $technician->update(['rating' => round($avgRating, 2)]);
            }
        }

        return $this->sendResponse($review->load(['customer', 'technician.user']), 'Review submitted successfully', 201);
    }

    public function index(Request $request)
    {
        $query = Review::with(['customer', 'technician.user', 'booking']);

        // Filter by service (via booking items)
        if ($request->filled('service_id')) {
            $query->whereHas('booking.items', function ($q) use ($request) {
                $q->where('service_id', $request->service_id);
            });
        }

        // Filter by technician
        if ($request->filled('technician_id')) {
            $query->where('technician_id', $request->technician_id);
        }

        // Filter by rating
        if ($request->filled('rating')) {
            $query->where('rating', $request->rating);
        }

        // Filter by minimum rating
        if ($request->filled('min_rating')) {
            $query->where('rating', '>=', $request->min_rating);
        }

        // Filter by customer
        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->customer_id);
        }

        // Sort
        $sortBy = $request->get('sort_by', 'created_at');
        $sortDir = $request->get('sort_dir', 'desc');

        $allowedSorts = ['rating', 'created_at'];
        if (in_array($sortBy, $allowedSorts)) {
            $query->orderBy($sortBy, $sortDir === 'asc' ? 'asc' : 'desc');
        } else {
            $query->orderBy('created_at', 'desc');
        }

        $reviews = $query->paginate($request->get('per_page', 15));

        return $this->sendPaginated($reviews, 'Reviews retrieved successfully');
    }

    public function show(Request $request, string $id)
    {
        $review = Review::with(['customer', 'technician.user', 'booking'])
            ->where('id', $id)
            ->first();

        if (!$review) {
            return $this->sendError('Review not found', 404);
        }

        return $this->sendResponse($review, 'Review retrieved successfully');
    }
}
