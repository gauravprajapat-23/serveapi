<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\Review;
use App\Models\Service;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Response;

class ExportService
{
    public function exportUsers(array $filters = [])
    {
        $query = User::select([
            'id',
            'full_name',
            'email',
            'phone',
            'role',
            'is_active',
            'created_at',
        ]);

        if (!empty($filters['role'])) {
            $query->where('role', $filters['role']);
        }

        if (isset($filters['is_active'])) {
            $query->where('is_active', $filters['is_active']);
        }

        if (!empty($filters['date_from'])) {
            $query->where('created_at', '>=', Carbon::parse($filters['date_from'])->startOfDay());
        }

        if (!empty($filters['date_to'])) {
            $query->where('created_at', '<=', Carbon::parse($filters['date_to'])->endOfDay());
        }

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $users = $query->orderBy('id', 'desc')->get();

        if ($users->isEmpty()) {
            return $this->emptyCsvResponse('users');
        }

        $headers = ['ID', 'Name', 'Email', 'Phone', 'Role', 'Active', 'Created At'];

        $rows = $users->map(function ($user) {
            return [
                $user->id,
                $user->full_name,
                $user->email,
                $user->phone,
                $user->role,
                $user->is_active ? 'Yes' : 'No',
                $user->created_at->format('Y-m-d H:i:s'),
            ];
        });

        return $this->buildCsvResponse('users', $headers, $rows);
    }

    public function exportBookings(array $filters = [])
    {
        $query = Booking::select([
            'id',
            'booking_number',
            'customer_id',
            'booking_date',
            'booking_time_slot',
            'subtotal',
            'discount_amount',
            'tax_amount',
            'total_amount',
            'booking_status',
            'payment_status',
            'created_at',
        ])->with('customer:id,full_name,email');

        if (!empty($filters['booking_status'])) {
            $query->where('booking_status', $filters['booking_status']);
        }

        if (!empty($filters['payment_status'])) {
            $query->where('payment_status', $filters['payment_status']);
        }

        if (!empty($filters['date_from'])) {
            $query->where('booking_date', '>=', Carbon::parse($filters['date_from'])->startOfDay());
        }

        if (!empty($filters['date_to'])) {
            $query->where('booking_date', '<=', Carbon::parse($filters['date_to'])->endOfDay());
        }

        if (!empty($filters['customer_id'])) {
            $query->where('customer_id', $filters['customer_id']);
        }

        $bookings = $query->orderBy('id', 'desc')->get();

        if ($bookings->isEmpty()) {
            return $this->emptyCsvResponse('bookings');
        }

        $headers = [
            'ID',
            'Booking Number',
            'Customer',
            'Booking Date',
            'Time Slot',
            'Subtotal',
            'Discount',
            'Tax',
            'Total',
            'Status',
            'Payment Status',
            'Created At',
        ];

        $rows = $bookings->map(function ($booking) {
            return [
                $booking->id,
                $booking->booking_number,
                $booking->customer->full_name ?? 'N/A',
                $booking->booking_date->format('Y-m-d'),
                $booking->booking_time_slot,
                number_format($booking->subtotal, 2),
                number_format($booking->discount_amount, 2),
                number_format($booking->tax_amount, 2),
                number_format($booking->total_amount, 2),
                $booking->booking_status,
                $booking->payment_status,
                $booking->created_at->format('Y-m-d H:i:s'),
            ];
        });

        return $this->buildCsvResponse('bookings', $headers, $rows);
    }

    public function exportServices(array $filters = [])
    {
        $query = Service::select([
            'id',
            'service_name',
            'slug',
            'short_description',
            'base_price',
            'estimated_duration_minutes',
            'is_featured',
            'is_active',
            'created_at',
        ])->with('category:id,name');

        if (isset($filters['is_active'])) {
            $query->where('is_active', $filters['is_active']);
        }

        if (isset($filters['is_featured'])) {
            $query->where('is_featured', $filters['is_featured']);
        }

        if (!empty($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        if (!empty($filters['date_from'])) {
            $query->where('created_at', '>=', Carbon::parse($filters['date_from'])->startOfDay());
        }

        if (!empty($filters['date_to'])) {
            $query->where('created_at', '<=', Carbon::parse($filters['date_to'])->endOfDay());
        }

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('service_name', 'like', "%{$search}%")
                    ->orWhere('short_description', 'like', "%{$search}%");
            });
        }

        $services = $query->orderBy('id', 'desc')->get();

        if ($services->isEmpty()) {
            return $this->emptyCsvResponse('services');
        }

        $headers = [
            'ID',
            'Name',
            'Slug',
            'Description',
            'Category',
            'Base Price',
            'Duration (min)',
            'Featured',
            'Active',
            'Created At',
        ];

        $rows = $services->map(function ($service) {
            return [
                $service->id,
                $service->service_name,
                $service->slug,
                $service->short_description,
                $service->category->name ?? 'N/A',
                number_format($service->base_price, 2),
                $service->estimated_duration_minutes,
                $service->is_featured ? 'Yes' : 'No',
                $service->is_active ? 'Yes' : 'No',
                $service->created_at->format('Y-m-d H:i:s'),
            ];
        });

        return $this->buildCsvResponse('services', $headers, $rows);
    }

    public function exportPayments(array $filters = [])
    {
        $query = Payment::select([
            'id',
            'booking_id',
            'payment_method',
            'transaction_id',
            'gateway_name',
            'amount',
            'payment_status',
            'paid_at',
        ])->with('booking:id,booking_number');

        if (!empty($filters['payment_status'])) {
            $query->where('payment_status', $filters['payment_status']);
        }

        if (!empty($filters['payment_method'])) {
            $query->where('payment_method', $filters['payment_method']);
        }

        if (!empty($filters['date_from'])) {
            $query->where('paid_at', '>=', Carbon::parse($filters['date_from'])->startOfDay());
        }

        if (!empty($filters['date_to'])) {
            $query->where('paid_at', '<=', Carbon::parse($filters['date_to'])->endOfDay());
        }

        if (!empty($filters['booking_id'])) {
            $query->where('booking_id', $filters['booking_id']);
        }

        $payments = $query->orderBy('id', 'desc')->get();

        if ($payments->isEmpty()) {
            return $this->emptyCsvResponse('payments');
        }

        $headers = [
            'ID',
            'Booking Number',
            'Payment Method',
            'Transaction ID',
            'Gateway',
            'Amount',
            'Status',
            'Paid At',
        ];

        $rows = $payments->map(function ($payment) {
            return [
                $payment->id,
                $payment->booking->booking_number ?? 'N/A',
                $payment->payment_method,
                $payment->transaction_id,
                $payment->gateway_name,
                number_format($payment->amount, 2),
                $payment->payment_status,
                $payment->paid_at ? $payment->paid_at->format('Y-m-d H:i:s') : 'N/A',
            ];
        });

        return $this->buildCsvResponse('payments', $headers, $rows);
    }

    public function exportReviews(array $filters = [])
    {
        $query = Review::select([
            'id',
            'booking_id',
            'customer_id',
            'technician_id',
            'rating',
            'review',
            'created_at',
        ])->with([
            'booking:id,booking_number',
            'customer:id,full_name',
            'technician:id',
        ]);

        if (!empty($filters['rating'])) {
            $query->where('rating', $filters['rating']);
        }

        if (!empty($filters['date_from'])) {
            $query->where('created_at', '>=', Carbon::parse($filters['date_from'])->startOfDay());
        }

        if (!empty($filters['date_to'])) {
            $query->where('created_at', '<=', Carbon::parse($filters['date_to'])->endOfDay());
        }

        if (!empty($filters['customer_id'])) {
            $query->where('customer_id', $filters['customer_id']);
        }

        if (!empty($filters['technician_id'])) {
            $query->where('technician_id', $filters['technician_id']);
        }

        $reviews = $query->orderBy('id', 'desc')->get();

        if ($reviews->isEmpty()) {
            return $this->emptyCsvResponse('reviews');
        }

        $headers = [
            'ID',
            'Booking Number',
            'Customer',
            'Rating',
            'Review',
            'Created At',
        ];

        $rows = $reviews->map(function ($review) {
            return [
                $review->id,
                $review->booking->booking_number ?? 'N/A',
                $review->customer->full_name ?? 'N/A',
                $review->rating,
                $review->review,
                $review->created_at ? $review->created_at->format('Y-m-d H:i:s') : 'N/A',
            ];
        });

        return $this->buildCsvResponse('reviews', $headers, $rows);
    }

    private function buildCsvResponse(string $filename, array $headers, $rows)
    {
        $callback = function () use ($headers, $rows) {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, $headers);

            foreach ($rows as $row) {
                fputcsv($handle, $row->toArray());
            }

            fclose($handle);
        };

        $date = Carbon::now()->format('Y-m-d');

        return Response::stream($callback, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}_export_{$date}.csv\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ]);
    }

    private function emptyCsvResponse(string $type)
    {
        $callback = function () {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['No data available']);
            fclose($handle);
        };

        $date = Carbon::now()->format('Y-m-d');

        return Response::stream($callback, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$type}_export_{$date}.csv\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ]);
    }
}
