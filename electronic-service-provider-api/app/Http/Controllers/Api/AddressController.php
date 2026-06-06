<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Address;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class AddressController extends Controller
{
    use ApiResponse;

    public function index(Request $request)
    {
        $addresses = Address::where('user_id', $request->user()->id)
            ->orderByDesc('is_default')
            ->orderByDesc('created_at')
            ->get();

        return $this->sendResponse($addresses, 'Addresses retrieved successfully');
    }

    public function store(Request $request)
    {
        $request->validate([
            'label' => 'sometimes|nullable|string|max:100',
            'address_line1' => 'required|string|max:255',
            'address_line2' => 'sometimes|nullable|string|max:255',
            'landmark' => 'sometimes|nullable|string|max:255',
            'city' => 'required|string|max:100',
            'state' => 'required|string|max:100',
            'country' => 'sometimes|string|max:100',
            'pincode' => 'required|string|max:20',
            'latitude' => 'sometimes|nullable|numeric|between:-90,90',
            'longitude' => 'sometimes|nullable|numeric|between:-180,180',
            'is_default' => 'sometimes|boolean',
        ]);

        $userId = $request->user()->id;

        if ($request->boolean('is_default')) {
            Address::where('user_id', $userId)->update(['is_default' => false]);
        }

        $address = Address::create([
            'user_id' => $userId,
            'label' => $request->label,
            'address_line1' => $request->address_line1,
            'address_line2' => $request->address_line2,
            'landmark' => $request->landmark,
            'city' => $request->city,
            'state' => $request->state,
            'country' => $request->country ?? 'India',
            'pincode' => $request->pincode,
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
            'is_default' => $request->boolean('is_default', false),
        ]);

        return $this->sendResponse($address, 'Address created successfully', 201);
    }

    public function show(Request $request, string $id)
    {
        $address = Address::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->first();

        if (!$address) {
            return $this->sendError('Address not found', 404);
        }

        return $this->sendResponse($address, 'Address retrieved successfully');
    }

    public function update(Request $request, string $id)
    {
        $address = Address::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->first();

        if (!$address) {
            return $this->sendError('Address not found', 404);
        }

        $request->validate([
            'label' => 'sometimes|nullable|string|max:100',
            'address_line1' => 'sometimes|required|string|max:255',
            'address_line2' => 'sometimes|nullable|string|max:255',
            'landmark' => 'sometimes|nullable|string|max:255',
            'city' => 'sometimes|required|string|max:100',
            'state' => 'sometimes|required|string|max:100',
            'country' => 'sometimes|string|max:100',
            'pincode' => 'sometimes|required|string|max:20',
            'latitude' => 'sometimes|nullable|numeric|between:-90,90',
            'longitude' => 'sometimes|nullable|numeric|between:-180,180',
            'is_default' => 'sometimes|boolean',
        ]);

        if ($request->boolean('is_default')) {
            Address::where('user_id', $request->user()->id)
                ->where('id', '!=', $id)
                ->update(['is_default' => false]);
        }

        $address->update($request->only([
            'label', 'address_line1', 'address_line2', 'landmark',
            'city', 'state', 'country', 'pincode', 'latitude', 'longitude', 'is_default',
        ]));

        return $this->sendResponse($address->fresh(), 'Address updated successfully');
    }

    public function destroy(Request $request, string $id)
    {
        $address = Address::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->first();

        if (!$address) {
            return $this->sendError('Address not found', 404);
        }

        $address->delete();

        return $this->sendResponse(null, 'Address deleted successfully');
    }
}
