<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\User;
use App\Models\Technician;
use App\Models\Service;
use App\Models\Payment;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    use ApiResponse;

    public function index(Request $request)
    {
        $user = $request->user();

        if ($user->role === 'admin') {
            return $this->adminDashboard($request);
        }

        if ($user->role === 'technician') {
            return $this->technicianDashboard($request);
        }

        return $this->customerDashboard($request);
    }

    private function adminDashboard(Request $request)
    {
        $totalBookings = Booking::count();
        $totalRevenue = Booking::where('payment_status', 'paid')->sum('total_amount');
        $totalUsers = User::count();
        $totalTechnicians = Technician::count();

        $pendingBookings = Booking::where('booking_status', 'pending')->count();
        $completedBookings = Booking::where('booking_status', 'completed')->count();
        $cancelledBookings = Booking::where('booking_status', 'cancelled')->count();

        $recentBookings = Booking::with(['customer', 'items.service'])
            ->latest()
            ->limit(10)
            ->get();

        $monthlyRevenue = Booking::where('payment_status', 'paid')
            ->where('created_at', '>=', now()->startOfMonth())
            ->sum('total_amount');

        $availableTechnicians = Technician::where('is_available', true)->count();

        $topServices = Service::select('service_name')
            ->selectRaw('(SELECT COUNT(*) FROM booking_items WHERE service_id = services.id) as booking_count')
            ->orderByDesc('booking_count')
            ->limit(5)
            ->get();

        return $this->sendResponse([
            'total_bookings' => $totalBookings,
            'total_revenue' => $totalRevenue,
            'total_users' => $totalUsers,
            'total_technicians' => $totalTechnicians,
            'pending_bookings' => $pendingBookings,
            'completed_bookings' => $completedBookings,
            'cancelled_bookings' => $cancelledBookings,
            'monthly_revenue' => $monthlyRevenue,
            'available_technicians' => $availableTechnicians,
            'recent_bookings' => $recentBookings,
            'top_services' => $topServices,
        ], 'Admin dashboard retrieved successfully');
    }

    private function technicianDashboard(Request $request)
    {
        $technician = Technician::where('user_id', $request->user()->id)->first();

        if (!$technician) {
            return $this->sendError('Technician profile not found', 404);
        }

        $assignedBookings = \DB::table('technician_assignments')
            ->where('technician_id', $technician->id)
            ->count();

        $completedJobs = \DB::table('technician_assignments')
            ->where('technician_id', $technician->id)
            ->where('assignment_status', 'completed')
            ->count();

        $pendingJobs = \DB::table('technician_assignments')
            ->where('technician_id', $technician->id)
            ->whereIn('assignment_status', ['assigned', 'accepted'])
            ->count();

        $inProgressJobs = \DB::table('technician_assignments')
            ->join('bookings', 'bookings.id', '=', 'technician_assignments.booking_id')
            ->where('technician_assignments.technician_id', $technician->id)
            ->where('bookings.booking_status', 'in_progress')
            ->count();

        $upcomingJobs = Booking::whereHas('technicianAssignments', function ($q) use ($technician) {
            $q->where('technician_id', $technician->id);
        })
            ->whereIn('booking_status', ['confirmed', 'technician_assigned'])
            ->with(['address', 'items.service'])
            ->orderBy('booking_date')
            ->limit(10)
            ->get();

        return $this->sendResponse([
            'total_assigned' => $assignedBookings,
            'completed_jobs' => $completedJobs,
            'pending_jobs' => $pendingJobs,
            'in_progress_jobs' => $inProgressJobs,
            'rating' => $technician->rating,
            'total_jobs_completed' => $technician->total_jobs_completed,
            'upcoming_jobs' => $upcomingJobs,
        ], 'Technician dashboard retrieved successfully');
    }

    private function customerDashboard(Request $request)
    {
        $userId = $request->user()->id;

        $totalBookings = Booking::where('customer_id', $userId)->count();
        $pendingBookings = Booking::where('customer_id', $userId)
            ->where('booking_status', 'pending')
            ->count();
        $completedBookings = Booking::where('customer_id', $userId)
            ->where('booking_status', 'completed')
            ->count();
        $cancelledBookings = Booking::where('customer_id', $userId)
            ->where('booking_status', 'cancelled')
            ->count();

        $recentBookings = Booking::with(['items.service', 'address'])
            ->where('customer_id', $userId)
            ->latest()
            ->limit(5)
            ->get();

        $totalSpent = Booking::where('customer_id', $userId)
            ->where('payment_status', 'paid')
            ->sum('total_amount');

        return $this->sendResponse([
            'total_bookings' => $totalBookings,
            'pending_bookings' => $pendingBookings,
            'completed_bookings' => $completedBookings,
            'cancelled_bookings' => $cancelledBookings,
            'total_spent' => $totalSpent,
            'recent_bookings' => $recentBookings,
        ], 'Customer dashboard retrieved successfully');
    }
}
