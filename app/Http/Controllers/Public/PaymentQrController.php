<?php

namespace App\Http\Controllers\Public;

use App\Enums\BusinessStatus;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Models\Business;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentQrController extends Controller
{
    public function show(Business $business, string $method): StreamedResponse
    {
        if ($business->status !== BusinessStatus::Active) {
            abort(404);
        }

        $parsed = PaymentMethod::tryFrom($method);
        if ($parsed === null || ! $parsed->requiresQrProof()) {
            abort(404);
        }

        $path = $business->paymentQrPathFor($parsed);
        if (! is_string($path) || $path === '' || str_contains($path, '..')) {
            abort(404);
        }

        if (! Storage::disk()->exists($path)) {
            abort(404);
        }

        return Storage::disk()->response($path, null, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'public, max-age=300',
        ]);
    }
}
