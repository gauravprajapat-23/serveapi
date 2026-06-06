<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ServiceImage;
use App\Models\TechnicianDocument;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class UploadController extends Controller
{
    use ApiResponse;

    /**
     * Upload profile image for authenticated user.
     */
    public function uploadProfileImage(Request $request)
    {
        $request->validate([
            'image' => 'required|file|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        $file = $request->file('image');
        $filename = 'profile_' . $request->user()->id . '_' . time() . '.' . $file->getClientOriginalExtension();

        $path = $file->storeAs('uploads/profiles', $filename, 'public');

        $request->user()->update(['profile_image' => $path]);

        return $this->sendResponse([
            'profile_image' => Storage::disk('public')->url($path),
        ], 'Profile image uploaded successfully');
    }

    /**
     * Upload image for a service (admin only).
     */
    public function uploadServiceImage(Request $request, string $serviceId)
    {
        if ($request->user()->role !== 'admin') {
            return $this->sendError('Unauthorized', 403);
        }

        $request->validate([
            'image' => 'required|file|image|mimes:jpg,jpeg,png,webp|max:5120',
            'is_primary' => 'sometimes|boolean',
        ]);

        $file = $request->file('image');
        $filename = 'service_' . $serviceId . '_' . time() . '.' . $file->getClientOriginalExtension();

        $path = $file->storeAs('uploads/services', $filename, 'public');

        $image = ServiceImage::create([
            'service_id' => $serviceId,
            'image_url' => Storage::disk('public')->url($path),
            'is_primary' => $request->boolean('is_primary', false),
        ]);

        return $this->sendResponse($image, 'Service image uploaded successfully', 201);
    }

    /**
     * Upload document for a technician (admin or own profile).
     */
    public function uploadTechnicianDocument(Request $request, string $technicianId)
    {
        $user = $request->user();

        if ($user->role !== 'admin') {
            $technician = \App\Models\Technician::where('id', $technicianId)
                ->where('user_id', $user->id)
                ->first();

            if (!$technician) {
                return $this->sendError('Unauthorized', 403);
            }
        }

        $request->validate([
            'document' => 'required|file|mimes:jpg,jpeg,png,pdf|max:10240',
            'document_type' => 'required|in:aadhaar,pan,license,certificate',
        ]);

        $file = $request->file('document');
        $filename = 'tech_doc_' . $technicianId . '_' . $request->document_type . '_' . time() . '.' . $file->getClientOriginalExtension();

        $path = $file->storeAs('uploads/technicians', $filename, 'public');

        $document = TechnicianDocument::create([
            'technician_id' => $technicianId,
            'document_type' => $request->document_type,
            'document_url' => Storage::disk('public')->url($path),
            'verification_status' => 'pending',
        ]);

        return $this->sendResponse($document, 'Document uploaded successfully', 201);
    }

    /**
     * Delete an uploaded file.
     */
    public function destroy(Request $request, string $type, string $id)
    {
        $user = $request->user();

        switch ($type) {
            case 'profile':
                if ((string)$user->id !== $id) {
                    return $this->sendError('Forbidden', 403);
                }
                $path = $user->profile_image;
                if ($path && Storage::disk('public')->exists($path)) {
                    Storage::disk('public')->delete($path);
                }
                $user->update(['profile_image' => null]);
                break;

            case 'service-image':
                if ($user->role !== 'admin') {
                    return $this->sendError('Unauthorized', 403);
                }
                $image = ServiceImage::find($id);
                if (!$image) {
                    return $this->sendError('Not found', 404);
                }
                $url = $image->image_url;
                $relativePath = str_replace(Storage::disk('public')->url('/'), '', $url);
                if (Storage::disk('public')->exists($relativePath)) {
                    Storage::disk('public')->delete($relativePath);
                }
                $image->delete();
                break;

            case 'technician-doc':
                $doc = TechnicianDocument::find($id);
                if (!$doc) {
                    return $this->sendError('Not found', 404);
                }
                if ($user->role !== 'admin' && $doc->technician->user_id !== $user->id) {
                    return $this->sendError('Forbidden', 403);
                }
                $url = $doc->document_url;
                $relativePath = str_replace(Storage::disk('public')->url('/'), '', $url);
                if (Storage::disk('public')->exists($relativePath)) {
                    Storage::disk('public')->delete($relativePath);
                }
                $doc->delete();
                break;

            default:
                return $this->sendError('Invalid type', 422);
        }

        return $this->sendResponse(null, 'File deleted successfully');
    }
}
