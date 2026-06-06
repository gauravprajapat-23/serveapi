<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Technician;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class TechnicianController extends Controller
{
    use ApiResponse;

    public function index(Request $request)
    {
        $query = Technician::with('user');

        // Filter by availability
        if ($request->filled('available')) {
            $query->where('is_available', $request->boolean('available'));
        } else {
            $query->where('is_available', true);
        }

        // Search by specialization (partial match)
        if ($request->filled('specialization')) {
            $query->where('specialization', 'LIKE', "%{$request->specialization}%");
        }

        // Search by name
        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('user', function ($q) use ($search) {
                $q->where('full_name', 'LIKE', "%{$search}%")
                    ->orWhere('email', 'LIKE', "%{$search}%")
                    ->orWhere('phone', 'LIKE', "%{$search}%");
            });
        }

        // Filter by minimum experience
        if ($request->filled('min_experience')) {
            $query->where('experience_years', '>=', $request->min_experience);
        }

        // Filter by minimum rating
        if ($request->filled('min_rating')) {
            $query->where('rating', '>=', $request->min_rating);
        }

        // Sort
        $sortBy = $request->get('sort_by', 'rating');
        $sortDir = $request->get('sort_dir', 'desc');

        $allowedSorts = ['rating', 'experience_years', 'total_jobs_completed', 'created_at'];
        if (in_array($sortBy, $allowedSorts)) {
            $query->orderBy($sortBy, $sortDir === 'asc' ? 'asc' : 'desc');
        } else {
            $query->orderBy('rating', 'desc');
        }

        $technicians = $query->paginate($request->get('per_page', 15));

        return $this->sendPaginated($technicians, 'Technicians retrieved successfully');
    }

    public function show(Request $request, string $id)
    {
        $technician = Technician::with(['user', 'reviews' => function ($q) {
            $q->with('customer')->latest()->limit(10);
        }])
            ->where('id', $id)
            ->first();

        if (!$technician) {
            return $this->sendError('Technician not found', 404);
        }

        return $this->sendResponse($technician, 'Technician retrieved successfully');
    }

    public function store(Request $request)
    {
        if ($request->user()->role !== 'admin') {
            return $this->sendError('Unauthorized', 403);
        }

        $request->validate([
            'user_id' => 'required|exists:users,id|unique:technicians,user_id',
            'employee_code' => 'sometimes|nullable|string|max:100|unique:technicians,employee_code',
            'experience_years' => 'sometimes|integer|min:0',
            'specialization' => 'sometimes|nullable|string|max:255',
            'aadhaar_number' => 'sometimes|nullable|string|max:20',
        ]);

        $technician = Technician::create([
            'user_id' => $request->user_id,
            'employee_code' => $request->employee_code,
            'experience_years' => $request->experience_years ?? 0,
            'specialization' => $request->specialization,
            'aadhaar_number' => $request->aadhaar_number,
            'is_available' => true,
        ]);

        User::where('id', $request->user_id)->update(['role' => 'technician']);

        app(ActivityLogService::class)->log(
            adminId: $request->user()->id,
            action: 'created',
            moduleName: 'technicians',
            recordId: $technician->id,
            description: "Created technician: {$technician->employee_code}",
            ipAddress: $request->ip()
        );

        return $this->sendResponse($technician->load('user'), 'Technician created successfully', 201);
    }

    public function update(Request $request, string $id)
    {
        if ($request->user()->role !== 'admin') {
            return $this->sendError('Unauthorized', 403);
        }

        $technician = Technician::find($id);

        if (!$technician) {
            return $this->sendError('Technician not found', 404);
        }

        $request->validate([
            'employee_code' => 'sometimes|nullable|string|max:100|unique:technicians,employee_code,' . $id,
            'experience_years' => 'sometimes|integer|min:0',
            'specialization' => 'sometimes|nullable|string|max:255',
            'is_available' => 'sometimes|boolean',
        ]);

        $technician->update($request->only([
            'employee_code', 'experience_years', 'specialization', 'is_available',
        ]));

        app(ActivityLogService::class)->log(
            adminId: $request->user()->id,
            action: 'updated',
            moduleName: 'technicians',
            recordId: $technician->id,
            description: "Updated technician: {$technician->employee_code}",
            ipAddress: $request->ip()
        );

        return $this->sendResponse($technician->fresh()->load('user'), 'Technician updated successfully');
    }

    public function destroy(Request $request, string $id)
    {
        if ($request->user()->role !== 'admin') {
            return $this->sendError('Unauthorized', 403);
        }

        $technician = Technician::find($id);

        if (!$technician) {
            return $this->sendError('Technician not found', 404);
        }

        $technician->update(['is_available' => false]);
        User::where('id', $technician->user_id)->update(['role' => 'customer']);

        app(ActivityLogService::class)->log(
            adminId: $request->user()->id,
            action: 'deleted',
            moduleName: 'technicians',
            recordId: $technician->id,
            description: "Deactivated technician: {$technician->employee_code}",
            ipAddress: $request->ip()
        );

        return $this->sendResponse(null, 'Technician deactivated successfully');
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();

        if ($user->role !== 'technician') {
            return $this->sendError('Unauthorized', 403);
        }

        $technician = Technician::where('user_id', $user->id)->first();

        if (!$technician) {
            return $this->sendError('Technician profile not found', 404);
        }

        $request->validate([
            'specialization' => 'sometimes|nullable|string|max:255',
            'experience_years' => 'sometimes|integer|min:0',
            'is_available' => 'sometimes|boolean',
        ]);

        $technician->update($request->only([
            'specialization', 'experience_years', 'is_available',
        ]));

        return $this->sendResponse($technician->fresh()->load('user'), 'Profile updated successfully');
    }
}
