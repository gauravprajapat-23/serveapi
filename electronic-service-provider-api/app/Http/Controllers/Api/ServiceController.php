<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Services\ActivityLogService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ServiceController extends Controller
{
    use ApiResponse;

    public function index(Request $request)
    {
        $query = Service::with('category');

        // Public sees only active; admin sees all by default
        $user = $request->user();
        $isAdmin = $user && $user->role === 'admin';
        if (!$isAdmin) {
            $query->where('is_active', true);
        } elseif ($request->filled('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        // Search by name or description
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('service_name', 'LIKE', "%{$search}%")
                    ->orWhere('short_description', 'LIKE', "%{$search}%")
                    ->orWhere('description', 'LIKE', "%{$search}%");
            });
        }

        // Filter by category
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        // Filter by price range
        if ($request->filled('min_price')) {
            $query->where('base_price', '>=', $request->min_price);
        }
        if ($request->filled('max_price')) {
            $query->where('base_price', '<=', $request->max_price);
        }

        // Filter by duration range (minutes)
        if ($request->filled('min_duration')) {
            $query->where('estimated_duration_minutes', '>=', $request->min_duration);
        }
        if ($request->filled('max_duration')) {
            $query->where('estimated_duration_minutes', '<=', $request->max_duration);
        }

        // Filter by featured
        if ($request->boolean('featured')) {
            $query->where('is_featured', true);
        }

        // Sort
        $sortBy = $request->get('sort_by', 'service_name');
        $sortDir = $request->get('sort_dir', 'asc');

        $allowedSorts = ['service_name', 'base_price', 'estimated_duration_minutes', 'created_at', 'updated_at'];
        if (in_array($sortBy, $allowedSorts)) {
            $query->orderBy($sortBy, $sortDir === 'desc' ? 'desc' : 'asc');
        } else {
            $query->orderBy('service_name', 'asc');
        }

        $services = $query->paginate($request->get('per_page', 15));

        return $this->sendPaginated($services, 'Services retrieved successfully');
    }

    public function show(Request $request, string $id)
    {
        $service = Service::with(['category', 'images'])
            ->where('id', $id)
            ->where('is_active', true)
            ->first();

        if (!$service) {
            return $this->sendError('Service not found', 404);
        }

        return $this->sendResponse($service, 'Service retrieved successfully');
    }

    public function featured(Request $request)
    {
        $services = Service::with('category')
            ->where('is_active', true)
            ->where('is_featured', true)
            ->orderBy('service_name')
            ->get();

        return $this->sendResponse($services, 'Featured services retrieved successfully');
    }

    public function store(Request $request)
    {
        if ($request->user()->role !== 'admin') {
            return $this->sendError('Unauthorized', 403);
        }

        $request->validate([
            'category_id' => 'required|exists:service_categories,id',
            'service_name' => 'required|string|max:200|unique:services,service_name',
            'short_description' => 'sometimes|nullable|string|max:255',
            'description' => 'sometimes|nullable|string',
            'whats_included' => 'sometimes|nullable|array',
            'process_steps' => 'sometimes|nullable|array',
            'faq_items' => 'sometimes|nullable|array',
            'cities_available' => 'sometimes|nullable|string|max:255',
            'base_price' => 'required|numeric|min:0',
            'estimated_duration_minutes' => 'sometimes|nullable|integer|min:0',
            'thumbnail_image' => 'sometimes|nullable|string|max:255',
            'is_featured' => 'sometimes|boolean',
            'is_active' => 'sometimes|boolean',
        ]);

        $service = Service::create([
            'category_id' => $request->category_id,
            'service_name' => $request->service_name,
            'slug' => Str::slug($request->service_name),
            'short_description' => $request->short_description,
            'description' => $request->description,
            'whats_included' => $request->whats_included,
            'process_steps' => $request->process_steps,
            'faq_items' => $request->faq_items,
            'cities_available' => $request->cities_available,
            'base_price' => $request->base_price,
            'estimated_duration_minutes' => $request->estimated_duration_minutes,
            'thumbnail_image' => $request->thumbnail_image,
            'is_featured' => $request->boolean('is_featured', false),
            'is_active' => $request->boolean('is_active', true),
        ]);

        app(ActivityLogService::class)->log(
            adminId: $request->user()->id,
            action: 'created',
            moduleName: 'services',
            recordId: $service->id,
            description: "Created service: {$service->service_name}",
            ipAddress: $request->ip()
        );

        return $this->sendResponse($service, 'Service created successfully', 201);
    }

    public function update(Request $request, string $id)
    {
        if ($request->user()->role !== 'admin') {
            return $this->sendError('Unauthorized', 403);
        }

        $service = Service::find($id);

        if (!$service) {
            return $this->sendError('Service not found', 404);
        }

        $request->validate([
            'category_id' => 'sometimes|required|exists:service_categories,id',
            'service_name' => 'sometimes|required|string|max:200|unique:services,service_name,' . $id,
            'short_description' => 'sometimes|nullable|string|max:255',
            'description' => 'sometimes|nullable|string',
            'whats_included' => 'sometimes|nullable|array',
            'process_steps' => 'sometimes|nullable|array',
            'faq_items' => 'sometimes|nullable|array',
            'cities_available' => 'sometimes|nullable|string|max:255',
            'base_price' => 'sometimes|required|numeric|min:0',
            'estimated_duration_minutes' => 'sometimes|nullable|integer|min:0',
            'thumbnail_image' => 'sometimes|nullable|string|max:255',
            'is_featured' => 'sometimes|boolean',
            'is_active' => 'sometimes|boolean',
        ]);

        $data = $request->only([
            'category_id', 'short_description', 'description', 'whats_included',
            'process_steps', 'faq_items', 'cities_available', 'base_price',
            'estimated_duration_minutes', 'thumbnail_image', 'is_featured', 'is_active',
        ]);

        if ($request->filled('service_name')) {
            $data['service_name'] = $request->service_name;
            $data['slug'] = Str::slug($request->service_name);
        }

        $service->update($data);

        app(ActivityLogService::class)->log(
            adminId: $request->user()->id,
            action: 'updated',
            moduleName: 'services',
            recordId: $service->id,
            description: "Updated service: {$service->service_name}",
            ipAddress: $request->ip()
        );

        return $this->sendResponse($service->fresh()->load('category'), 'Service updated successfully');
    }

    public function destroy(Request $request, string $id)
    {
        if ($request->user()->role !== 'admin') {
            return $this->sendError('Unauthorized', 403);
        }

        $service = Service::find($id);

        if (!$service) {
            return $this->sendError('Service not found', 404);
        }

        $service->update(['is_active' => false]);

        app(ActivityLogService::class)->log(
            adminId: $request->user()->id,
            action: 'deleted',
            moduleName: 'services',
            recordId: $service->id,
            description: "Deactivated service: {$service->service_name}",
            ipAddress: $request->ip()
        );

        return $this->sendResponse(null, 'Service deactivated successfully');
    }
}
