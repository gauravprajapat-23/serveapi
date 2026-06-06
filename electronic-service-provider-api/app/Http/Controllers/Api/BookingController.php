<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\BookingStatusLog;
use App\Models\Payment;
use App\Models\Address;
use App\Models\Service;
use App\Models\Technician;
use App\Models\TechnicianAssignment;
use App\Services\ActivityLogService;
use App\Services\NotificationService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Carbon\Carbon;

class BookingController extends Controller
{
    use ApiResponse;

    protected NotificationService $notificationService;

    public function __construct(NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    public function store(Request $request)
    {
        $request->validate([
            'address_id' => 'required|exists:addresses,id',
            'booking_date' => 'required|date|after_or_equal:today',
            'booking_time_slot' => 'sometimes|nullable|string|max:50',
            'special_instructions' => 'sometimes|nullable|string',
            'items' => 'required|array|min:1',
            'items.*.service_id' => 'required|exists:services,id',
            'items.*.quantity' => 'required|integer|min:1',
        ]);

        $address = Address::where('id', $request->address_id)
            ->where('user_id', $request->user()->id)
            ->first();

        if (!$address) {
            return $this->sendError('Address not found', 404);
        }

        $subtotal = 0;
        $bookingItems = [];

        foreach ($request->items as $item) {
            $service = Service::where('id', $item['service_id'])->where('is_active', true)->first();

            if (!$service) {
                return $this->sendError("Service with ID {$item['service_id']} not found or inactive", 422);
            }

            $unitPrice = $service->base_price;
            $totalPrice = $unitPrice * $item['quantity'];
            $subtotal += $totalPrice;

            $bookingItems[] = [
                'service_id' => $service->id,
                'quantity' => $item['quantity'],
                'unit_price' => $unitPrice,
                'total_price' => $totalPrice,
            ];
        }

        $taxAmount = $subtotal * 0.18;
        $totalAmount = $subtotal + $taxAmount;

        $booking = Booking::create([
            'booking_number' => 'BK-' . time(),
            'customer_id' => $request->user()->id,
            'address_id' => $request->address_id,
            'booking_date' => $request->booking_date,
            'booking_time_slot' => $request->booking_time_slot,
            'subtotal' => $subtotal,
            'discount_amount' => 0,
            'tax_amount' => $taxAmount,
            'total_amount' => $totalAmount,
            'booking_status' => 'pending',
            'payment_status' => 'pending',
            'special_instructions' => $request->special_instructions,
        ]);

        foreach ($bookingItems as $item) {
            BookingItem::create(array_merge($item, [
                'booking_id' => $booking->id,
                'created_at' => now(),
            ]));
        }

        // Send notifications
        $this->notificationService->bookingCreated($booking);

        // Try auto-assign technician
        $this->tryAutoAssignTechnician($booking);

        if ($request->user()->role === 'admin') {
            app(ActivityLogService::class)->log(
                adminId: $request->user()->id,
                action: 'created',
                moduleName: 'bookings',
                recordId: $booking->id,
                description: "Created booking {$booking->booking_number}",
                ipAddress: $request->ip()
            );
        }

            return $this->sendResponse($booking->load(['items.service', 'address', 'payments', 'technicianAssignments.technician.user']), 'Booking created successfully', 201);
    }

    public function guestBooking(Request $request)
    {
        $request->validate([
            'guest_name' => 'required|string|max:150',
            'guest_email' => 'required|email|max:150',
            'guest_phone' => 'required|string|max:20',
            'booking_date' => 'required|date|after_or_equal:today',
            'booking_time_slot' => 'sometimes|nullable|string|max:50',
            'special_instructions' => 'sometimes|nullable|string',
            'items' => 'required|array|min:1',
            'items.*.service_id' => 'required|exists:services,id',
            'items.*.quantity' => 'required|integer|min:1',
            'address' => 'required|array',
            'address.address_line1' => 'required|string|max:255',
            'address.address_line2' => 'sometimes|nullable|string|max:255',
            'address.landmark' => 'sometimes|nullable|string|max:255',
            'address.city' => 'required|string|max:100',
            'address.state' => 'required|string|max:100',
            'address.country' => 'sometimes|string|max:100',
            'address.pincode' => 'required|string|max:20',
        ]);

        $subtotal = 0;
        $bookingItems = [];

        foreach ($request->items as $item) {
            $service = Service::where('id', $item['service_id'])->where('is_active', true)->first();

            if (!$service) {
                return $this->sendError("Service with ID {$item['service_id']} not found or inactive", 422);
            }

            $unitPrice = $service->base_price;
            $totalPrice = $unitPrice * $item['quantity'];
            $subtotal += $totalPrice;

            $bookingItems[] = [
                'service_id' => $service->id,
                'quantity' => $item['quantity'],
                'unit_price' => $unitPrice,
                'total_price' => $totalPrice,
            ];
        }

        $taxAmount = $subtotal * 0.18;
        $totalAmount = $subtotal + $taxAmount;

        \DB::beginTransaction();

        try {
            $booking = Booking::create([
                'booking_number' => 'BK-' . time() . '-' . strtoupper(substr(uniqid(), -4)),
                'customer_id' => null,
                'guest_name' => $request->guest_name,
                'guest_email' => $request->guest_email,
                'guest_phone' => $request->guest_phone,
                'address_id' => 0,
                'booking_date' => $request->booking_date,
                'booking_time_slot' => $request->booking_time_slot,
                'subtotal' => $subtotal,
                'discount_amount' => 0,
                'tax_amount' => $taxAmount,
                'total_amount' => $totalAmount,
                'booking_status' => 'pending',
                'payment_status' => 'pending',
                'special_instructions' => $request->special_instructions,
            ]);

            $addrData = $request->address;
            $address = Address::create([
                'user_id' => null,
                'booking_id' => $booking->id,
                'label' => 'Guest Address',
                'address_line1' => $addrData['address_line1'],
                'address_line2' => $addrData['address_line2'] ?? null,
                'landmark' => $addrData['landmark'] ?? null,
                'city' => $addrData['city'],
                'state' => $addrData['state'],
                'country' => $addrData['country'] ?? 'India',
                'pincode' => $addrData['pincode'],
                'is_default' => true,
            ]);

            $booking->update(['address_id' => $address->id]);

            foreach ($bookingItems as $item) {
                BookingItem::create(array_merge($item, [
                    'booking_id' => $booking->id,
                    'created_at' => now(),
                ]));
            }

            \DB::commit();

            // Send notifications to admins
            $this->notificationService->bookingCreated($booking);

            // Try auto-assign
            $this->tryAutoAssignTechnician($booking);

        return $this->sendResponse($booking->load(['items.service', 'address', 'payments', 'technicianAssignments.technician.user']), 'Booking created successfully', 201);

        } catch (\Exception $e) {
            \DB::rollBack();
            \Log::error('Guest booking failed: ' . $e->getMessage());
            return $this->sendError('Failed to create booking. Please try again.', 500);
        }
    }

    public function track(Request $request)
    {
        $request->validate([
            'booking_number' => 'required|string|max:50',
            'email' => 'required_without:phone|nullable|email',
            'phone' => 'required_without:email|nullable|string|max:20',
        ]);

        $query = Booking::with(['items.service', 'address', 'technicianAssignments.technician.user', 'payments'])
            ->where('booking_number', $request->booking_number);

        if ($request->filled('email')) {
            $query->where(function ($q) use ($request) {
                $q->where('guest_email', $request->email)
                  ->orWhereHas('customer', function ($cq) use ($request) {
                      $cq->where('email', $request->email);
                  });
            });
        }

        if ($request->filled('phone')) {
            $query->where(function ($q) use ($request) {
                $q->where('guest_phone', $request->phone)
                  ->orWhereHas('customer', function ($cq) use ($request) {
                      $cq->where('phone', $request->phone);
                  });
            });
        }

        $booking = $query->first();

        if (!$booking) {
            return $this->sendError('Booking not found. Please check your booking number and contact details.', 404);
        }

        $statusTimeline = [
            'pending' => ['label' => 'Booking Placed', 'description' => 'Your booking has been received'],
            'confirmed' => ['label' => 'Booking Confirmed', 'description' => 'Your booking has been confirmed'],
            'technician_assigned' => ['label' => 'Technician Assigned', 'description' => 'A technician has been assigned to your booking'],
            'in_progress' => ['label' => 'Service In Progress', 'description' => 'Technician is on the way or working'],
            'completed' => ['label' => 'Service Completed', 'description' => 'Your service has been completed'],
            'cancelled' => ['label' => 'Booking Cancelled', 'description' => 'This booking has been cancelled'],
            'refunded' => ['label' => 'Booking Refunded', 'description' => 'This booking has been refunded'],
        ];

        $currentStatus = $statusTimeline[$booking->booking_status] ?? ['label' => $booking->booking_status, 'description' => ''];

        return $this->sendResponse([
            'booking' => $booking,
            'status_info' => $currentStatus,
            'status_timeline' => $statusTimeline,
        ], 'Booking retrieved successfully');
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $query = Booking::with(['customer', 'address', 'items.service', 'payments', 'technicianAssignments.technician.user']);

        if ($user->role === 'admin') {
            // Admin sees all bookings
        } elseif ($user->role === 'technician') {
            $technician = Technician::where('user_id', $user->id)->first();
            if ($technician) {
                $assignedBookingIds = TechnicianAssignment::where('technician_id', $technician->id)
                    ->pluck('booking_id');
                $query->whereIn('id', $assignedBookingIds);
            } else {
                $query->whereRaw('1 = 0');
            }
        } else {
            $query->where('customer_id', $user->id);
        }

        // Filter by booking status
        if ($request->filled('status')) {
            $query->where('booking_status', $request->status);
        }

        // Filter by payment status
        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->payment_status);
        }

        // Filter by date range
        if ($request->filled('date_from')) {
            $query->where('booking_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->where('booking_date', '<=', $request->date_to);
        }

        // Search by booking number
        if ($request->filled('search')) {
            $query->where('booking_number', 'LIKE', "%{$request->search}%");
        }

        // Search by customer name (admin only)
        if ($request->filled('customer_search') && $user->role === 'admin') {
            $query->whereHas('customer', function ($q) use ($request) {
                $q->where('full_name', 'LIKE', "%{$request->customer_search}%")
                    ->orWhere('email', 'LIKE', "%{$request->customer_search}%")
                    ->orWhere('phone', 'LIKE', "%{$request->customer_search}%");
            });
        }

        // Sort
        $sortBy = $request->get('sort_by', 'created_at');
        $sortDir = $request->get('sort_dir', 'desc');

        $allowedSorts = ['created_at', 'booking_date', 'total_amount', 'booking_status'];
        if (in_array($sortBy, $allowedSorts)) {
            $query->orderBy($sortBy, $sortDir === 'asc' ? 'asc' : 'desc');
        } else {
            $query->orderBy('created_at', 'desc');
        }

        $bookings = $query->paginate($request->get('per_page', 15));

        return $this->sendPaginated($bookings, 'Bookings retrieved successfully');
    }

    public function show(Request $request, string $id)
    {
        $user = $request->user();

        $booking = Booking::with([
            'customer',
            'address',
            'items.service',
            'payments',
            'reviews',
            'technicianAssignments.technician.user',
        ])->where('id', $id)->first();

        if (!$booking) {
            return $this->sendError('Booking not found', 404);
        }

        if ($user->role === 'customer' && $booking->customer_id !== $user->id) {
            return $this->sendError('Forbidden', 403);
        }

        if ($user->role === 'technician') {
            $technician = Technician::where('user_id', $user->id)->first();
            $isAssigned = TechnicianAssignment::where('booking_id', $id)
                ->where('technician_id', $technician->id ?? 0)
                ->exists();

            if (!$isAssigned) {
                return $this->sendError('Forbidden', 403);
            }
        }

        return $this->sendResponse($booking, 'Booking retrieved successfully');
    }

    public function updateStatus(Request $request, string $id)
    {
        $user = $request->user();
        $booking = Booking::find($id);

        if (!$booking) {
            return $this->sendError('Booking not found', 404);
        }

        $request->validate([
            'booking_status' => 'required|in:confirmed,cancelled,completed,in_progress,technician_assigned',
            'cancelled_reason' => 'required_if:booking_status,cancelled|nullable|string',
        ]);

        $newStatus = $request->booking_status;

        if ($user->role === 'customer') {
            if ($booking->customer_id !== $user->id) {
                return $this->sendError('Forbidden', 403);
            }
            if (!in_array($newStatus, ['cancelled'])) {
                return $this->sendError('Customers can only cancel bookings', 422);
            }
        }

        if ($user->role === 'technician') {
            $technician = Technician::where('user_id', $user->id)->first();
            $isAssigned = TechnicianAssignment::where('booking_id', $id)
                ->where('technician_id', $technician->id ?? 0)
                ->exists();

            if (!$isAssigned) {
                return $this->sendError('Forbidden', 403);
            }
            if (!in_array($newStatus, ['in_progress', 'completed'])) {
                return $this->sendError('Technicians can only start or complete bookings', 422);
            }
        }

        $oldStatus = $booking->booking_status;

        $booking->update([
            'booking_status' => $newStatus,
            'cancelled_reason' => $newStatus === 'cancelled' ? $request->cancelled_reason : null,
            'completed_at' => $newStatus === 'completed' ? now() : null,
        ]);

        if ($newStatus === 'completed') {
            $assignment = TechnicianAssignment::where('booking_id', $id)
                ->where('assignment_status', 'accepted')
                ->first();

            if ($assignment) {
                $assignment->update([
                    'assignment_status' => 'completed',
                    'completed_at' => now(),
                ]);

                // Increment technician's daily count and total jobs
                if ($assignment->technician) {
                    $assignment->technician->incrementDailyCount();
                    $assignment->technician->increment('total_jobs_completed');
                }
            }
        }

        // Send status change notifications
        $this->notificationService->bookingStatusChanged($booking, $oldStatus, $newStatus);

        if ($user->role === 'admin') {
            app(ActivityLogService::class)->log(
                adminId: $user->id,
                action: 'updated',
                moduleName: 'bookings',
                recordId: $booking->id,
                description: "Updated booking {$booking->booking_number} status from {$oldStatus} to {$newStatus}",
                ipAddress: $request->ip()
            );
        }

        return $this->sendResponse($booking->fresh()->load(['customer', 'address', 'items.service', 'payments', 'technicianAssignments.technician.user']), 'Booking status updated successfully');
    }

    public function assignTechnician(Request $request, string $id)
    {
        if ($request->user()->role !== 'admin') {
            return $this->sendError('Unauthorized', 403);
        }

        $booking = Booking::find($id);

        if (!$booking) {
            return $this->sendError('Booking not found', 404);
        }

        $request->validate([
            'technician_id' => 'required|exists:technicians,id',
        ]);

        $technician = Technician::where('id', $request->technician_id)
            ->where('is_available', true)
            ->first();

        if (!$technician) {
            return $this->sendError('Technician not available', 422);
        }

        // Check daily capacity against the actual booking date
        $bookingDate = Carbon::parse($booking->booking_date);
        if (!$technician->hasDailyCapacity($bookingDate)) {
            return $this->sendError('Technician has reached their daily job limit for this date. Choose another technician.', 422);
        }

        // Check for time-slot conflict with this technician on the same date
        $timeConflict = TechnicianAssignment::where('technician_id', $request->technician_id)
            ->where('assignment_status', '!=', 'rejected')
            ->whereHas('booking', function ($q) use ($bookingDate, $id, $booking) {
                $q->where('booking_date', $bookingDate->format('Y-m-d'))
                  ->where('id', '!=', $id);
                if ($booking->booking_time_slot) {
                    $q->where('booking_time_slot', $booking->booking_time_slot);
                }
            })
            ->exists();

        if ($timeConflict) {
            return $this->sendError('Technician is already assigned to another booking at this date and time slot.', 422);
        }

        // Check for existing assignment on this booking
        $existing = TechnicianAssignment::where('booking_id', $id)
            ->where('assignment_status', '!=', 'rejected')
            ->first();

        if ($existing) {
            // Allow reassignment: reject the old assignment and create a new one
            $existing->update(['assignment_status' => 'rejected']);
        }

        $assignment = TechnicianAssignment::create([
            'booking_id' => $id,
            'technician_id' => $request->technician_id,
            'assigned_by' => $request->user()->id,
            'assignment_status' => 'assigned',
            'assigned_at' => now(),
        ]);

        $booking->update(['booking_status' => 'technician_assigned']);

        // Send notifications
        $this->notificationService->technicianAssigned($booking, $technician);

        app(ActivityLogService::class)->log(
            adminId: $request->user()->id,
            action: 'updated',
            moduleName: 'bookings',
            recordId: $booking->id,
            description: "Assigned technician to booking {$booking->booking_number}",
            ipAddress: $request->ip()
        );

        return $this->sendResponse($booking->fresh()->load([
            'customer', 'address', 'items.service', 'payments',
            'technicianAssignments.technician.user',
        ]), 'Technician assigned successfully');
    }

    /**
     * Cancel a booking with refund handling.
     */
    public function cancel(Request $request, string $id)
    {
        $user = $request->user();
        $booking = Booking::find($id);

        if (!$booking) {
            return $this->sendError('Booking not found', 404);
        }

        // Authorization check
        if ($user->role === 'customer' && $booking->customer_id !== $user->id) {
            return $this->sendError('Forbidden', 403);
        }

        if (!in_array($user->role, ['customer', 'admin'])) {
            return $this->sendError('Only customers or admins can cancel bookings', 403);
        }

        // Validate request
        $request->validate([
            'cancelled_reason' => 'required|string|max:500',
        ]);

        // Check if booking can be cancelled
        $nonCancellableStatuses = ['completed', 'cancelled', 'refunded'];
        if (in_array($booking->booking_status, $nonCancellableStatuses)) {
            return $this->sendError("Cannot cancel a booking with status: {$booking->booking_status}", 422);
        }

        // Customers cannot cancel if technician is already in_progress
        if ($user->role === 'customer' && $booking->booking_status === 'in_progress') {
            return $this->sendError('Cannot cancel a booking that is already in progress. Please contact support.', 422);
        }

        $oldStatus = $booking->booking_status;

        \DB::beginTransaction();

        try {
            // Update booking status
            $booking->update([
                'booking_status' => 'cancelled',
                'cancelled_reason' => $request->cancelled_reason,
            ]);

            // Log status change
            BookingStatusLog::create([
                'booking_id' => $booking->id,
                'old_status' => $oldStatus,
                'new_status' => 'cancelled',
                'changed_by' => $user->id,
                'notes' => $request->cancelled_reason,
                'created_at' => now(),
            ]);

            // Handle refund if payment was made
            $refundCreated = false;
            if ($booking->payment_status === 'paid') {
                $paidPayments = Payment::where('booking_id', $booking->id)
                    ->where('payment_status', 'success')
                    ->get();

                foreach ($paidPayments as $payment) {
                    Payment::create([
                        'booking_id' => $booking->id,
                        'payment_method' => $payment->payment_method,
                        'transaction_id' => 'REFUND-' . time() . '-' . $payment->id,
                        'gateway_name' => $payment->gateway_name,
                        'amount' => $payment->amount,
                        'payment_status' => 'refunded',
                        'paid_at' => now(),
                        'created_at' => now(),
                    ]);
                }

                $booking->update(['payment_status' => 'refunded']);
                $refundCreated = true;
            }

            // Release technician assignment
            TechnicianAssignment::where('booking_id', $booking->id)
                ->whereIn('assignment_status', ['assigned', 'accepted'])
                ->update(['assignment_status' => 'rejected']);

            \DB::commit();

            // Send cancellation notifications
            $this->notificationService->bookingCancelled($booking, $refundCreated);

            if ($user->role === 'admin') {
                app(ActivityLogService::class)->log(
                    adminId: $user->id,
                    action: 'deleted',
                    moduleName: 'bookings',
                    recordId: $booking->id,
                    description: "Cancelled booking {$booking->booking_number}" . ($refundCreated ? ' with refund' : ''),
                    ipAddress: $request->ip()
                );
            }

            $message = 'Booking cancelled successfully';
            if ($refundCreated) {
                $message .= '. Refund has been initiated.';
            }

            return $this->sendResponse([
                'booking' => $booking->fresh()->load(['customer', 'address', 'items.service', 'payments', 'technicianAssignments.technician.user']),
                'refund_initiated' => $refundCreated,
            ], $message);

        } catch (\Exception $e) {
            \DB::rollBack();
            \Log::error('Booking cancellation failed: ' . $e->getMessage());
            return $this->sendError('Failed to cancel booking. Please try again.', 500);
        }
    }

    /**
     * Auto-assign the best available technician for a booking.
     * Priority: 1. Highest rating, 2. Most experience, 3. Daily capacity remaining
     */
    protected function tryAutoAssignTechnician(Booking $booking): void
    {
        try {
            $bookingDate = Carbon::parse($booking->booking_date);
            $bookingTimeSlot = $booking->booking_time_slot;

            // Find available technicians ordered by priority
            $technicians = Technician::where('is_available', true)
                ->orderByDesc('rating')
                ->orderByDesc('experience_years')
                ->get();

            foreach ($technicians as $technician) {
                // Check daily capacity against the actual booking date
                if (!$technician->hasDailyCapacity($bookingDate)) {
                    continue;
                }

                // Check if already assigned to another booking on the same date and time slot
                $conflict = TechnicianAssignment::where('technician_id', $technician->id)
                    ->where('assignment_status', '!=', 'rejected')
                    ->whereHas('booking', function ($q) use ($bookingDate, $bookingTimeSlot, $booking) {
                        $q->where('booking_date', $bookingDate->format('Y-m-d'))
                          ->where('id', '!=', $booking->id)
                          ->whereIn('booking_status', ['pending', 'confirmed', 'technician_assigned', 'in_progress']);
                        if ($bookingTimeSlot) {
                            $q->where('booking_time_slot', $bookingTimeSlot);
                        }
                    })
                    ->exists();

                if ($conflict) {
                    continue;
                }

                // Assign this technician
                $assignment = TechnicianAssignment::create([
                    'booking_id' => $booking->id,
                    'technician_id' => $technician->id,
                    'assigned_by' => null, // System auto-assignment
                    'assignment_status' => 'assigned',
                    'assigned_at' => now(),
                ]);

                $booking->update(['booking_status' => 'technician_assigned']);

                // Send notifications
                $this->notificationService->technicianAssigned($booking, $technician);

                \Log::info("Auto-assigned technician {$technician->employee_code} to booking {$booking->booking_number}");
                return;
            }

            \Log::info("No available technicians for auto-assignment on booking {$booking->booking_number}");
        } catch (\Exception $e) {
            \Log::error("Auto-assignment failed for booking {$booking->booking_number}: " . $e->getMessage());
        }
    }
}
