<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ServiceCategory;
use App\Services\ActivityLogService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ServiceCategoryController extends Controller
{
    use ApiResponse;

    public function index(Request $request)
    {
        $query = ServiceCategory::withCount(['services' => function ($q) {
            $q->where('is_active', true);
        }]);

        // Filter by active status (admin can see all)
        $user = $request->user();
        if ($user && $user->role === 'admin' && $request->boolean('all')) {
            // Show all categories including inactive
        } else {
            $query->where('is_active', true);
        }

        // Search by name
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                    ->orWhere('description', 'LIKE', "%{$search}%");
            });
        }

        // Sort
        $sortBy = $request->get('sort_by', 'name');
        $sortDir = $request->get('sort_dir', 'asc');

        $allowedSorts = ['name', 'created_at', 'updated_at'];
        if (in_array($sortBy, $allowedSorts)) {
            $query->orderBy($sortBy, $sortDir === 'desc' ? 'desc' : 'asc');
        } else {
            $query->orderBy('name', 'asc');
        }

        $categories = $query->paginate($request->get('per_page', 50));

        return $this->sendPaginated($categories, 'Categories retrieved successfully');
    }

    public function show(Request $request, string $id)
    {
        $category = ServiceCategory::withCount('services')
            ->with(['services' => function ($q) {
                $q->where('is_active', true)->orderBy('service_name');
            }])
            ->where('id', $id)
            ->where('is_active', true)
            ->first();

        if (!$category) {
            return $this->sendError('Category not found', 404);
        }

        return $this->sendResponse($category, 'Category retrieved successfully');
    }

    public function store(Request $request)
    {
        if ($request->user()->role !== 'admin') {
            return $this->sendError('Unauthorized', 403);
        }

        $request->validate([
            'name' => 'required|string|max:150|unique:service_categories,name',
            'description' => 'sometimes|nullable|string',
            'icon' => 'sometimes|nullable|string|max:255',
            'banner_image' => 'sometimes|nullable|string|max:255',
            'is_active' => 'sometimes|boolean',
        ]);

        $category = ServiceCategory::create([
            'name' => $request->name,
            'slug' => Str::slug($request->name),
            'description' => $request->description,
            'icon' => $request->icon,
            'banner_image' => $request->banner_image,
            'is_active' => $request->boolean('is_active', true),
        ]);

        app(ActivityLogService::class)->log(
            adminId: $request->user()->id,
            action: 'created',
            moduleName: 'service_categories',
            recordId: $category->id,
            description: "Created service category: {$category->name}",
            ipAddress: $request->ip()
        );

        return $this->sendResponse($category, 'Category created successfully', 201);
    }

    public function update(Request $request, string $id)
    {
        if ($request->user()->role !== 'admin') {
            return $this->sendError('Unauthorized', 403);
        }

        $category = ServiceCategory::find($id);

        if (!$category) {
            return $this->sendError('Category not found', 404);
        }

        $request->validate([
            'name' => 'sometimes|required|string|max:150|unique:service_categories,name,' . $id,
            'description' => 'sometimes|nullable|string',
            'icon' => 'sometimes|nullable|string|max:255',
            'banner_image' => 'sometimes|nullable|string|max:255',
            'is_active' => 'sometimes|boolean',
        ]);

        $data = $request->only('name', 'description', 'icon', 'banner_image', 'is_active');

        if ($request->filled('name')) {
            $data['slug'] = Str::slug($request->name);
        }

        $category->update($data);

        app(ActivityLogService::class)->log(
            adminId: $request->user()->id,
            action: 'updated',
            moduleName: 'service_categories',
            recordId: $category->id,
            description: "Updated service category: {$category->name}",
            ipAddress: $request->ip()
        );

        return $this->sendResponse($category->fresh(), 'Category updated successfully');
    }

    public function destroy(Request $request, string $id)
    {
        if ($request->user()->role !== 'admin') {
            return $this->sendError('Unauthorized', 403);
        }

        $category = ServiceCategory::find($id);

        if (!$category) {
            return $this->sendError('Category not found', 404);
        }

        if ($category->services()->count() > 0) {
            return $this->sendError('Cannot delete category with associated services', 422);
        }

        $category->delete();

        app(ActivityLogService::class)->log(
            adminId: $request->user()->id,
            action: 'deleted',
            moduleName: 'service_categories',
            recordId: $category->id,
            description: "Deleted service category: {$category->name}",
            ipAddress: $request->ip()
        );

        return $this->sendResponse(null, 'Category deleted successfully');
    }
}
