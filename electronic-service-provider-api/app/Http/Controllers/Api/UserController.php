<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    use ApiResponse;

    public function index(Request $request)
    {
        if ($request->user()->role !== 'admin') {
            return $this->sendError('Forbidden', 403);
        }

        $query = User::query();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        $sortBy = $request->get('sort_by', 'created_at');
        $sortDir = $request->get('sort_dir', 'desc');

        $allowedSorts = ['full_name', 'email', 'role', 'created_at', 'last_login_at'];
        if (in_array($sortBy, $allowedSorts)) {
            $query->orderBy($sortBy, $sortDir === 'asc' ? 'asc' : 'desc');
        } else {
            $query->orderBy('created_at', 'desc');
        }

        $users = $query->paginate($request->get('per_page', 20));

        return $this->sendPaginated($users, 'Users retrieved successfully');
    }

    public function show(Request $request, string $id)
    {
        if ($request->user()->role !== 'admin' && (string)$request->user()->id !== $id) {
            return $this->sendError('Forbidden', 403);
        }

        $user = User::findOrFail($id);

        return $this->sendResponse($user, 'User retrieved successfully');
    }

    public function update(Request $request, string $id)
    {
        if ($request->user()->role !== 'admin' && (string)$request->user()->id !== $id) {
            return $this->sendError('Forbidden', 403);
        }

        $isAdmin = $request->user()->role === 'admin';

        $request->validate(array_merge([
            'full_name' => 'sometimes|required|string|max:150',
            'email' => 'sometimes|required|string|email|max:150|unique:users,email,' . $id,
            'phone' => 'sometimes|required|string|max:20|unique:users,phone,' . $id,
            'profile_image' => 'sometimes|nullable|string|max:255',
            'password' => 'sometimes|string|min:8',
        ], $isAdmin ? [
            'role' => 'sometimes|in:customer,technician,admin',
            'is_active' => 'sometimes|boolean',
        ] : []));

        $user = User::findOrFail($id);

        $data = $request->only('full_name', 'email', 'phone', 'profile_image');

        if ($request->filled('password')) {
            $data['password_hash'] = Hash::make($request->password);
        }

        if ($isAdmin) {
            if ($request->filled('role')) $data['role'] = $request->role;
            if ($request->has('is_active')) $data['is_active'] = $request->boolean('is_active');
        }

        $user->update($data);

        if ($isAdmin) {
            app(ActivityLogService::class)->log(
                adminId: $request->user()->id,
                action: 'updated',
                moduleName: 'users',
                recordId: $user->id,
                description: "Updated user: {$user->full_name}",
                ipAddress: $request->ip()
            );
        }

        return $this->sendResponse(['user' => $user], 'User updated successfully');
    }

    public function destroy(Request $request, string $id)
    {
        if ($request->user()->role !== 'admin') {
            return $this->sendError('Forbidden', 403);
        }

        $user = User::findOrFail($id);
        $userName = $user->full_name;
        $user->delete();

        app(ActivityLogService::class)->log(
            adminId: $request->user()->id,
            action: 'deleted',
            moduleName: 'users',
            recordId: (int) $id,
            description: "Deleted user: {$userName}",
            ipAddress: $request->ip()
        );

        return $this->sendResponse(null, 'User deleted successfully');
    }
}
