<?php

namespace App\Livewire\Owner;

use App\Http\Middleware\EnsureOwnerHasBusinessAccess;
use App\Models\Business;
use App\Models\User;
use App\Services\ShowroomMediaService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.staff')]
class OwnerShowroom extends Component
{
    use WithFileUploads;

    #[Locked]
    public Business $business;

    public mixed $photoUpload = null;

    public string $caption = '';

    public string $category = 'Main Lounge';

    public ?int $unitId = null;

    public bool $isVisible = true;

    public ?string $editingPhotoId = null;

    public string $editCaption = '';

    public string $editCategory = 'Main Lounge';

    public ?int $editUnitId = null;

    public ?string $errorMessage = null;

    public function mount(): void
    {
        $this->business = $this->resolveBusiness();
        $this->authorizeOwnerAction();
    }

    public function uploadPhoto(ShowroomMediaService $showroomService): void
    {
        $actor = $this->authorizeOwnerAction();
        $this->errorMessage = null;

        $this->validate([
            'photoUpload' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'caption' => ['required', 'string', 'min:2', 'max:160'],
            'category' => ['required', 'string', 'min:2', 'max:60'],
            'unitId' => ['nullable', 'integer'],
        ], [
            'photoUpload.required' => 'Please choose a picture to upload.',
            'photoUpload.image' => 'Uploaded file must be a valid image (JPG, PNG, or WebP).',
            'photoUpload.mimes' => 'Picture must be JPG, PNG, or WebP.',
            'photoUpload.max' => 'Picture must be 5MB or smaller.',
            'caption.required' => 'Enter a short caption for this facility picture.',
        ]);

        try {
            $showroomService->addPhoto(
                actor: $actor,
                business: $this->business,
                file: $this->photoUpload,
                caption: $this->caption,
                category: $this->category,
                bookableUnitId: $this->unitId ?: null,
                isVisible: $this->isVisible,
            );

            $this->business->refresh();
            $this->photoUpload = null;
            $this->caption = '';
            $this->unitId = null;
            $this->isVisible = true;
            $this->dispatch('rally-toast', message: 'Showroom picture uploaded.');
        } catch (\Throwable $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function startEdit(string $photoId, ShowroomMediaService $showroomService): void
    {
        $this->authorizeOwnerAction();
        $this->errorMessage = null;

        $photo = $showroomService->findPhoto($this->business->fresh(), $photoId);
        if ($photo === null) {
            return;
        }

        $this->editingPhotoId = $photo['id'];
        $this->editCaption = $photo['caption'];
        $this->editCategory = $photo['category'];
        $this->editUnitId = $photo['bookable_unit_id'];
    }

    public function cancelEdit(): void
    {
        $this->editingPhotoId = null;
        $this->resetValidation(['editCaption', 'editCategory']);
    }

    public function saveEdit(ShowroomMediaService $showroomService): void
    {
        $actor = $this->authorizeOwnerAction();
        if ($this->editingPhotoId === null) {
            return;
        }

        $this->validate([
            'editCaption' => ['required', 'string', 'min:2', 'max:160'],
            'editCategory' => ['required', 'string', 'min:2', 'max:60'],
            'editUnitId' => ['nullable', 'integer'],
        ]);

        try {
            $showroomService->updatePhoto(
                actor: $actor,
                business: $this->business,
                photoId: $this->editingPhotoId,
                caption: $this->editCaption,
                category: $this->editCategory,
                bookableUnitId: $this->editUnitId ?: null,
            );

            $this->business->refresh();
            $this->editingPhotoId = null;
            $this->dispatch('rally-toast', message: 'Showroom picture updated.');
        } catch (\Throwable $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function toggleVisibility(string $photoId, ShowroomMediaService $showroomService): void
    {
        $actor = $this->authorizeOwnerAction();

        try {
            $visible = $showroomService->toggleVisibility($actor, $this->business, $photoId);
            $this->business->refresh();
            $this->dispatch('rally-toast', message: $visible ? 'Picture is now visible in public Showroom.' : 'Picture hidden from public Showroom.');
        } catch (\Throwable $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function reorder(string $photoId, string $direction, ShowroomMediaService $showroomService): void
    {
        $actor = $this->authorizeOwnerAction();
        $showroomService->reorderPhoto($actor, $this->business, $photoId, $direction);
        $this->business->refresh();
    }

    public function deletePhoto(string $photoId, ShowroomMediaService $showroomService): void
    {
        $actor = $this->authorizeOwnerAction();
        $showroomService->deletePhoto($actor, $this->business, $photoId);
        $this->business->refresh();

        if ($this->editingPhotoId === $photoId) {
            $this->editingPhotoId = null;
        }

        $this->dispatch('rally-toast', message: 'Showroom picture deleted.');
    }

    public function render(ShowroomMediaService $showroomService): View
    {
        $this->authorizeOwnerAction();
        $this->business->refresh();

        $photos = $showroomService->allPhotos($this->business);
        $unitsById = $this->business->bookableUnits()->orderBy('name')->get()->keyBy('id');
        $visibleSlides = array_values(array_map(
            fn (array $p): array => [
                'id' => $p['id'],
                'url' => route('businesses.showroom-photo', [
                    'business' => $this->business->slug,
                    'photoId' => $p['id'],
                ]),
                'caption' => $p['caption'],
                'category' => $p['category'],
            ],
            array_filter($photos, static fn (array $p): bool => $p['is_visible']),
        ));

        return view('livewire.owner.owner-showroom', [
            'photos' => $photos,
            'maxPhotos' => ShowroomMediaService::MAX_PHOTOS_PER_BUSINESS,
            'remainingSlots' => max(0, ShowroomMediaService::MAX_PHOTOS_PER_BUSINESS - count($photos)),
            'categories' => ShowroomMediaService::DEFAULT_CATEGORIES,
            'unitsById' => $unitsById,
            'visibleSlides' => $visibleSlides,
        ])->layoutData([
            'portal' => 'owner',
            'title' => "Showroom Pictures — {$this->business->name} | myreservation.space",
            'businessName' => $this->business->name,
            'subscriptionBadge' => $this->business->subscriptionBadgeText(),
        ]);
    }

    private function authorizeOwnerAction(): User
    {
        /** @var User $actor */
        $actor = auth()->user();
        EnsureOwnerHasBusinessAccess::assertCanManageBusiness($actor, $this->business->id);

        if (! $actor->isSuperAdmin() && $this->business->fresh()->isSubscriptionSuspended()) {
            abort(403, 'Subscription suspended.');
        }

        return $actor;
    }

    private function resolveBusiness(): Business
    {
        /** @var User $user */
        $user = auth()->user();

        if ($user->isSuperAdmin()) {
            return Business::query()->firstOrFail();
        }

        if ($user->business_id === null) {
            abort(403);
        }

        return Business::query()->findOrFail($user->business_id);
    }
}
