<?php

namespace App\Services;

use App\Http\Middleware\EnsureOwnerHasBusinessAccess;
use App\Models\BookableUnit;
use App\Models\Business;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

class ShowroomMediaService
{
    public const DEFAULT_CATEGORIES = [
        'Main Lounge',
        'Private Rooms',
        'Dining & Event Spaces',
        'Amenities',
    ];

    public const MAX_PHOTOS_PER_BUSINESS = 5;

    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly ImageUploadService $imageUploadService,
    ) {}

    /**
     * Normalize and return all showroom photos for a business sorted by sort_order.
     *
     * @return array<int, array{
     *     id: string,
     *     path: string,
     *     caption: string,
     *     category: string,
     *     bookable_unit_id: ?int,
     *     is_visible: bool,
     *     sort_order: int
     * }>
     */
    public function allPhotos(Business $business): array
    {
        $raw = $business->gallery_photos;
        if (! is_array($raw) || $raw === []) {
            return [];
        }

        $normalized = [];
        foreach ($raw as $idx => $item) {
            if (! is_array($item) || empty($item['id']) || empty($item['path'])) {
                continue;
            }

            $normalized[] = [
                'id' => (string) $item['id'],
                'path' => (string) $item['path'],
                'caption' => (string) ($item['caption'] ?? ''),
                'category' => trim((string) ($item['category'] ?? '')) ?: 'Main Lounge',
                'bookable_unit_id' => isset($item['bookable_unit_id']) && $item['bookable_unit_id'] !== null && $item['bookable_unit_id'] !== ''
                    ? (int) $item['bookable_unit_id']
                    : null,
                'is_visible' => (bool) ($item['is_visible'] ?? true),
                'sort_order' => (int) ($item['sort_order'] ?? $idx),
            ];
        }

        usort($normalized, static fn (array $a, array $b): int => $a['sort_order'] <=> $b['sort_order']);

        return array_values($normalized);
    }

    /**
     * Return only visible showroom photos for public guests.
     *
     * @return array<int, array{
     *     id: string,
     *     path: string,
     *     caption: string,
     *     category: string,
     *     bookable_unit_id: ?int,
     *     is_visible: bool,
     *     sort_order: int
     * }>
     */
    public function visiblePhotos(Business $business): array
    {
        return array_values(array_filter(
            $this->allPhotos($business),
            static fn (array $photo): bool => $photo['is_visible'],
        ));
    }

    /**
     * @return array{
     *     id: string,
     *     path: string,
     *     caption: string,
     *     category: string,
     *     bookable_unit_id: ?int,
     *     is_visible: bool,
     *     sort_order: int
     * }|null
     */
    public function findPhoto(Business $business, string $photoId): ?array
    {
        foreach ($this->allPhotos($business) as $photo) {
            if ($photo['id'] === $photoId) {
                return $photo;
            }
        }

        return null;
    }

    /**
     * Upload and attach a new showroom photo for a business.
     *
     * @return array<string, mixed>
     */
    public function addPhoto(
        User $actor,
        Business $business,
        UploadedFile $file,
        string $caption,
        string $category,
        ?int $bookableUnitId = null,
        bool $isVisible = true,
    ): array {
        EnsureOwnerHasBusinessAccess::assertCanManageBusiness($actor, $business->id);

        $photos = $this->allPhotos($business);
        if (count($photos) >= self::MAX_PHOTOS_PER_BUSINESS) {
            throw new InvalidArgumentException('Maximum of '.self::MAX_PHOTOS_PER_BUSINESS.' showroom photos reached. Remove an existing photo first.');
        }

        $resolvedUnitId = $this->resolveBusinessUnitId($business, $bookableUnitId);
        $cleanCategory = trim($category) !== '' ? trim($category) : 'Main Lounge';
        $cleanCaption = trim($caption);
        $storedPath = $this->imageUploadService->store(
            file: $file,
            directory: "showroom-photos/business-{$business->id}",
            preset: ImageUploadService::PRESET_PHOTO,
        );

        $entry = [
            'id' => (string) Str::uuid(),
            'path' => $storedPath,
            'caption' => $cleanCaption,
            'category' => $cleanCategory,
            'bookable_unit_id' => $resolvedUnitId,
            'is_visible' => $isVisible,
            'sort_order' => count($photos),
        ];

        $photos[] = $entry;

        try {
            $this->persistPhotos($business, $photos);
        } catch (\Throwable $e) {
            Storage::disk()->delete($storedPath);
            throw $e;
        }

        $this->auditLogger->log(
            user: $actor,
            business: $business,
            action: 'showroom.photo_added',
            subject: "{$business->name} · {$cleanCategory}",
            newValues: [
                'photo_id' => $entry['id'],
                'category' => $cleanCategory,
                'caption' => $cleanCaption,
                'bookable_unit_id' => $resolvedUnitId,
                'is_visible' => $isVisible,
            ],
        );

        return $entry;
    }

    /**
     * Update caption, category, linked unit, or visibility of an existing showroom photo.
     *
     * @return array<string, mixed>
     */
    public function updatePhoto(
        User $actor,
        Business $business,
        string $photoId,
        string $caption,
        string $category,
        ?int $bookableUnitId = null,
    ): array {
        EnsureOwnerHasBusinessAccess::assertCanManageBusiness($actor, $business->id);

        $photos = $this->allPhotos($business);
        $resolvedUnitId = $this->resolveBusinessUnitId($business, $bookableUnitId);
        $cleanCategory = trim($category) !== '' ? trim($category) : 'Main Lounge';
        $cleanCaption = trim($caption);
        $updated = null;

        foreach ($photos as &$photo) {
            if ($photo['id'] === $photoId) {
                $photo['caption'] = $cleanCaption;
                $photo['category'] = $cleanCategory;
                $photo['bookable_unit_id'] = $resolvedUnitId;
                $updated = $photo;
                break;
            }
        }
        unset($photo);

        if ($updated === null) {
            throw new InvalidArgumentException('Showroom photo not found.');
        }

        $this->persistPhotos($business, $photos);

        $this->auditLogger->log(
            user: $actor,
            business: $business,
            action: 'showroom.photo_updated',
            subject: "{$business->name} · {$cleanCategory}",
            newValues: [
                'photo_id' => $photoId,
                'category' => $cleanCategory,
                'caption' => $cleanCaption,
                'bookable_unit_id' => $resolvedUnitId,
            ],
        );

        return $updated;
    }

    /**
     * Toggle public visibility of a showroom photo.
     */
    public function toggleVisibility(User $actor, Business $business, string $photoId): bool
    {
        EnsureOwnerHasBusinessAccess::assertCanManageBusiness($actor, $business->id);

        $photos = $this->allPhotos($business);
        $newState = null;

        foreach ($photos as &$photo) {
            if ($photo['id'] === $photoId) {
                $photo['is_visible'] = ! $photo['is_visible'];
                $newState = $photo['is_visible'];
                break;
            }
        }
        unset($photo);

        if ($newState === null) {
            throw new InvalidArgumentException('Showroom photo not found.');
        }

        $this->persistPhotos($business, $photos);

        $this->auditLogger->log(
            user: $actor,
            business: $business,
            action: 'showroom.photo_visibility_toggled',
            subject: "{$business->name} · Photo {$photoId}",
            newValues: ['photo_id' => $photoId, 'is_visible' => $newState],
        );

        return $newState;
    }

    /**
     * Move a showroom photo up or down in display order.
     */
    public function reorderPhoto(User $actor, Business $business, string $photoId, string $direction): void
    {
        EnsureOwnerHasBusinessAccess::assertCanManageBusiness($actor, $business->id);

        if (! in_array($direction, ['up', 'down'], true)) {
            return;
        }

        $photos = $this->allPhotos($business);
        $index = null;
        foreach ($photos as $i => $photo) {
            if ($photo['id'] === $photoId) {
                $index = $i;
                break;
            }
        }

        if ($index === null) {
            return;
        }

        $swapIndex = $direction === 'up' ? $index - 1 : $index + 1;
        if ($swapIndex < 0 || $swapIndex >= count($photos)) {
            return;
        }

        [$photos[$index], $photos[$swapIndex]] = [$photos[$swapIndex], $photos[$index]];
        $this->persistPhotos($business, $photos);
    }

    /**
     * Permanently delete a showroom photo from storage and the business gallery.
     */
    public function deletePhoto(User $actor, Business $business, string $photoId): void
    {
        EnsureOwnerHasBusinessAccess::assertCanManageBusiness($actor, $business->id);

        $photos = $this->allPhotos($business);
        $removed = null;
        $remaining = [];

        foreach ($photos as $photo) {
            if ($photo['id'] === $photoId) {
                $removed = $photo;

                continue;
            }
            $remaining[] = $photo;
        }

        if ($removed === null) {
            return;
        }

        $this->persistPhotos($business, $remaining);

        if (! str_contains($removed['path'], '..') && Storage::disk()->exists($removed['path'])) {
            Storage::disk()->delete($removed['path']);
        }

        $this->auditLogger->log(
            user: $actor,
            business: $business,
            action: 'showroom.photo_deleted',
            subject: "{$business->name} · {$removed['category']}",
            oldValues: ['photo_id' => $photoId, 'caption' => $removed['caption']],
        );
    }

    /**
     * @param  array<int, array<string, mixed>>  $photos
     */
    private function persistPhotos(Business $business, array $photos): void
    {
        $reindexed = [];
        foreach (array_values($photos) as $order => $photo) {
            $photo['sort_order'] = $order;
            $reindexed[] = $photo;
        }

        $business->update([
            'gallery_photos' => $reindexed,
        ]);
    }

    private function resolveBusinessUnitId(Business $business, ?int $unitId): ?int
    {
        if ($unitId === null || $unitId <= 0) {
            return null;
        }

        $exists = BookableUnit::query()
            ->where('business_id', $business->id)
            ->whereKey($unitId)
            ->exists();

        return $exists ? $unitId : null;
    }
}
