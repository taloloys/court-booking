<?php

namespace App\Livewire\Public;

use App\Enums\CourtEnvironment;
use App\Models\Venue;
use App\Services\SlotAvailabilityService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('RALLY — Find Pickleball Courts')]
class VenueDirectory extends Component
{
    #[Url(except: '')]
    public string $search = '';

    #[Url(except: 'all')]
    public string $environment = 'all';

    #[Url(except: '')]
    public string $date = '';

    public function mount(): void
    {
        $this->date = $this->resolveValidDate($this->date);
    }

    public function setEnvironment(string $environment): void
    {
        if (in_array($environment, ['all', CourtEnvironment::Indoor->value, CourtEnvironment::Outdoor->value], true)) {
            $this->environment = $environment;
        }
    }

    public function selectDate(string $date): void
    {
        $this->date = $this->resolveValidDate($date);
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->environment = 'all';
        $this->date = CarbonImmutable::now('Asia/Manila')->toDateString();
    }

    public function render(SlotAvailabilityService $availabilityService): View
    {
        $selectedDate = $this->resolveValidDate($this->date);
        $this->date = $selectedDate;

        $venuesQuery = Venue::query()
            ->active()
            ->with(['activeCourts'])
            ->orderBy('name');

        if (in_array($this->environment, [CourtEnvironment::Indoor->value, CourtEnvironment::Outdoor->value], true)) {
            $venuesQuery->whereHas('activeCourts', fn ($q) => $q->where('environment', $this->environment));
        }

        $trimmedSearch = trim($this->search);
        if ($trimmedSearch !== '') {
            $like = '%'.mb_strtolower($trimmedSearch).'%';
            $venuesQuery->where(function ($query) use ($like): void {
                $query->whereRaw('LOWER(name) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(address) LIKE ?', [$like])
                    ->orWhereHas('activeCourts', fn ($courtQuery) => $courtQuery
                        ->whereRaw('LOWER(surface) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(environment) LIKE ?', [$like]));
            });
        }

        $venues = $venuesQuery->get();
        $openCounts = $availabilityService->countOpenSlotsByVenueForDate($venues, $selectedDate);

        $today = CarbonImmutable::now('Asia/Manila')->startOfDay();
        $dateChips = [];
        for ($i = 0; $i < 7; $i++) {
            $day = $today->addDays($i);
            $dateChips[] = [
                'value' => $day->toDateString(),
                'top' => match ($i) {
                    0 => 'Today',
                    1 => 'Tomorrow',
                    default => $day->format('D'),
                },
                'bottom' => $day->format('M j'),
            ];
        }

        return view('livewire.public.venue-directory', [
            'venues' => $venues,
            'openCounts' => $openCounts,
            'dateChips' => $dateChips,
            'selectedDateLabel' => CarbonImmutable::parse($selectedDate, 'Asia/Manila')->format('D, M j, Y'),
            'totalActiveVenues' => Venue::query()->active()->count(),
        ]);
    }

    private function resolveValidDate(string $raw): string
    {
        $today = CarbonImmutable::now('Asia/Manila')->startOfDay();
        $maxDate = $today->addDays(14);

        if ($raw === '') {
            return $today->toDateString();
        }

        try {
            $parsed = CarbonImmutable::parse($raw, 'Asia/Manila')->startOfDay();
        } catch (\Throwable) {
            return $today->toDateString();
        }

        if ($parsed->lessThan($today) || $parsed->greaterThan($maxDate)) {
            return $today->toDateString();
        }

        return $parsed->toDateString();
    }
}
