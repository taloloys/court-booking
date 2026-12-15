<?php

namespace App\Livewire\Public;

use App\Models\Business;
use App\Models\BusinessCategory;
use App\Services\ShowroomMediaService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Facility Showroom — Explore Spaces & Amenities | myreservation.space')]
class FacilityShowroom extends Component
{
    #[Url(except: 'all')]
    public string $category = 'all';

    public string $search = '';

    public function setCategory(string $slug): void
    {
        $this->category = trim($slug) !== '' ? trim($slug) : 'all';
    }

    public function clearFilters(): void
    {
        $this->category = 'all';
        $this->search = '';
    }

    public function render(ShowroomMediaService $showroomService): View
    {
        $categories = BusinessCategory::query()
            ->active()
            ->ordered()
            ->get();

        $businessesQuery = Business::query()
            ->active()
            ->with(['businessCategory', 'activeUnits'])
            ->orderBy('name');

        if ($this->category !== 'all') {
            $businessesQuery->whereHas('businessCategory', fn ($q) => $q->where('slug', $this->category));
        }

        $needle = trim($this->search);
        if ($needle !== '') {
            $like = '%'.mb_strtolower($needle).'%';
            $businessesQuery->where(function ($q) use ($like): void {
                $q->whereRaw('LOWER(name) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(address) LIKE ?', [$like])
                    ->orWhereRaw("LOWER(COALESCE(description, '')) LIKE ?", [$like]);
            });
        }

        $facilities = $businessesQuery
            ->get()
            ->map(function (Business $business) use ($showroomService): ?array {
                $visiblePhotos = $showroomService->visiblePhotos($business);
                if ($visiblePhotos === []) {
                    return null;
                }

                $unitsById = $business->activeUnits->keyBy('id');
                $slides = array_map(
                    function (array $photo) use ($business, $unitsById): array {
                        $unit = $photo['bookable_unit_id'] ? $unitsById->get($photo['bookable_unit_id']) : null;

                        return [
                            'id' => $photo['id'],
                            'url' => route('businesses.showroom-photo', [
                                'business' => $business->slug,
                                'photoId' => $photo['id'],
                            ]),
                            'caption' => $photo['caption'] !== '' ? $photo['caption'] : $business->name,
                            'category' => $photo['category'],
                            'unit_name' => $unit?->name,
                            'unit_capacity' => $unit?->capacity,
                            'unit_rate' => $unit?->formattedRate(),
                        ];
                    },
                    $visiblePhotos,
                );

                return [
                    'business' => $business,
                    'slides' => array_values($slides),
                    'starting_rate' => $business->startingRate(),
                    'units_count' => $business->activeUnits->count(),
                ];
            })
            ->filter()
            ->values();

        return view('livewire.public.facility-showroom', [
            'facilities' => $facilities,
            'categories' => $categories,
            'totalSlides' => $facilities->sum(static fn (array $f): int => count($f['slides'])),
        ]);
    }
}
