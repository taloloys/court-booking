<?php

namespace App\Livewire\Public;

use App\Enums\RoomType;
use App\Enums\SportType;
use App\Models\BookableUnit;
use App\Models\Business;
use App\Services\BusinessCategoryService;
use App\Services\DirectorySearchParser;
use App\Services\SlotAvailabilityService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('myreservation.space — Book Courts, Rooms, Cafes & Spaces')]
class BusinessDirectory extends Component
{
    public const PER_PAGE = 6;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: 'all')]
    public string $category = 'all';

    #[Url(as: 'room_type', except: 'all')]
    public string $roomTypeFilter = 'all';

    #[Url(as: 'sport', except: 'all')]
    public string $sportFilter = 'all';

    #[Url(except: '')]
    public string $date = '';

    #[Url(except: 'all')]
    public string $timeFilter = 'all';

    #[Url(except: 0)]
    public int $durationHours = 0;

    public int $visibleLimit = self::PER_PAGE;

    public bool $dateManuallyOverridden = false;

    public ?int $contactBusinessId = null;

    public function openContactModal(int $businessId): void
    {
        $this->contactBusinessId = $businessId;
    }

    public function closeContactModal(): void
    {
        $this->contactBusinessId = null;
    }

    public function mount(BusinessCategoryService $categoryService): void
    {
        if ($this->category !== 'all') {
            $resolved = $categoryService->findActiveBySlug($this->category);
            $this->category = $resolved !== null ? $resolved->slug : 'all';
        }

        $this->date = $this->normalizeDateForUrl($this->date);
        if (! in_array($this->timeFilter, $this->allowedTimeFilterValues(), true)) {
            $this->timeFilter = 'all';
        }
        if ($this->durationHours < 0 || $this->durationHours > 4) {
            $this->durationHours = 0;
        }
        if ($this->roomTypeFilter !== 'all' && ! in_array($this->roomTypeFilter, RoomType::values(), true)) {
            $this->roomTypeFilter = 'all';
        }
        if ($this->sportFilter !== 'all' && ! in_array($this->sportFilter, SportType::values(), true)) {
            $this->sportFilter = 'all';
        }
    }

    public function showMore(): void
    {
        $this->visibleLimit += self::PER_PAGE;
    }

    public function showLess(): void
    {
        $this->visibleLimit = self::PER_PAGE;
    }

    public function submitSearch(
        SlotAvailabilityService $availabilityService,
        DirectorySearchParser $searchParser,
        BusinessCategoryService $categoryService,
    ): mixed {
        $this->search = trim($this->search);
        $this->dateManuallyOverridden = false;
        $this->syncDropdownsWithNaturalSearch();
        $this->visibleLimit = self::PER_PAGE;

        $hasSearchIntent = $this->search !== ''
            || $this->category !== 'all'
            || $this->sportFilter !== 'all'
            || $this->roomTypeFilter !== 'all'
            || $this->timeFilter !== 'all'
            || $this->durationHours > 0;

        if ($hasSearchIntent) {
            $state = $this->resolveDirectoryState($availabilityService, $searchParser, $categoryService);
            if ($state['businesses']->count() === 1) {
                /** @var Business $onlyBusiness */
                $onlyBusiness = $state['businesses']->first();
                $canBookOnline = $onlyBusiness->hasActiveSubscription()
                    && ($onlyBusiness->hasOnlinePaymentConfigured() || $onlyBusiness->startingRate() <= 0.0);

                if ($canBookOnline && ($state['shouldRequireOpen'] || $this->search !== '')) {
                    $params = array_merge(
                        ['business' => $onlyBusiness->slug],
                        $state['bookingLinkParams'],
                        ['autoscroll' => 1],
                    );

                    $chips = $state['openSlotChips'][$onlyBusiness->id] ?? [];
                    if ($chips !== []) {
                        $params['unit'] = $chips[0]['unit_id'];
                    }

                    return $this->redirect(route('businesses.show', $params).'#booking-slot-matrix', navigate: false);
                }
            }
        }

        $this->dispatch('directory-search-submitted');

        return null;
    }

    public function updatedSearch(): void
    {
        $this->dateManuallyOverridden = false;
        $this->syncDropdownsWithNaturalSearch();
        $this->visibleLimit = self::PER_PAGE;
    }

    public function updatedCategory(string $value, BusinessCategoryService $categoryService): void
    {
        if ($value !== 'all') {
            $resolved = $categoryService->findActiveBySlug($value);
            if ($resolved !== null) {
                $this->category = $resolved->slug;
            }
        }

        if ($this->category !== 'sports_court') {
            $this->sportFilter = 'all';
        }

        $this->visibleLimit = self::PER_PAGE;
    }

    public function updatedSportFilter(string $value): void
    {
        if ($value !== 'all' && ! in_array($value, SportType::values(), true)) {
            $this->sportFilter = 'all';
        }
        $this->visibleLimit = self::PER_PAGE;
    }

    public function setSportFilter(string $sport): void
    {
        if ($sport === 'all' || in_array($sport, SportType::values(), true)) {
            $this->sportFilter = $sport;
            if ($sport !== 'all' && $this->category !== 'all' && $this->category !== 'sports_court') {
                $this->category = 'sports_court';
            }
        } else {
            $this->sportFilter = 'all';
        }
        $this->visibleLimit = self::PER_PAGE;
    }

    public function updatedRoomTypeFilter(string $value): void
    {
        if ($value !== 'all' && ! in_array($value, RoomType::values(), true)) {
            $this->roomTypeFilter = 'all';
        }
        $this->visibleLimit = self::PER_PAGE;
    }

    public function setRoomTypeFilter(string $type): void
    {
        if ($type === 'all' || in_array($type, RoomType::values(), true)) {
            $this->roomTypeFilter = $type;
        } else {
            $this->roomTypeFilter = 'all';
        }
        $this->visibleLimit = self::PER_PAGE;
    }

    public function setCategory(string $category, BusinessCategoryService $categoryService): void
    {
        if ($category === 'all') {
            $this->category = 'all';
            $this->visibleLimit = self::PER_PAGE;

            return;
        }

        $resolved = $categoryService->findActiveBySlug($category);
        if ($resolved !== null) {
            $this->category = $resolved->slug;
            if ($this->category !== 'sports_court') {
                $this->sportFilter = 'all';
            }
            $this->visibleLimit = self::PER_PAGE;
        }
    }

    public function setTimeFilter(string $timeFilter): void
    {
        if (in_array($timeFilter, $this->allowedTimeFilterValues(), true)) {
            $this->timeFilter = $timeFilter;
            $this->visibleLimit = self::PER_PAGE;
        }
    }

    public function setDurationHours(int $hours): void
    {
        if ($hours >= 0 && $hours <= 4) {
            $this->durationHours = $hours;
            $this->visibleLimit = self::PER_PAGE;
        }
    }

    public function selectDate(string $date): void
    {
        $this->date = $this->normalizeDateForUrl($date);
        $this->dateManuallyOverridden = true;
        $this->visibleLimit = self::PER_PAGE;
    }

    public function updatedDate(string $value): void
    {
        $this->date = $this->normalizeDateForUrl($value);
        $this->dateManuallyOverridden = true;
        $this->visibleLimit = self::PER_PAGE;
    }

    public function updatedTimeFilter(string $value): void
    {
        if (! in_array($value, $this->allowedTimeFilterValues(), true)) {
            $this->timeFilter = 'all';
        }
        $this->visibleLimit = self::PER_PAGE;
    }

    public function updatedDurationHours(mixed $value): void
    {
        $intVal = (int) $value;
        $this->durationHours = ($intVal >= 0 && $intVal <= 4) ? $intVal : 0;
        $this->visibleLimit = self::PER_PAGE;
    }

    public function clearSearch(): void
    {
        $this->search = '';
        $this->dateManuallyOverridden = false;
        $this->visibleLimit = self::PER_PAGE;
    }

    public function applySuggestedSearch(string $term): void
    {
        $this->search = trim($term);
        $this->category = 'all';
        $this->roomTypeFilter = 'all';
        $this->sportFilter = 'all';
        $this->timeFilter = 'all';
        $this->durationHours = 0;
        $this->date = '';
        $this->dateManuallyOverridden = false;
        $this->syncDropdownsWithNaturalSearch();
        $this->visibleLimit = self::PER_PAGE;
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->category = 'all';
        $this->roomTypeFilter = 'all';
        $this->sportFilter = 'all';
        $this->timeFilter = 'all';
        $this->durationHours = 0;
        $this->date = '';
        $this->dateManuallyOverridden = false;
        $this->visibleLimit = self::PER_PAGE;
    }

    public function render(
        SlotAvailabilityService $availabilityService,
        DirectorySearchParser $searchParser,
        BusinessCategoryService $categoryService,
    ): View {
        $activeCategories = $categoryService->active();
        $showcaseCategories = $categoryService->showcase();

        $activeCountsByCategoryId = Business::query()
            ->active()
            ->selectRaw('business_category_id, COUNT(*) as total')
            ->groupBy('business_category_id')
            ->pluck('total', 'business_category_id')
            ->map(static fn ($count): int => (int) $count)
            ->all();

        $totalActiveBusinesses = array_sum($activeCountsByCategoryId);

        $presentRoomTypeValues = BookableUnit::query()
            ->active()
            ->whereNotNull('room_type')
            ->whereHas('business', fn ($q) => $q->active())
            ->distinct()
            ->pluck('room_type')
            ->map(static fn ($val): string => $val instanceof RoomType ? $val->value : (string) $val)
            ->all();

        $availableRoomTypes = array_values(array_filter(
            RoomType::cases(),
            static fn (RoomType $case): bool => in_array($case->value, $presentRoomTypeValues, true),
        ));

        $presentSportTypeValues = Business::query()
            ->active()
            ->whereNotNull('sport_types')
            ->pluck('sport_types')
            ->flatMap(static fn ($list): array => is_array($list) ? SportType::sanitizeValues($list) : [])
            ->unique()
            ->values()
            ->all();

        $availableSportTypes = array_values(array_filter(
            SportType::cases(),
            static fn (RoomType|SportType $case): bool => in_array($case->value, $presentSportTypeValues, true),
        ));

        $state = $this->resolveDirectoryState($availabilityService, $searchParser, $categoryService, $totalActiveBusinesses);

        $businesses = $state['businesses'];
        $soldOutBusinesses = $state['soldOutBusinesses'];
        $parsedSearch = $state['parsedSearch'];

        $didYouMeanSuggestions = [];
        if ($parsedSearch['keywords'] !== [] && $businesses->isEmpty() && $soldOutBusinesses->isEmpty()) {
            $allActive = Business::query()->active()->with(['businessCategory', 'activeUnits'])->orderBy('name')->get();
            $didYouMeanSuggestions = $searchParser->suggestCorrections($parsedSearch['keywords'], $allActive, 3);
        }

        $totalMatchedBusinesses = $businesses->count();
        $visibleBusinesses = $businesses->take(max(self::PER_PAGE, $this->visibleLimit))->values();
        $remainingBusinessesCount = max(0, $totalMatchedBusinesses - $visibleBusinesses->count());
        $canShowLess = $this->visibleLimit > self::PER_PAGE && $totalMatchedBusinesses > self::PER_PAGE;

        $matchReasons = [];
        if (($parsedSearch['keywords'] !== [] || $parsedSearch['detected_room_types'] !== [] || $parsedSearch['detected_sport_types'] !== []) && ($visibleBusinesses->isNotEmpty() || $soldOutBusinesses->isNotEmpty())) {
            foreach ($visibleBusinesses->concat($soldOutBusinesses) as $business) {
                $reason = $searchParser->buildMatchReason(
                    $business,
                    $parsedSearch['keywords'],
                    $parsedSearch['detected_room_types'],
                    $parsedSearch['detected_sport_types'],
                );
                if ($reason !== null) {
                    $matchReasons[$business->id] = $reason;
                }
            }
        }

        $effectiveTimeLabel = $this->formatEffectiveTimeLabel(
            $state['effectiveTimeFilter'],
            $state['effectiveEndTime'],
            $state['effectiveDurationHours'],
        );

        return view('livewire.public.business-directory', [
            'businesses' => $visibleBusinesses,
            'contactBusiness' => $this->contactBusinessId !== null
                ? Business::query()->active()->find($this->contactBusinessId)
                : null,
            'soldOutBusinesses' => $soldOutBusinesses,
            'openSlotChips' => $state['openSlotChips'],
            'shouldRequireOpen' => $state['shouldRequireOpen'],
            'totalMatchedBusinesses' => $totalMatchedBusinesses,
            'remainingBusinessesCount' => $remainingBusinessesCount,
            'canShowLess' => $canShowLess,
            'totalActiveBusinesses' => $totalActiveBusinesses,
            'activeCountsByCategoryId' => $activeCountsByCategoryId,
            'openCounts' => $state['openCounts'],
            'minDate' => $state['minDate'],
            'maxDate' => $state['maxDate'],
            'selectedDate' => $state['selectedDate'],
            'effectiveDate' => $state['effectiveDate'],
            'effectiveTimeFilter' => $state['effectiveTimeFilter'],
            'effectiveEndTime' => $state['effectiveEndTime'],
            'effectiveDurationHours' => $state['effectiveDurationHours'],
            'effectiveTimeLabel' => $effectiveTimeLabel,
            'isExplicitRange' => $state['isExplicitRange'],
            'bookingLinkParams' => $state['bookingLinkParams'],
            'timeOptions' => $this->timeFilterOptions(),
            'parsedSearch' => $parsedSearch,
            'matchReasons' => $matchReasons,
            'didYouMeanSuggestions' => $didYouMeanSuggestions,
            'quickSearches' => ['Court 2-5pm tomorrow', 'Salon', 'Clinic', 'Studio', '2pm tomorrow', 'Free Water'],
            'categories' => $activeCategories,
            'availableRoomTypes' => $availableRoomTypes,
            'availableSportTypes' => $availableSportTypes,
            'showcaseCategories' => $showcaseCategories,
            'selectedDateLabel' => CarbonImmutable::parse($state['effectiveDate'], 'Asia/Manila')->format('D, M j, Y'),
        ]);
    }

    /**
     * @return array{
     *     minDate: string,
     *     maxDate: string,
     *     selectedDate: string,
     *     effectiveDate: string,
     *     effectiveTimeFilter: string,
     *     effectiveEndTime: ?string,
     *     effectiveDurationHours: ?int,
     *     isExplicitRange: bool,
     *     shouldRequireOpen: bool,
     *     parsedSearch: array<string, mixed>,
     *     businesses: Collection<int, Business>,
     *     soldOutBusinesses: Collection<int, Business>,
     *     openCounts: array<int, int>,
     *     openSlotChips: array<int, array<int, array<string, mixed>>>,
     *     bookingLinkParams: array<string, mixed>
     * }
     */
    private function resolveDirectoryState(
        SlotAvailabilityService $availabilityService,
        DirectorySearchParser $searchParser,
        BusinessCategoryService $categoryService,
        ?int $totalActiveBusinesses = null,
    ): array {
        $today = CarbonImmutable::now('Asia/Manila')->startOfDay();
        $minDate = $today->toDateString();
        $maxDate = $today->addDays(14)->toDateString();

        $selectedDate = $this->resolveValidDate($this->date);
        $this->date = $selectedDate === $minDate ? '' : $selectedDate;

        $totalActiveBusinesses ??= Business::query()->active()->count();

        $parsedSearch = $searchParser->parse($this->search, $today, 14);
        $effectiveDate = $this->dateManuallyOverridden
            ? $selectedDate
            : ($parsedSearch['detected_date'] ?? $selectedDate);
        $effectiveTimeFilter = $this->timeFilter !== 'all'
            ? $this->timeFilter
            : ($parsedSearch['detected_time'] ?? 'all');

        $effectiveDurationHours = $this->durationHours > 0
            ? $this->durationHours
            : ($parsedSearch['detected_duration_hours'] ?? null);

        $effectiveEndTime = null;
        if ($this->timeFilter === 'all' && $this->durationHours === 0) {
            $effectiveEndTime = $parsedSearch['detected_end_time'];
        } elseif (
            preg_match('/^\d{2}:\d{2}:\d{2}$/', $effectiveTimeFilter) === 1
            && $effectiveDurationHours !== null
            && $effectiveDurationHours > 1
        ) {
            [$h, $m] = array_map('intval', explode(':', $effectiveTimeFilter));
            $endMinutes = ($h * 60) + $m + ($effectiveDurationHours * 60);
            if ($endMinutes <= (23 * 60) + 59) {
                $effectiveEndTime = sprintf('%02d:%02d:00', intdiv($endMinutes, 60), $endMinutes % 60);
            } else {
                $effectiveEndTime = '23:59:00';
            }
        }

        $isClockTimeSelected = preg_match('/^\d{2}:\d{2}:\d{2}$/', $effectiveTimeFilter) === 1;
        $isExplicitRange = $isClockTimeSelected && $effectiveEndTime !== null;
        $shouldRequireOpen = $effectiveTimeFilter !== 'all'
            || ($effectiveDurationHours !== null && $effectiveDurationHours >= 1);

        $businesses = collect();
        $soldOutBusinesses = collect();
        $openCounts = [];
        $openSlotChips = [];

        if ($totalActiveBusinesses > 0) {
            $businessesQuery = Business::query()
                ->active()
                ->with(['businessCategory', 'activeUnits', 'activePromos'])
                ->orderBy('name');

            if ($this->category !== 'all') {
                $selectedCat = $categoryService->findActiveBySlug($this->category);
                if ($selectedCat !== null) {
                    $businessesQuery->where('business_category_id', $selectedCat->id);
                }
            }

            $activeRoomType = $this->roomTypeFilter !== 'all'
                ? $this->roomTypeFilter
                : (count($parsedSearch['detected_room_types']) === 1 ? $parsedSearch['detected_room_types'][0] : null);

            if ($this->roomTypeFilter !== 'all') {
                $businessesQuery->whereHas('activeUnits', fn ($q) => $q->where('room_type', $this->roomTypeFilter));
            }

            if ($parsedSearch['detected_room_types'] !== []) {
                $detectedTypes = $parsedSearch['detected_room_types'];
                $businessesQuery->whereHas('activeUnits', fn ($q) => $q->whereIn('room_type', $detectedTypes));
            }

            $activeSportsToMatch = [];
            if ($this->sportFilter !== 'all') {
                $activeSportsToMatch[] = $this->sportFilter;
            }
            foreach ($parsedSearch['detected_sport_types'] as $detectedSport) {
                if (! in_array($detectedSport, $activeSportsToMatch, true)) {
                    $activeSportsToMatch[] = $detectedSport;
                }
            }

            foreach ($activeSportsToMatch as $sportVal) {
                $sportEnum = SportType::tryFrom($sportVal);
                $sportSynonyms = $sportEnum?->synonyms() ?? [];

                $businessesQuery->where(function ($sportQuery) use ($sportVal, $sportSynonyms): void {
                    $sportQuery->whereJsonContains('sport_types', $sportVal);

                    if ($sportSynonyms !== []) {
                        $sportQuery->orWhere(function ($legacyQuery) use ($sportSynonyms): void {
                            $legacyQuery->whereNull('sport_types')
                                ->where(function ($textQuery) use ($sportSynonyms): void {
                                    foreach ($sportSynonyms as $phrase) {
                                        $like = '%'.mb_strtolower($phrase).'%';
                                        $textQuery->orWhereRaw('LOWER(name) LIKE ?', [$like])
                                            ->orWhereRaw("LOWER(COALESCE(description, '')) LIKE ?", [$like])
                                            ->orWhereHas('activeUnits', fn ($uq) => $uq
                                                ->whereRaw('LOWER(name) LIKE ?', [$like])
                                                ->orWhereRaw("LOWER(COALESCE(description, '')) LIKE ?", [$like]))
                                            ->orWhereHas('activePromos', fn ($pq) => $pq
                                                ->whereRaw('LOWER(title) LIKE ?', [$like])
                                                ->orWhereRaw("LOWER(COALESCE(badge_text, '')) LIKE ?", [$like])
                                                ->orWhereRaw("LOWER(COALESCE(description, '')) LIKE ?", [$like]));
                                    }
                                });
                        });
                    }
                });
            }

            foreach ($parsedSearch['keywords'] as $token) {
                $likes = array_map(
                    static fn (string $variant): string => '%'.$variant.'%',
                    $searchParser->tokenVariants($token),
                );
                $matchingCategoryIds = $searchParser->matchingCategoryIds($token);
                $matchingRoomTypes = $searchParser->matchingRoomTypeValues($token);

                $businessesQuery->where(function ($query) use ($likes, $matchingCategoryIds, $matchingRoomTypes): void {
                    foreach ($likes as $like) {
                        $query->orWhereRaw('LOWER(name) LIKE ?', [$like])
                            ->orWhereRaw('LOWER(address) LIKE ?', [$like])
                            ->orWhereRaw("LOWER(COALESCE(description, '')) LIKE ?", [$like])
                            ->orWhereRaw('LOWER(unit_label) LIKE ?', [$like])
                            ->orWhereRaw("LOWER(COALESCE(session_label, '')) LIKE ?", [$like])
                            ->orWhereHas('activeUnits', fn ($unitQuery) => $unitQuery
                                ->whereRaw('LOWER(name) LIKE ?', [$like])
                                ->orWhereRaw("LOWER(COALESCE(description, '')) LIKE ?", [$like]))
                            ->orWhereHas('activePromos', fn ($promoQuery) => $promoQuery
                                ->whereRaw('LOWER(title) LIKE ?', [$like])
                                ->orWhereRaw("LOWER(COALESCE(badge_text, '')) LIKE ?", [$like])
                                ->orWhereRaw("LOWER(COALESCE(description, '')) LIKE ?", [$like]));
                    }

                    if ($matchingCategoryIds !== []) {
                        $query->orWhereIn('business_category_id', $matchingCategoryIds);
                    }

                    if ($matchingRoomTypes !== []) {
                        $query->orWhereHas('activeUnits', fn ($uq) => $uq->whereIn('room_type', $matchingRoomTypes));
                    }
                });
            }

            $businesses = $businessesQuery->get();

            if ($parsedSearch['keywords'] !== [] && $businesses->isNotEmpty()) {
                $businesses = $searchParser->prioritizeDirectMatches($businesses, $parsedSearch['keywords']);
            }

            $openCounts = $availabilityService->countOpenSlotsByBusinessForDate(
                $businesses,
                $effectiveDate,
                $effectiveTimeFilter,
                $effectiveEndTime,
                $effectiveDurationHours,
            );

            if ($shouldRequireOpen) {
                $bookable = $businesses->filter(
                    fn (Business $b): bool => $b->hasActiveSubscription()
                        && ($b->hasOnlinePaymentConfigured() || $b->startingRate() <= 0.0)
                );

                $soldOutBusinesses = $bookable
                    ->filter(fn (Business $b): bool => ($openCounts[$b->id] ?? 0) === 0)
                    ->values();

                $businesses = $bookable
                    ->filter(fn (Business $b): bool => ($openCounts[$b->id] ?? 0) > 0)
                    ->values();

                if ($businesses->isNotEmpty()) {
                    $openSlotChips = $availabilityService->getOpenSlotChipsByBusinessForDate(
                        $businesses,
                        $effectiveDate,
                        $effectiveTimeFilter,
                        $effectiveEndTime,
                        $effectiveDurationHours,
                        $activeRoomType,
                    );
                }
            }
        }

        $bookingLinkParams = ['date' => $effectiveDate];
        if ($effectiveTimeFilter !== 'all') {
            $bookingLinkParams['time'] = $effectiveTimeFilter;
        }
        if ($effectiveEndTime !== null) {
            $bookingLinkParams['end'] = $effectiveEndTime;
        } elseif ($effectiveDurationHours !== null && $effectiveDurationHours > 1) {
            $bookingLinkParams['hours'] = $effectiveDurationHours;
        }
        if ($this->roomTypeFilter !== 'all') {
            $bookingLinkParams['room_type'] = $this->roomTypeFilter;
        } elseif (count($parsedSearch['detected_room_types']) === 1) {
            $bookingLinkParams['room_type'] = $parsedSearch['detected_room_types'][0];
        }

        return [
            'minDate' => $minDate,
            'maxDate' => $maxDate,
            'selectedDate' => $selectedDate,
            'effectiveDate' => $effectiveDate,
            'effectiveTimeFilter' => $effectiveTimeFilter,
            'effectiveEndTime' => $effectiveEndTime,
            'effectiveDurationHours' => $effectiveDurationHours,
            'isExplicitRange' => $isExplicitRange,
            'shouldRequireOpen' => $shouldRequireOpen,
            'parsedSearch' => $parsedSearch,
            'businesses' => $businesses,
            'soldOutBusinesses' => $soldOutBusinesses,
            'openCounts' => $openCounts,
            'openSlotChips' => $openSlotChips,
            'bookingLinkParams' => $bookingLinkParams,
        ];
    }

    /**
     * @return array<string, string>
     */
    private function timeFilterOptions(): array
    {
        $options = [
            'all' => 'Any Time',
            'morning' => 'Morning (6 AM – 12 PM)',
            'afternoon' => 'Afternoon (12 PM – 5 PM)',
            'evening' => 'Evening (5 PM – 10 PM)',
        ];

        for ($hour = 6; $hour <= 21; $hour++) {
            $key = sprintf('%02d:00:00', $hour);
            $options[$key] = CarbonImmutable::createFromTime($hour, 0, 0, 'Asia/Manila')->format('g:i A');
        }

        return $options;
    }

    /**
     * @return array<int, string>
     */
    private function allowedTimeFilterValues(): array
    {
        return array_keys($this->timeFilterOptions());
    }

    private function formatEffectiveTimeLabel(string $timeFilter, ?string $endTime, ?int $durationHours): ?string
    {
        if ($timeFilter === 'all') {
            if ($durationHours !== null && $durationHours > 1) {
                return "{$durationHours} hrs";
            }

            return null;
        }

        if (in_array($timeFilter, ['morning', 'afternoon', 'evening'], true)) {
            $label = ucfirst($timeFilter);

            return ($durationHours !== null && $durationHours > 1)
                ? "{$label} · {$durationHours} hrs"
                : $label;
        }

        if (preg_match('/^\d{2}:\d{2}:\d{2}$/', $timeFilter) === 1) {
            [$sh, $sm] = array_map('intval', explode(':', $timeFilter));
            $startLabel = CarbonImmutable::createFromTime($sh, $sm, 0, 'Asia/Manila')->format('g:i A');

            if ($endTime !== null && preg_match('/^\d{2}:\d{2}:\d{2}$/', $endTime) === 1) {
                [$eh, $em] = array_map('intval', explode(':', $endTime));
                $endLabel = CarbonImmutable::createFromTime($eh, $em, 0, 'Asia/Manila')->format('g:i A');

                return "{$startLabel} – {$endLabel}";
            }

            return $startLabel;
        }

        return null;
    }

    private function syncDropdownsWithNaturalSearch(): void
    {
        $trimmed = trim($this->search);
        if ($trimmed === '') {
            return;
        }

        $today = CarbonImmutable::now('Asia/Manila')->startOfDay();
        $parsed = app(DirectorySearchParser::class)->parse($trimmed, $today, 14);

        if ($parsed['detected_time'] !== null) {
            $this->timeFilter = 'all';
        }

        if ($parsed['detected_end_time'] !== null || $parsed['detected_duration_hours'] !== null) {
            $this->durationHours = 0;
        }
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
