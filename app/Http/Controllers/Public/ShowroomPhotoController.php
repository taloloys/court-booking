<?php

namespace App\Http\Controllers\Public;

use App\Enums\BusinessStatus;
use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\User;
use App\Services\ShowroomMediaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ShowroomPhotoController extends Controller
{
    public function show(
        Request $request,
        Business $business,
        string $photoId,
        ShowroomMediaService $showroomService,
    ): StreamedResponse {
        $actor = $request->user();
        $canManage = $actor instanceof User && $actor->canManageBusiness($business->id);

        if ($business->status !== BusinessStatus::Active && ! $canManage) {
            abort(404);
        }

        $photo = $showroomService->findPhoto($business, $photoId);
        if ($photo === null) {
            abort(404);
        }

        if (! $photo['is_visible'] && ! $canManage) {
            abort(404);
        }

        $path = $photo['path'];
        if ($path === '' || str_contains($path, '..') || ! Storage::disk()->exists($path)) {
            abort(404);
        }

        return Storage::disk()->response($path, null, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => $photo['is_visible'] ? 'public, max-age=86400' : 'private, no-store',
        ]);
    }
}
