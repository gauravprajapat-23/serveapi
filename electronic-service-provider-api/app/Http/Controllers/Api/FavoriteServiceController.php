<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FavoriteService;
use App\Models\Service;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class FavoriteServiceController extends Controller
{
    use ApiResponse;

    public function index(Request $request)
    {
        $favorites = FavoriteService::where('user_id', $request->user()->id)
            ->with('service.category')
            ->get()
            ->pluck('service');

        return $this->sendResponse($favorites, 'Favorites retrieved successfully');
    }

    public function toggle(Request $request, $serviceId)
    {
        $userId = $request->user()->id;

        $existing = FavoriteService::where('user_id', $userId)
            ->where('service_id', $serviceId)
            ->first();

        if ($existing) {
            $existing->delete();

            return $this->sendResponse(['is_favorited' => false], 'Service removed from favorites');
        }

        FavoriteService::create([
            'user_id' => $userId,
            'service_id' => $serviceId,
            'created_at' => now(),
        ]);

        return $this->sendResponse(['is_favorited' => true], 'Service added to favorites', 201);
    }

    public function check(Request $request, $serviceId)
    {
        $isFavorited = FavoriteService::where('user_id', $request->user()->id)
            ->where('service_id', $serviceId)
            ->exists();

        return $this->sendResponse(['is_favorited' => $isFavorited], 'Favorite status retrieved successfully');
    }
}
