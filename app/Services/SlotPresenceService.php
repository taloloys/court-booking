<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

class SlotPresenceService
{
    public const DEFAULT_TTL_SECONDS = 45;

    /**
     * Sync an anonymous visitor's currently selected/active slots for a business and date.
     *
     * @param  array<int, string>  $selectedSlotKeys
     */
    public function syncViewerSelection(
        int $businessId,
        string $date,
        string $viewerToken,
        array $selectedSlotKeys,
        int $ttlSeconds = self::DEFAULT_TTL_SECONDS,
    ): void {
        if ($viewerToken === '') {
            return;
        }

        $cacheKey = $this->cacheKey($businessId, $date);
        $now = now()->timestamp;
        $expiresAt = $now + max(15, $ttlSeconds);

        /** @var array<string, array<string, int>> $bucket */
        $bucket = Cache::get($cacheKey, []);
        $selectedLookup = array_flip($selectedSlotKeys);

        foreach ($bucket as $slotKey => $viewers) {
            foreach ($viewers as $token => $expiry) {
                if ($expiry <= $now || ($token === $viewerToken && ! isset($selectedLookup[$slotKey]))) {
                    unset($bucket[$slotKey][$token]);
                }
            }

            if ($bucket[$slotKey] === []) {
                unset($bucket[$slotKey]);
            }
        }

        foreach ($selectedSlotKeys as $slotKey) {
            if (! isset($bucket[$slotKey])) {
                $bucket[$slotKey] = [];
            }
            $bucket[$slotKey][$viewerToken] = $expiresAt;
        }

        if ($bucket === []) {
            Cache::forget($cacheKey);

            return;
        }

        Cache::put($cacheKey, $bucket, now()->addSeconds(max(120, $ttlSeconds * 2)));
    }

    /**
     * Clear a specific viewer's presence from a business and date.
     */
    public function clearViewer(int $businessId, string $date, string $viewerToken): void
    {
        $this->syncViewerSelection($businessId, $date, $viewerToken, []);
    }

    /**
     * Return a map of [slotKey => count of OTHER active viewers] for a business and date.
     *
     * @return array<string, int>
     */
    public function otherViewerCounts(int $businessId, string $date, string $currentViewerToken): array
    {
        $cacheKey = $this->cacheKey($businessId, $date);
        $now = now()->timestamp;

        /** @var array<string, array<string, int>> $bucket */
        $bucket = Cache::get($cacheKey, []);
        $counts = [];

        foreach ($bucket as $slotKey => $viewers) {
            $otherCount = 0;
            foreach ($viewers as $token => $expiry) {
                if ($expiry > $now && $token !== $currentViewerToken) {
                    $otherCount++;
                }
            }

            if ($otherCount > 0) {
                $counts[$slotKey] = $otherCount;
            }
        }

        return $counts;
    }

    private function cacheKey(int $businessId, string $date): string
    {
        return "slot_presence:b{$businessId}:d{$date}";
    }
}
