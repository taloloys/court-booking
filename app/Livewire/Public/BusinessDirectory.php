<?php

namespace App\Livewire\Public;

use App\Enums\BusinessCategory;
use App\Models\Business;
use App\Services\DirectorySearchParser;
use App\Services\SlotAvailabilityService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('myreservation.space — Book Courts, Rooms, Cafes & Spaces')]
class BusinessDirectory extends Component
{
    #[Url(except: '')]
    public string $search = '';

    #[Url(except: 'all')]
    public string $category = 'all';

    #[Url(except: '')]
    public string $date = '';

    #[Url(except: 'all')]
    public string $timeFilter = 'all';

    public bool $onlyAvailable = false;

    public function mount(): void
    {
        $this->date = $this->normalizeDateForUrl($this->date);
    }

    public function setCategory(string $category): void
    {
        $valid = array_merge(['all'], array_map(static fn (BusinessCategory $c) => $c->value, BusinessCategory::cases()));

        if (in_array($category, $valid, true)) {
            $this->category = $category;
        }
    }

    public function setTimeFilter(string $timeFilter): void
    {
        $allowed = ['all', 'morning', 'afternoon', 'evening', '09:00:00', '14:00:00', '17:00:00', '19:00:00'];
        if (in_array($timeFilter, $allowed, true)) {
            $this->timeFilter = $timeFilter;
        }
    }

    public function selectDate(string $date): void
    {
        $this->date = $this->normalizeDateForUrl($date);
    }

    public function updatedDate(string $value): void
    {
        $this->date = $this->normalizeDateForUrl($value);
    }

    public function clearSearch(): void
    {
        $this->search = '';
    }

    public function applySuggestedSearch(string $term): void
    {
        $this->search = trim($term);
        $this->category = 'all';
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->category = 'all';
        $this->timeFilter = 'all';
        $this->onlyAvailable = false;
        $this->date = '';
    }

    public function render(
        SlotAvailabilityService $availabilityService,
        DirectorySearchParser $searchParser,
    ): View {
        $today = CarbonImmutable::now('Asia/Manila')->startOfDay();
        $minDate = $today->toDateString();
        $maxDate = $today->addDays(14)->toDateString();

        $selectedDate = $this->resolveValidDate($this->date);
        $this->date = $selectedDate === $minDate ? '' : $selectedDate;

        $activeCountsByCategory = Business::query()
            ->active()
            ->selectRaw('category, COUNT(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category')
            ->map(static fn ($count): int => (int) $count)
            ->all();

        $totalActiveBusinesses = array_sum($activeCountsByCategory);

        $parsedSearch = $searchParser->parse($this->search, $today, 14);
        $effectiveDate = $parsedSearch['detected_date'] ?? $selectedDate;
        $effectiveTimeFilter = $this->timeFilter !== 'all'
            ? $this->timeFilter
            : ($parsedSearch['detected_time'] ?? 'all');

        $businesses = collect();
        $openCounts = [];
        $matchReasons = [];
        $didYouMeanSuggestions = [];

        if ($totalActiveBusinesses > 0) {
            $businessesQuery = Business::query()
                ->active()
                ->with(['activeUnits', 'activePromos'])
                ->orderBy('name');

            if ($this->category !== 'all' && BusinessCategory::tryFrom($this->category) !== null) {
                $businessesQuery->category($this->category);
            }

            foreach ($parsedSearch['keywords'] as $token) {
                $like = '%'.mb_strtolower($token).'%';
                $matchingCategories = $searchParser->matchingCategoryValues($token);

                $businessesQuery->where(function ($query) use ($like, $matchingCategories): void {
                    $query->whereRaw('LOWER(name) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(address) LIKE ?', [$like])
                        ->orWhereRaw("LOWER(COALESCE(description, '')) LIKE ?", [$like])
                        ->orWhereRaw('LOWER(unit_label) LIKE ?', [$like])
                        ->orWhereRaw("LOWER(COALESCE(session_label, '')) LIKE ?", [$like])
                        ->orWhereRaw('LOWER(category) LIKE ?', [$like])
                        ->orWhereHas('activeUnits', fn ($unitQuery) => $unitQuery
                            ->whereRaw('LOWER(name) LIKE ?', [$like])
                            ->orWhereRaw("LOWER(COALESCE(description, '')) LIKE ?", [$like]))
                        ->orWhereHas('activePromos', fn ($promoQuery) => $promoQuery
                            ->whereRaw('LOWER(title) LIKE ?', [$like])
                            ->orWhereRaw("LOWER(COALESCE(badge_text, '')) LIKE ?", [$like])
                            ->orWhereRaw("LOWER(COALESCE(description, '')) LIKE ?", [$like]));

                    if ($matchingCategories !== []) {
                        $query->orWhereIn('category', $matchingCategories);
                    }
                });
            }

            $businesses = $businessesQuery->get();
            $openCounts = $availabilityService->countOpenSlotsByBusinessForDate($businesses, $effectiveDate, $effectiveTimeFilter);

            if ($parsedSearch['detected_time'] !== null && $this->timeFilter === 'all') {
                $businesses = $businesses
                    ->filter(fn (Business $b) => ($openCounts[$b->id] ?? 0) > 0 && $b->hasActiveSubscription())
                    ->values();
            } else {
                // Automatically surface businesses with available slots first for the selected date
                $businesses = $businesses
                    ->sortByDesc(fn (Business $b): int => ($openCounts[$b->id] ?? 0) > 0 && $b->hasActiveSubscription() ? 1 : 0)
                    ->values();
            }

            if ($parsedSearch['keywords'] !== [] && $businesses->isNotEmpty()) {
                foreach ($businesses as $business) {
                    $reason = $searchParser->buildMatchReason($business, $parsedSearch['keywords']);
                    if ($reason !== null) {
                        $matchReasons[$business->id] = $reason;
                    }
                }
            }

            if ($parsedSearch['keywords'] !== [] && $businesses->isEmpty()) {
                $allActive = Business::query()->active()->with('activeUnits')->orderBy('name')->get();
                $didYouMeanSuggestions = $searchParser->suggestCorrections($parsedSearch['keywords'], $allActive, 3);
            }
        }

        return view('livewire.public.business-directory', [
            'businesses' => $businesses,
            'totalActiveBusinesses' => $totalActiveBusinesses,
            'activeCountsByCategory' => $activeCountsByCategory,
            'openCounts' => $openCounts,
            'minDate' => $minDate,
            'maxDate' => $maxDate,
            'selectedDate' => $selectedDate,
            'effectiveDate' => $effectiveDate,
            'parsedSearch' => $parsedSearch,
            'matchReasons' => $matchReasons,
            'didYouMeanSuggestions' => $didYouMeanSuggestions,
            'quickSearches' => ['Salon', 'Clinic', 'Studio', 'Pickleball', '2pm tomorrow', 'Free Water'],
            'categories' => BusinessCategory::cases(),
            'selectedDateLabel' => CarbonImmutable::parse($effectiveDate, 'Asia/Manila')->format('D, M j, Y'),
        ]);
    }

    private function normalizeDateForUrl(string $raw): string
    {
        $today = CarbonImmutable::now('Asia/Manila')->startOfDay()->toDateString();
        $resolved = $this->resolveValidDate($raw);

        return $resolved === $today ? '' : $resolved;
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
