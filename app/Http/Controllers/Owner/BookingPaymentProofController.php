<?php

namespace App\Http\Controllers\Owner;

use App\Enums\StaffPermission;
use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureOwnerHasBusinessAccess;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BookingPaymentProofController extends Controller
{
    public function show(Request $request, Booking $booking): StreamedResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        EnsureOwnerHasBusinessAccess::assertCanPerformAction($actor, $booking->business_id, StaffPermission::VerifyQrPayments);

        $path = $booking->payment_proof_path;
        if (! is_string($path) || $path === '' || str_contains($path, '..')) {
            abort(404);
        }

        if (! Storage::disk()->exists($path)) {
            abort(404);
        }

        return Storage::disk()->response($path, null, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
