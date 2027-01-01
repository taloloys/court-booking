<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\PaymentMethod;
use App\Enums\PricingModel;
use App\Enums\StaffPermission;
use App\Exceptions\InvalidBookingStateException;
use App\Exceptions\InvalidSlotRequestException;
use App\Exceptions\SlotAlreadyTakenException;
use App\Http\Middleware\EnsureOwnerHasBusinessAccess;
use App\Models\BookableUnit;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Business;
use App\Models\UnitRatePackage;
use App\Models\User;
use App\Models\UserNotification;
use App\Support\PhoneNormalizer;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class StayBookingService
{
    public const MAX_PER_DAY_NIGHTS = 60;

    public const MAX_PER_MONTH_DURATION = 12;

    public const MAX_SPAN_DAYS = 370;

    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly NotificationService $notificationService,
        private readonly SlotBookingService $slotBookingService,
    ) {}

    /**
     * Split any continuous stay window [startAt, endAt) into per-calendar-day booking_slots payloads.
     *
     * @return array<int, array{
     *     bookable_unit_id: int,
     *     date: string,
     *     start_time: string,
     *     end_time: string,
     *     unit_rate: float,
     *     active_lock_key: string
     * }>
     */
    public function buildStaySegments(
        int $unitId,
        CarbonImmutable $startAt,
        CarbonImmutable $endAt,
        float $totalAmount,
        ?float $perNightRate = null,
    ): array {
        $start = $startAt->timezone('Asia/Manila');
        $end = $endAt->timezone('Asia/Manila');

        if (! $end->greaterThan($start)) {
            throw new InvalidSlotRequestException('Check-out time must be after check-in time.');
        }

        if ($start->diffInDays($end) > self::MAX_SPAN_DAYS) {
            throw new InvalidSlotRequestException('Stay duration exceeds the maximum supported booking length (12 months).');
        }

        $startDate = $start->toDateString();
        $endDate = $end->toDateString();

        if ($startDate === $endDate) {
            $segStart = $start->format('H:i:s');
            $segEnd = $end->format('H:i:s');

            return [[
                'bookable_unit_id' => $unitId,
                'date' => $startDate,
                'start_time' => $segStart,
                'end_time' => $segEnd,
                'unit_rate' => round($totalAmount, 2),
                'active_lock_key' => BookingSlot::makeActiveLockKey($unitId, $startDate, $segStart),
            ]];
        }

        $segments = [];
        $cursor = $start->startOfDay();
        $endDay = $end->startOfDay();

        while ($cursor->lessThanOrEqualTo($endDay)) {
            $dateStr = $cursor->toDateString();

            if ($dateStr === $startDate) {
                $segStart = $start->format('H:i:s');
                $segEnd = '23:59:59';
            } elseif ($dateStr === $endDate) {
                if ($end->format('H:i:s') === '00:00:00') {
                    break;
                }
                $segStart = '00:00:00';
                $segEnd = $end->format('H:i:s');
            } else {
                $segStart = '00:00:00';
                $segEnd = '23:59:59';
            }

            if ($segStart < $segEnd) {
                $segments[] = [
                    'bookable_unit_id' => $unitId,
                    'date' => $dateStr,
                    'start_time' => $segStart,
                    'end_time' => $segEnd,
                    'unit_rate' => 0.0,
                    'active_lock_key' => BookingSlot::makeActiveLockKey($unitId, $dateStr, $segStart),
                ];
            }

            $cursor = $cursor->addDay();
        }

        if ($segments === []) {
            throw new InvalidSlotRequestException('Unable to compute a valid stay schedule.');
        }

        if ($perNightRate !== null) {
            $nightCount = max(1, (int) $start->startOfDay()->diffInDays($end->startOfDay()));
            foreach ($segments as $index => &$seg) {
                $seg['unit_rate'] = $index < $nightCount ? round($perNightRate, 2) : 0.0;
            }
            unset($seg);
        } else {
            $segments[0]['unit_rate'] = round($totalAmount, 2);
        }

        return $segments;
    }

    /**
     * Public checkout for a Short-Time fixed-duration package (3/6/12/24 hrs, supports cross-midnight).
     */
    public function bookShortTimePackage(
        Business $business,
        BookableUnit $unit,
        UnitRatePackage $package,
        string $date,
        string $startTime,
        string $customerName,
        string $phone,
        PaymentMethod $paymentMethod = PaymentMethod::GCash,
        ?string $specialInstructions = null,
    ): Booking {
        if (! $business->supportsBookingMode(PricingModel::ShortTime)) {
            throw new InvalidSlotRequestException("{$business->name} does not accept Short-Time package bookings.");
        }

        $nowManila = CarbonImmutable::now('Asia/Manila');
        $normalizedDate = $this->validateAdvanceDate($business, $date, $nowManila);
        $normalizedStart = $this->parseClockTimeOrFail($startTime, 'Invalid check-in time format.');
        $startAt = CarbonImmutable::parse("{$normalizedDate} {$normalizedStart}", 'Asia/Manila');

        if ($startAt->lessThan($nowManila->subMinutes(5))) {
            throw new InvalidSlotRequestException('Cannot book a check-in time in the past.');
        }

        if ($package->bookable_unit_id !== $unit->id || ! $package->is_active) {
            throw new InvalidSlotRequestException('The selected short-time package is no longer available.');
        }

        $durationMinutes = max(30, (int) $package->duration_minutes);
        $endAt = $startAt->addMinutes($durationMinutes);
        $totalAmount = round(max(0.0, (float) $package->price), 2);
        $hoursCount = max(1, (int) ceil($durationMinutes / 60));

        return $this->createPublicStayBooking(
            business: $business,
            unit: $unit,
            mode: PricingModel::ShortTime,
            startAt: $startAt,
            endAt: $endAt,
            totalAmount: $totalAmount,
            perNightRate: null,
            stayUnitsCount: $hoursCount,
            customerName: $customerName,
            phone: $phone,
            paymentMethod: $paymentMethod,
            package: $package,
            specialInstructions: $specialInstructions,
        );
    }

    /**
     * Public checkout for a Per-Day / Per-Night check-in to check-out room stay.
     */
    public function bookPerDayStay(
        Business $business,
        BookableUnit $unit,
        string $checkInDate,
        string $checkOutDate,
        string $customerName,
        string $phone,
        PaymentMethod $paymentMethod = PaymentMethod::GCash,
        ?string $specialInstructions = null,
    ): Booking {
        if (! $business->supportsBookingMode(PricingModel::PerDay)) {
            throw new InvalidSlotRequestException("{$business->name} does not accept Per-Day room bookings.");
        }

        $nowManila = CarbonImmutable::now('Asia/Manila');
        $inDate = $this->validateAdvanceDate($business, $checkInDate, $nowManila);
        $outDate = $this->parseDateStringOrFail($checkOutDate, 'Please choose a valid check-out date.');

        $inDay = CarbonImmutable::parse($inDate, 'Asia/Manila')->startOfDay();
        $outDay = CarbonImmutable::parse($outDate, 'Asia/Manila')->startOfDay();
        $nights = (int) $inDay->diffInDays($outDay, false);

        if ($nights < 1) {
            throw new InvalidSlotRequestException('Check-out date must be at least 1 night after check-in date.');
        }

        if ($nights > self::MAX_PER_DAY_NIGHTS) {
            throw new InvalidSlotRequestException('Daily stays are limited to '.self::MAX_PER_DAY_NIGHTS.' nights per reservation. Use Monthly booking for longer stays.');
        }

        $dailyRate = $unit->effectiveDailyRate();
        if ($dailyRate === null) {
            throw new InvalidSlotRequestException("{$unit->name} is not configured for Per-Day bookings.");
        }

        $startAt = CarbonImmutable::parse("{$inDate} {$business->normalizedCheckInTime()}", 'Asia/Manila');
        $endAt = CarbonImmutable::parse("{$outDate} {$business->normalizedCheckOutTime()}", 'Asia/Manila');
        $totalAmount = round($nights * $dailyRate, 2);

        return $this->createPublicStayBooking(
            business: $business,
            unit: $unit,
            mode: PricingModel::PerDay,
            startAt: $startAt,
            endAt: $endAt,
            totalAmount: $totalAmount,
            perNightRate: $dailyRate,
            stayUnitsCount: $nights,
            customerName: $customerName,
            phone: $phone,
            paymentMethod: $paymentMethod,
            specialInstructions: $specialInstructions,
        );
    }

    /**
     * Public checkout for a Per-Month room / apartment / bedspace stay (1-12 months).
     */
    public function bookMonthlyStay(
        Business $business,
        BookableUnit $unit,
        string $moveInDate,
        int $months,
        string $customerName,
        string $phone,
        PaymentMethod $paymentMethod = PaymentMethod::GCash,
        ?string $specialInstructions = null,
    ): Booking {
        if (! $business->supportsBookingMode(PricingModel::PerMonth)) {
            throw new InvalidSlotRequestException("{$business->name} does not accept Monthly bookings.");
        }

        if ($months < 1 || $months > self::MAX_PER_MONTH_DURATION) {
            throw new InvalidSlotRequestException('Monthly duration must be between 1 and '.self::MAX_PER_MONTH_DURATION.' months.');
        }

        $nowManila = CarbonImmutable::now('Asia/Manila');
        $inDate = $this->validateAdvanceDate($business, $moveInDate, $nowManila);
        $monthlyRate = $unit->effectiveMonthlyRate();

        if ($monthlyRate === null) {
            throw new InvalidSlotRequestException("{$unit->name} is not configured for Monthly bookings.");
        }

        $inDay = CarbonImmutable::parse($inDate, 'Asia/Manila')->startOfDay();
        $outDay = $inDay->addMonthsNoOverflow($months);

        $startAt = CarbonImmutable::parse("{$inDate} {$business->normalizedCheckInTime()}", 'Asia/Manila');
        $endAt = CarbonImmutable::parse("{$outDay->toDateString()} {$business->normalizedCheckOutTime()}", 'Asia/Manila');
        $totalAmount = round($months * $monthlyRate, 2);

        return $this->createPublicStayBooking(
            business: $business,
            unit: $unit,
            mode: PricingModel::PerMonth,
            startAt: $startAt,
            endAt: $endAt,
            totalAmount: $totalAmount,
            perNightRate: null,
            stayUnitsCount: $months,
            customerName: $customerName,
            phone: $phone,
            paymentMethod: $paymentMethod,
            specialInstructions: $specialInstructions,
        );
    }

    /**
     * Owner / authorized staff 1-tap Walk-In stay block for Short-Time, Per-Day, or Per-Month guests.
     *
     * @param  array<string, mixed>  $params
     */
    public function walkInBlockStay(
        User $actor,
        BookableUnit $unit,
        PricingModel $mode,
        array $params,
        ?string $guestLabel = null,
    ): Booking {
        EnsureOwnerHasBusinessAccess::assertCanPerformAction($actor, $unit->business_id, StaffPermission::ManageWalkIns);

        if (! $mode->isLodging()) {
            throw new InvalidSlotRequestException('Walk-in stay blocks require Short-Time, Per-Day, or Monthly mode.');
        }

        $business = $unit->business;
        if ($business === null) {
            throw new InvalidSlotRequestException('Unit business context could not be resolved.');
        }

        $package = null;
        $perNightRate = null;

        if ($mode === PricingModel::ShortTime) {
            $packageId = (int) ($params['package_id'] ?? 0);
            $package = UnitRatePackage::query()
                ->where('bookable_unit_id', $unit->id)
                ->where('is_active', true)
                ->find($packageId);
            if ($package === null) {
                throw new InvalidSlotRequestException('Select an active short-time package.');
            }
            $date = CarbonImmutable::parse((string) ($params['date'] ?? now('Asia/Manila')->toDateString()), 'Asia/Manila')->toDateString();
            $startTime = BookingSlot::normalizeTime((string) ($params['start_time'] ?? now('Asia/Manila')->format('H:00:00')));
            $startAt = CarbonImmutable::parse("{$date} {$startTime}", 'Asia/Manila');
            $endAt = $startAt->addMinutes(max(30, $package->duration_minutes));
            $totalAmount = round(max(0.0, (float) $package->price), 2);
            $stayUnitsCount = max(1, (int) ceil($package->duration_minutes / 60));
        } elseif ($mode === PricingModel::PerDay) {
            $inDate = CarbonImmutable::parse((string) ($params['check_in_date'] ?? now('Asia/Manila')->toDateString()), 'Asia/Manila')->toDateString();
            $outDate = CarbonImmutable::parse((string) ($params['check_out_date'] ?? CarbonImmutable::parse($inDate, 'Asia/Manila')->addDay()->toDateString()), 'Asia/Manila')->toDateString();
            $nights = (int) CarbonImmutable::parse($inDate, 'Asia/Manila')->startOfDay()->diffInDays(CarbonImmutable::parse($outDate, 'Asia/Manila')->startOfDay(), false);
            if ($nights < 1 || $nights > self::MAX_PER_DAY_NIGHTS) {
                throw new InvalidSlotRequestException('Stay length must be between 1 and '.self::MAX_PER_DAY_NIGHTS.' nights.');
            }
            $dailyRate = $unit->effectiveDailyRate() ?? max(0.0, (float) $unit->rate);
            $startAt = CarbonImmutable::parse("{$inDate} {$business->normalizedCheckInTime()}", 'Asia/Manila');
            $endAt = CarbonImmutable::parse("{$outDate} {$business->normalizedCheckOutTime()}", 'Asia/Manila');
            $totalAmount = round($nights * $dailyRate, 2);
            $perNightRate = $dailyRate;
            $stayUnitsCount = $nights;
        } else {
            $inDate = CarbonImmutable::parse((string) ($params['move_in_date'] ?? now('Asia/Manila')->toDateString()), 'Asia/Manila')->toDateString();
            $months = (int) ($params['months'] ?? 1);
            if ($months < 1 || $months > self::MAX_PER_MONTH_DURATION) {
                throw new InvalidSlotRequestException('Monthly stay must be between 1 and '.self::MAX_PER_MONTH_DURATION.' months.');
            }
            $monthlyRate = $unit->effectiveMonthlyRate() ?? max(0.0, (float) $unit->rate);
            $outDate = CarbonImmutable::parse($inDate, 'Asia/Manila')->startOfDay()->addMonthsNoOverflow($months)->toDateString();
            $startAt = CarbonImmutable::parse("{$inDate} {$business->normalizedCheckInTime()}", 'Asia/Manila');
            $endAt = CarbonImmutable::parse("{$outDate} {$business->normalizedCheckOutTime()}", 'Asia/Manila');
            $totalAmount = round($months * $monthlyRate, 2);
            $stayUnitsCount = $months;
        }

        $segments = $this->buildStaySegments($unit->id, $startAt, $endAt, $totalAmount, $perNightRate);
        $label = trim((string) $guestLabel) !== '' ? trim((string) $guestLabel) : 'Walk-In Guest';

        try {
            return DB::transaction(function () use (
                $actor,
                $business,
                $unit,
                $mode,
                $package,
                $startAt,
                $endAt,
                $stayUnitsCount,
                $totalAmount,
                $segments,
                $label,
            ): Booking {
                $this->slotBookingService->releaseExpiredHolds($business->id);

                $lockedUnit = BookableUnit::query()
                    ->where('business_id', $business->id)
                    ->whereKey($unit->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (! $lockedUnit->is_active) {
                    throw new InvalidSlotRequestException('Cannot block an inactive resource.');
                }

                $this->assertNoSegmentOverlaps($lockedUnit->id, $segments);

                $booking = Booking::query()->create([
                    'booking_code' => $this->generateUniqueCode('WK', $startAt->toDateString()),
                    'business_id' => $business->id,
                    'customer_name' => $label,
                    'phone' => 'WALK-IN',
                    'booking_type' => BookingType::WalkIn,
                    'booking_mode' => $mode,
                    'unit_rate_package_id' => $package?->id,
                    'package_label' => $package?->label,
                    'check_in_at' => $startAt,
                    'check_out_at' => $endAt,
                    'stay_units_count' => $stayUnitsCount,
                    'checked_in_at' => now(),
                    'status' => BookingStatus::CheckedIn,
                    'payment_method' => PaymentMethod::OnSite,
                    'total_amount' => $totalAmount,
                ]);

                $this->insertBookingSlots($booking, $segments);

                $this->auditLogger->log(
                    user: $actor,
                    business: $business,
                    action: 'walk_in.stay_blocked',
                    subject: "{$lockedUnit->name} ({$booking->booking_code})",
                    newValues: [
                        'booking_mode' => $mode->value,
                        'check_in_at' => $startAt->toIso8601String(),
                        'check_out_at' => $endAt->toIso8601String(),
                        'stay_units_count' => $stayUnitsCount,
                        'total_amount' => $totalAmount,
                    ],
                );

                return $booking->load(['business', 'slots.bookableUnit', 'unitRatePackage']);
            });
        } catch (QueryException $e) {
            if ($this->isUniqueConstraintViolation($e)) {
                throw new SlotAlreadyTakenException(
                    message: 'This room already has an overlapping reservation in the selected dates.',
                    bookableUnitId: $unit->id,
                    date: $startAt->toDateString(),
                    startTime: $startAt->format('H:i:s'),
                );
            }
            throw $e;
        }
    }

    /**
     * Check out a guest (normal departure or early move-out) and release remaining slot locks while keeping revenue intact.
     */
    public function checkOut(
        User $actor,
        Booking $booking,
        bool $releaseRemainingSlots = true,
        ?string $notes = null,
    ): Booking {
        EnsureOwnerHasBusinessAccess::assertCanPerformAction($actor, $booking->business_id, StaffPermission::CheckIn);

        return DB::transaction(function () use ($actor, $booking, $releaseRemainingSlots, $notes): Booking {
            $locked = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === BookingStatus::CheckedOut) {
                return $locked->load(['business', 'slots.bookableUnit', 'unitRatePackage']);
            }

            if (! $locked->canCheckOut()) {
                throw new InvalidBookingStateException('Only confirmed stays or checked-in reservations can be checked out.');
            }

            $oldStatus = $locked->status->value;
            $now = now();

            $locked->update([
                'status' => BookingStatus::CheckedOut,
                'checked_in_at' => $locked->checked_in_at ?? $now,
                'checked_out_at' => $now,
                'checked_out_by_user_id' => $actor->id,
            ]);

            $releasedSlotCount = 0;
            if ($releaseRemainingSlots) {
                $releasedSlotCount = BookingSlot::query()
                    ->where('booking_id', $locked->id)
                    ->whereNotNull('active_lock_key')
                    ->update(['active_lock_key' => null]);
            }

            $this->auditLogger->log(
                user: $actor,
                business: $locked->business_id,
                action: 'booking.checked_out',
                subject: "Booking {$locked->booking_code}",
                oldValues: ['status' => $oldStatus],
                newValues: [
                    'status' => BookingStatus::CheckedOut->value,
                    'checked_out_at' => $now->toIso8601String(),
                    'released_slot_locks' => $releasedSlotCount,
                    'notes' => trim((string) $notes) ?: null,
                ],
            );

            $this->notificationService->notifyGuestBooking(
                bookingCode: $locked->booking_code,
                business: $locked->business_id,
                type: 'booking.checked_out',
                title: 'Checked Out — Thank You!',
                body: "Your stay ({$locked->booking_code}) has been checked out. Thank you for staying with us!",
                severity: UserNotification::SEVERITY_SUCCESS,
            );

            return $locked->fresh(['business', 'slots.bookableUnit', 'unitRatePackage', 'checkedOutBy']);
        });
    }

    /**
     * Owner-only atomic stay extension (+N nights for PerDay or +N months for PerMonth).
     */
    public function extendStay(User $actor, Booking $booking, int $additionalUnits): Booking
    {
        EnsureOwnerHasBusinessAccess::assertCanManageBusiness($actor, $booking->business_id);

        return DB::transaction(function () use ($actor, $booking, $additionalUnits): Booking {
            $locked = Booking::query()
                ->with(['business', 'slots.bookableUnit'])
                ->whereKey($booking->id)
                ->lockForUpdate()
                ->firstOrFail();

            $mode = $locked->booking_mode ?? PricingModel::PerHour;
            if (! in_array($mode, [PricingModel::PerDay, PricingModel::PerMonth], true)) {
                throw new InvalidBookingStateException('Only Per-Day and Monthly stays can be extended.');
            }

            if (! in_array($locked->status, [BookingStatus::Confirmed, BookingStatus::CheckedIn], true)) {
                throw new InvalidBookingStateException('Only confirmed or checked-in stays can be extended.');
            }

            $maxAdd = $mode === PricingModel::PerDay ? 30 : 12;
            if ($additionalUnits < 1 || $additionalUnits > $maxAdd) {
                throw new InvalidSlotRequestException("Extension must be between 1 and {$maxAdd} ".($mode === PricingModel::PerDay ? 'nights' : 'months').'.');
            }

            $firstSlot = $locked->slots->first();
            $unitId = (int) ($firstSlot?->bookable_unit_id ?? 0);
            if ($unitId <= 0 || $locked->check_out_at === null) {
                throw new InvalidBookingStateException('Stay window metadata is incomplete and cannot be extended.');
            }

            $this->slotBookingService->releaseExpiredHolds($locked->business_id);

            $lockedUnit = BookableUnit::query()
                ->where('business_id', $locked->business_id)
                ->whereKey($unitId)
                ->lockForUpdate()
                ->firstOrFail();

            $unitRate = $mode === PricingModel::PerDay
                ? ($lockedUnit->effectiveDailyRate() ?? max(0.0, (float) $lockedUnit->rate))
                : ($lockedUnit->effectiveMonthlyRate() ?? max(0.0, (float) $lockedUnit->rate));

            $oldCheckOut = CarbonImmutable::instance($locked->check_out_at)->timezone('Asia/Manila');
            $newCheckOut = $mode === PricingModel::PerDay
                ? $oldCheckOut->addDays($additionalUnits)
                : $oldCheckOut->addMonthsNoOverflow($additionalUnits);

            $addedAmount = round($additionalUnits * $unitRate, 2);
            $extensionSegments = $this->buildStaySegments(
                unitId: $lockedUnit->id,
                startAt: $oldCheckOut,
                endAt: $newCheckOut,
                totalAmount: $addedAmount,
                perNightRate: $mode === PricingModel::PerDay ? $unitRate : null,
            );

            $this->assertNoSegmentOverlaps($lockedUnit->id, $extensionSegments);

            $oldTotal = (float) $locked->total_amount;
            $oldUnits = (int) ($locked->stay_units_count ?? 1);
            $newTotal = round($oldTotal + $addedAmount, 2);
            $newUnits = $oldUnits + $additionalUnits;

            $this->insertBookingSlots($locked, $extensionSegments);

            $locked->update([
                'check_out_at' => $newCheckOut,
                'stay_units_count' => $newUnits,
                'total_amount' => $newTotal,
            ]);

            $this->auditLogger->log(
                user: $actor,
                business: $locked->business_id,
                action: 'booking.stay_extended',
                subject: "Booking {$locked->booking_code}",
                oldValues: [
                    'check_out_at' => $oldCheckOut->toIso8601String(),
                    'stay_units_count' => $oldUnits,
                    'total_amount' => $oldTotal,
                ],
                newValues: [
                    'check_out_at' => $newCheckOut->toIso8601String(),
                    'stay_units_count' => $newUnits,
                    'total_amount' => $newTotal,
                    'added_units' => $additionalUnits,
                    'added_amount' => $addedAmount,
                ],
            );

            $unitWord = $mode === PricingModel::PerDay
                ? ($additionalUnits === 1 ? 'night' : 'nights')
                : ($additionalUnits === 1 ? 'month' : 'months');

            $this->notificationService->notifyGuestBooking(
                bookingCode: $locked->booking_code,
                business: $locked->business_id,
                type: 'booking.stay_extended',
                title: 'Stay Extended',
                body: "Your stay ({$locked->booking_code}) was extended by {$additionalUnits} {$unitWord} until ".$newCheckOut->format('M j, Y · h:i A').'.',
                severity: UserNotification::SEVERITY_INFO,
            );

            return $locked->fresh(['business', 'slots.bookableUnit', 'unitRatePackage']);
        });
    }

    /**
     * Create or update a Short-Time rate package on a bookable unit (owner-only).
     *
     * @param  array{label: string, duration_minutes: int, price: float, is_active?: bool, sort_order?: int}  $payload
     */
    public function saveRatePackage(
        User $actor,
        BookableUnit $unit,
        array $payload,
        ?int $packageId = null,
    ): UnitRatePackage {
        EnsureOwnerHasBusinessAccess::assertCanManageBusiness($actor, $unit->business_id);

        $label = trim((string) ($payload['label'] ?? ''));
        $durationMinutes = (int) ($payload['duration_minutes'] ?? 0);
        $price = round(max(0.0, (float) ($payload['price'] ?? 0)), 2);
        $isActive = (bool) ($payload['is_active'] ?? true);

        if ($label === '' || mb_strlen($label) > 80) {
            throw new InvalidSlotRequestException('Package label must be between 1 and 80 characters.');
        }

        if ($durationMinutes < 60 || $durationMinutes > 1440) {
            throw new InvalidSlotRequestException('Package duration must be between 60 minutes (1 hr) and 1440 minutes (24 hrs).');
        }

        return DB::transaction(function () use ($actor, $unit, $packageId, $label, $durationMinutes, $price, $isActive, $payload): UnitRatePackage {
            if ($packageId !== null) {
                $package = UnitRatePackage::query()
                    ->where('bookable_unit_id', $unit->id)
                    ->whereKey($packageId)
                    ->lockForUpdate()
                    ->firstOrFail();

                $old = $package->only(['label', 'duration_minutes', 'price', 'is_active']);
                $package->update([
                    'label' => $label,
                    'duration_minutes' => $durationMinutes,
                    'price' => $price,
                    'is_active' => $isActive,
                    'sort_order' => isset($payload['sort_order']) ? max(0, (int) $payload['sort_order']) : $package->sort_order,
                ]);

                $this->auditLogger->log(
                    user: $actor,
                    business: $unit->business_id,
                    action: 'unit_rate_package.updated',
                    subject: "{$unit->name} · {$package->label}",
                    oldValues: $old,
                    newValues: $package->only(['label', 'duration_minutes', 'price', 'is_active']),
                );

                return $package->fresh();
            }

            $nextSort = isset($payload['sort_order'])
                ? max(0, (int) $payload['sort_order'])
                : (((int) UnitRatePackage::query()->where('bookable_unit_id', $unit->id)->max('sort_order')) + 10);

            $package = UnitRatePackage::query()->create([
                'bookable_unit_id' => $unit->id,
                'label' => $label,
                'duration_minutes' => $durationMinutes,
                'price' => $price,
                'is_active' => $isActive,
                'sort_order' => $nextSort,
            ]);

            $this->auditLogger->log(
                user: $actor,
                business: $unit->business_id,
                action: 'unit_rate_package.created',
                subject: "{$unit->name} · {$package->label}",
                newValues: $package->only(['label', 'duration_minutes', 'price', 'is_active']),
            );

            return $package;
        });
    }

    /**
     * Delete a Short-Time rate package on a bookable unit (owner-only).
     */
    public function deleteRatePackage(User $actor, UnitRatePackage $package): void
    {
        $unit = $package->bookableUnit;
        if ($unit === null) {
            throw new InvalidSlotRequestException('Package unit could not be found.');
        }

        EnsureOwnerHasBusinessAccess::assertCanManageBusiness($actor, $unit->business_id);

        DB::transaction(function () use ($actor, $unit, $package): void {
            $locked = UnitRatePackage::query()
                ->where('bookable_unit_id', $unit->id)
                ->whereKey($package->id)
                ->lockForUpdate()
                ->firstOrFail();

            $snapshot = $locked->only(['label', 'duration_minutes', 'price']);
            $locked->delete();

            $this->auditLogger->log(
                user: $actor,
                business: $unit->business_id,
                action: 'unit_rate_package.deleted',
                subject: "{$unit->name} · {$snapshot['label']}",
                oldValues: $snapshot,
            );
        });
    }

    /**
     * Seed standard 3/6/12/24-hour Short-Time package presets on a unit (idempotent by duration).
     *
     * @return Collection<int, UnitRatePackage>
     */
    public function seedDefaultShortTimePackages(User $actor, BookableUnit $unit): Collection
    {
        EnsureOwnerHasBusinessAccess::assertCanManageBusiness($actor, $unit->business_id);

        $baseDaily = $unit->effectiveDailyRate() ?? max(500.0, (float) $unit->rate);
        $presets = [
            ['label' => '3 Hours Short-Time', 'duration_minutes' => 180, 'price' => round($baseDaily * 0.30, -1), 'sort_order' => 10],
            ['label' => '6 Hours Short-Time', 'duration_minutes' => 360, 'price' => round($baseDaily * 0.50, -1), 'sort_order' => 20],
            ['label' => '12 Hours Overnight', 'duration_minutes' => 720, 'price' => round($baseDaily * 0.75, -1), 'sort_order' => 30],
            ['label' => '24 Hours Full Stay', 'duration_minutes' => 1440, 'price' => round($baseDaily, 0), 'sort_order' => 40],
        ];

        $created = collect();
        foreach ($presets as $preset) {
            $exists = UnitRatePackage::query()
                ->where('bookable_unit_id', $unit->id)
                ->where('duration_minutes', $preset['duration_minutes'])
                ->exists();

            if (! $exists) {
                $created->push($this->saveRatePackage($actor, $unit, $preset));
            }
        }

        return $created;
    }

    private function createPublicStayBooking(
        Business $business,
        BookableUnit $unit,
        PricingModel $mode,
        CarbonImmutable $startAt,
        CarbonImmutable $endAt,
        float $totalAmount,
        ?float $perNightRate,
        int $stayUnitsCount,
        string $customerName,
        string $phone,
        PaymentMethod $paymentMethod,
        ?UnitRatePackage $package = null,
        ?string $specialInstructions = null,
    ): Booking {
        if (! $business->isAcceptingPublicBookings()) {
            throw new InvalidSlotRequestException('This business is currently not accepting online reservations.');
        }

        $cleanName = trim($customerName);
        if (mb_strlen($cleanName) < 2 || mb_strlen($cleanName) > 100) {
            throw new InvalidSlotRequestException('Customer name must be between 2 and 100 characters.');
        }

        if (! PhoneNormalizer::isValid($phone)) {
            throw new InvalidSlotRequestException('Enter a valid 11-digit Philippine mobile number starting with 09 (e.g. 09175550194).');
        }

        $normalizedPhone = PhoneNormalizer::normalize($phone);
        $cleanInstructions = $specialInstructions !== null ? mb_substr(trim($specialInstructions), 0, 500) : '';
        $cleanInstructions = $cleanInstructions !== '' ? $cleanInstructions : null;
        $isFreeReservation = $totalAmount <= 0.0;

        if (! $isFreeReservation) {
            if (! $business->hasOnlinePaymentConfigured()) {
                throw new InvalidSlotRequestException("{$business->name} has not finished setting up online payment details yet.");
            }

            if (! $paymentMethod->requiresQrProof()) {
                throw new InvalidSlotRequestException('Online reservations require direct online payment (GCash, Maya, GoTyme, MariBank, or Bank Transfer).');
            }

            if (! $business->acceptsPublicPaymentMethod($paymentMethod)) {
                throw new InvalidSlotRequestException("{$paymentMethod->label()} is not accepted by {$business->name}.");
            }
        }

        $segments = $this->buildStaySegments($unit->id, $startAt, $endAt, $totalAmount, $perNightRate);

        try {
            return DB::transaction(function () use (
                $business,
                $unit,
                $mode,
                $package,
                $startAt,
                $endAt,
                $stayUnitsCount,
                $totalAmount,
                $isFreeReservation,
                $cleanName,
                $normalizedPhone,
                $cleanInstructions,
                $paymentMethod,
                $segments,
            ): Booking {
                $this->slotBookingService->releaseExpiredHolds($business->id);

                $lockedUnit = BookableUnit::query()
                    ->where('business_id', $business->id)
                    ->whereKey($unit->id)
                    ->lockForUpdate()
                    ->first();

                if ($lockedUnit === null || ! $lockedUnit->is_active) {
                    throw new InvalidSlotRequestException('Selected room or resource is unavailable.');
                }

                $this->assertNoSegmentOverlaps($lockedUnit->id, $segments);

                $holdMinutes = max(5, (int) $business->payment_hold_minutes);
                $holdExpiresAt = now()->addMinutes($holdMinutes);
                $resolvedPaymentMethod = $isFreeReservation ? PaymentMethod::OnSite : $paymentMethod;

                $booking = Booking::query()->create([
                    'booking_code' => $this->generateUniqueCode('MR', $startAt->toDateString()),
                    'business_id' => $business->id,
                    'customer_name' => $cleanName,
                    'phone' => $normalizedPhone,
                    'special_instructions' => $cleanInstructions,
                    'booking_type' => BookingType::Standard,
                    'booking_mode' => $mode,
                    'unit_rate_package_id' => $package?->id,
                    'package_label' => $package?->label,
                    'check_in_at' => $startAt,
                    'check_out_at' => $endAt,
                    'stay_units_count' => $stayUnitsCount,
                    'status' => $isFreeReservation ? BookingStatus::Confirmed : BookingStatus::PendingVerification,
                    'queue_position' => null,
                    'payment_method' => $resolvedPaymentMethod,
                    'total_amount' => $totalAmount,
                    'payment_proof_path' => null,
                    'payment_submitted_at' => null,
                    'payment_verified_at' => $isFreeReservation ? now() : null,
                    'payment_verified_by_user_id' => null,
                    'hold_expires_at' => $isFreeReservation ? null : $holdExpiresAt,
                ]);

                $this->insertBookingSlots($booking, $segments);

                $this->auditLogger->log(
                    user: null,
                    business: $business,
                    action: $isFreeReservation ? 'booking.confirmed_free_stay' : 'booking.hold_created',
                    subject: "Booking {$booking->booking_code}",
                    newValues: [
                        'booking_mode' => $mode->value,
                        'unit_id' => $lockedUnit->id,
                        'check_in_at' => $startAt->toIso8601String(),
                        'check_out_at' => $endAt->toIso8601String(),
                        'stay_units_count' => $stayUnitsCount,
                        'total_amount' => $totalAmount,
                        'payment_method' => $resolvedPaymentMethod->value,
                    ],
                );

                $summary = $booking->staySummaryLabel() ?? $startAt->format('M j, Y');
                $this->notificationService->notifyBusinessTeam(
                    business: $business,
                    type: 'booking.created',
                    title: $isFreeReservation ? 'New Stay Confirmed' : 'New Stay Hold Created',
                    body: "{$cleanName} reserved {$lockedUnit->name} ({$summary}) — {$booking->formattedTotalAmount()}.",
                    actionUrl: '/owner',
                    severity: UserNotification::SEVERITY_INFO,
                    bookingCode: $booking->booking_code,
                );

                return $booking->load(['business', 'slots.bookableUnit', 'unitRatePackage']);
            });
        } catch (QueryException $e) {
            if ($this->isUniqueConstraintViolation($e)) {
                throw new SlotAlreadyTakenException(
                    message: 'This room was just reserved for part of your selected stay. Please choose another room or date.',
                    bookableUnitId: $unit->id,
                    date: $startAt->toDateString(),
                    startTime: $startAt->format('H:i:s'),
                );
            }
            throw $e;
        }
    }

    /**
     * @param  array<int, array{bookable_unit_id: int, date: string, start_time: string, end_time: string, unit_rate: float, active_lock_key: string}>  $segments
     */
    private function assertNoSegmentOverlaps(int $unitId, array $segments): void
    {
        $dates = array_values(array_unique(array_column($segments, 'date')));
        if ($dates === []) {
            return;
        }

        $minDate = min($dates);
        $maxDate = max($dates);

        $lockedSlots = BookingSlot::query()
            ->where('bookable_unit_id', $unitId)
            ->whereDate('date', '>=', $minDate)
            ->whereDate('date', '<=', $maxDate)
            ->whereNotNull('active_lock_key')
            ->get(['date', 'start_time', 'end_time']);

        $lockedByDate = [];
        foreach ($lockedSlots as $slot) {
            $d = $slot->date?->toDateString() ?? '';
            if ($d === '') {
                continue;
            }
            $lockedByDate[$d][] = [
                'start_time' => BookingSlot::normalizeTime((string) $slot->start_time),
                'end_time' => BookingSlot::normalizeTime((string) $slot->end_time),
            ];
        }

        foreach ($segments as $seg) {
            $dayLocks = $lockedByDate[$seg['date']] ?? [];
            foreach ($dayLocks as $lock) {
                if (BookingSlot::rangesOverlap($lock['start_time'], $lock['end_time'], $seg['start_time'], $seg['end_time'])) {
                    throw new SlotAlreadyTakenException(
                        message: 'This room is already booked during part of your selected stay window.',
                        bookableUnitId: $unitId,
                        date: $seg['date'],
                        startTime: $seg['start_time'],
                    );
                }
            }
        }
    }

    /**
     * @param  array<int, array{bookable_unit_id: int, date: string, start_time: string, end_time: string, unit_rate: float, active_lock_key: string}>  $segments
     */
    private function insertBookingSlots(Booking $booking, array $segments): void
    {
        $now = now();
        $rows = array_map(static fn (array $seg): array => [
            'booking_id' => $booking->id,
            'bookable_unit_id' => $seg['bookable_unit_id'],
            'date' => $seg['date'],
            'start_time' => $seg['start_time'],
            'end_time' => $seg['end_time'],
            'unit_rate' => $seg['unit_rate'],
            'active_lock_key' => $seg['active_lock_key'],
            'created_at' => $now,
            'updated_at' => $now,
        ], $segments);

        foreach (array_chunk($rows, 100) as $chunk) {
            BookingSlot::query()->insert($chunk);
        }
    }

    private function validateAdvanceDate(Business $business, string $rawDate, CarbonImmutable $nowManila): string
    {
        $today = $nowManila->startOfDay();
        $maxDay = $today->addDays($business->effectiveAdvanceBookingDays());
        $parsedDate = $this->parseDateStringOrFail($rawDate, 'Please choose a valid reservation date.');
        $parsed = CarbonImmutable::parse($parsedDate, 'Asia/Manila')->startOfDay();

        if ($parsed->lessThan($today)) {
            throw new InvalidSlotRequestException('Cannot book a date in the past.');
        }

        if ($parsed->greaterThan($maxDay)) {
            throw new InvalidSlotRequestException("Reservations can be booked up to {$business->effectiveAdvanceBookingDays()} days in advance.");
        }

        return $parsed->toDateString();
    }

    private function parseDateStringOrFail(string $rawDate, string $message): string
    {
        $trimmed = trim($rawDate);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $trimmed) !== 1) {
            throw new InvalidSlotRequestException($message);
        }

        try {
            $parsed = CarbonImmutable::createFromFormat('!Y-m-d', $trimmed, 'Asia/Manila');
            if ($parsed === false || $parsed->toDateString() !== $trimmed) {
                throw new InvalidSlotRequestException($message);
            }

            return $parsed->toDateString();
        } catch (InvalidSlotRequestException $e) {
            throw $e;
        } catch (\Throwable) {
            throw new InvalidSlotRequestException($message);
        }
    }

    private function parseClockTimeOrFail(string $rawTime, string $message): string
    {
        $trimmed = trim($rawTime);
        if (preg_match('/^([01]\d|2[0-3]):([0-5]\d)(?::([0-5]\d))?$/', $trimmed) !== 1) {
            throw new InvalidSlotRequestException($message);
        }

        return BookingSlot::normalizeTime($trimmed);
    }

    private function generateUniqueCode(string $prefix, string $date): string
    {
        $compactDate = CarbonImmutable::parse($date, 'Asia/Manila')->format('Ymd');

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $suffix = strtoupper(Str::random(6));
            $code = "{$prefix}-{$compactDate}-{$suffix}";
            if (! Booking::query()->where('booking_code', $code)->exists()) {
                return $code;
            }
        }

        return "{$prefix}-{$compactDate}-".strtoupper(Str::random(8));
    }

    private function isUniqueConstraintViolation(QueryException $e): bool
    {
        $sqlState = (string) ($e->errorInfo[0] ?? '');
        $driverCode = (int) ($e->errorInfo[1] ?? 0);

        return $sqlState === '23000' || in_array($driverCode, [1062, 19, 2067], true);
    }
}
