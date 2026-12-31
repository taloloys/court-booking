<?php

namespace App\Services;

use App\Enums\BusinessStatus;
use App\Enums\PaymentMethod;
use App\Enums\PricingModel;
use App\Enums\RoomType;
use App\Enums\SportType;
use App\Enums\SubscriptionStatus;
use App\Enums\UserRole;
use App\Models\BookableUnit;
use App\Models\Business;
use App\Models\User;
use App\Models\UserNotification;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BusinessAdminService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly BusinessUserService $businessUserService,
        private readonly NotificationService $notificationService,
        private readonly BusinessCategoryService $categoryService,
    ) {}

    public static function cleanBusinessName(string $name): string
    {
        return trim((string) (preg_replace('/\s+/', ' ', trim($name)) ?? trim($name)));
    }

    public static function normalizeBusinessName(string $name): string
    {
        return mb_strtolower(self::cleanBusinessName($name));
    }

    public static function businessNameExists(string $name, ?int $ignoreBusinessId = null): bool
    {
        $normalized = self::normalizeBusinessName($name);
        if ($normalized === '') {
            return false;
        }

        return Business::query()
            ->when($ignoreBusinessId !== null, fn ($q) => $q->whereKeyNot($ignoreBusinessId))
            ->get(['id', 'name'])
            ->contains(fn (Business $b): bool => self::normalizeBusinessName($b->name) === $normalized);
    }

    /**
     * Onboard a new partner business with its first bookable unit and optional owner account.
     *
     * @param  array<string, mixed>  $payload
     */
    public function onboardBusiness(User $actor, array $payload): Business
    {
        $this->assertSuperAdmin($actor, 'Only Super Admins can onboard partner businesses.');

        $category = $this->categoryService->resolveOrFallback($payload['category'] ?? null, activeOnly: false);
        $name = self::cleanBusinessName((string) ($payload['name'] ?? ''));
        $unitLabel = trim((string) ($payload['unit_label'] ?? '')) ?: $category->defaultUnitLabel();
        $sessionLabel = trim((string) ($payload['session_label'] ?? '')) ?: $category->defaultSessionLabel();

        return DB::transaction(function () use ($actor, $payload, $category, $name, $unitLabel, $sessionLabel): Business {
            $this->assertUniqueBusinessName($name);

            $baseSlug = Str::slug($name) ?: 'business';
            $slug = $baseSlug;
            $suffix = 1;
            while (Business::query()->where('slug', $slug)->exists()) {
                $slug = "{$baseSlug}-{$suffix}";
                $suffix++;
            }

            $enabledModes = isset($payload['enabled_booking_modes']) && is_array($payload['enabled_booking_modes'])
                ? PricingModel::sanitizeValues($payload['enabled_booking_modes'])
                : $category->defaultBookingModes();
            if ($enabledModes === []) {
                $enabledModes = $category->defaultBookingModes();
            }

            $defaultAdvanceDays = 14;
            foreach ($enabledModes as $modeVal) {
                $parsedMode = PricingModel::tryFrom($modeVal);
                if ($parsedMode !== null) {
                    $defaultAdvanceDays = max($defaultAdvanceDays, $parsedMode->defaultAdvanceBookingDays());
                }
            }
            $advanceDays = isset($payload['max_advance_booking_days']) && (int) $payload['max_advance_booking_days'] > 0
                ? max(1, min(365, (int) $payload['max_advance_booking_days']))
                : $defaultAdvanceDays;

            $isOpen24Hours = (bool) ($payload['is_open_24_hours'] ?? false);
            $sportTypes = $category->slug === 'sports_court' && isset($payload['sport_types']) && is_array($payload['sport_types'])
                ? SportType::sanitizeValues($payload['sport_types'])
                : [];

            $business = Business::query()->create([
                'name' => $name,
                'slug' => $slug,
                'business_category_id' => $category->id,
                'sport_types' => $sportTypes !== [] ? $sportTypes : null,
                'unit_label' => $unitLabel,
                'session_label' => $sessionLabel,
                'group_sessions_enabled' => $category->supportsOpenPlay()
                    ? (bool) ($payload['group_sessions_enabled'] ?? false)
                    : false,
                'enabled_booking_modes' => $enabledModes,
                'address' => trim((string) ($payload['address'] ?? '')),
                'contact_phone' => trim((string) ($payload['contact_phone'] ?? '')),
                'operating_open_time' => $isOpen24Hours ? '00:00:00' : $this->normalizeTime((string) ($payload['operating_open_time'] ?? '06:00:00')),
                'operating_close_time' => $isOpen24Hours ? '23:59:59' : $this->normalizeTime((string) ($payload['operating_close_time'] ?? '22:00:00')),
                'is_open_24_hours' => $isOpen24Hours,
                'check_in_time' => $this->normalizeTime((string) ($payload['check_in_time'] ?? '14:00:00')),
                'check_out_time' => $this->normalizeTime((string) ($payload['check_out_time'] ?? '12:00:00')),
                'max_daily_hours_per_customer' => (int) ($payload['max_daily_hours_per_customer'] ?? 2),
                'max_advance_booking_days' => $advanceDays,
                'status' => BusinessStatus::Active,
                'subscription_status' => SubscriptionStatus::Trial,
                'trial_ends_at' => now()->addDays(30),
                'is_manually_suspended' => false,
                'accepted_payment_methods' => [PaymentMethod::GCash->value, PaymentMethod::Maya->value],
                'auto_confirm_bookings' => true,
                'payment_hold_minutes' => 15,
            ]);

            $defaultUnitPricing = PricingModel::tryFrom((string) ($payload['unit_pricing_model'] ?? ''))
                ?? $business->defaultPricingModel();
            $unitRoomType = RoomType::tryFrom(trim((string) ($payload['room_type'] ?? '')))?->value;
            $unitEnabledModes = isset($payload['unit_enabled_booking_modes']) && is_array($payload['unit_enabled_booking_modes'])
                ? PricingModel::sanitizeValues($payload['unit_enabled_booking_modes'])
                : null;

            $firstUnit = BookableUnit::query()->create([
                'business_id' => $business->id,
                'name' => trim((string) ($payload['unit_name'] ?? "{$unitLabel} 1")),
                'room_type' => $unitRoomType,
                'rate' => (float) ($payload['unit_rate'] ?? 0),
                'pricing_model' => $defaultUnitPricing,
                'enabled_booking_modes' => $unitEnabledModes !== [] ? $unitEnabledModes : null,
                'daily_rate' => isset($payload['unit_daily_rate']) && $payload['unit_daily_rate'] !== '' && $payload['unit_daily_rate'] !== null
                    ? (float) $payload['unit_daily_rate']
                    : null,
                'monthly_rate' => isset($payload['unit_monthly_rate']) && $payload['unit_monthly_rate'] !== '' && $payload['unit_monthly_rate'] !== null
                    ? (float) $payload['unit_monthly_rate']
                    : null,
                'slot_duration_minutes' => max(15, (int) ($payload['slot_duration_minutes'] ?? 60)),
                'capacity' => max(1, (int) ($payload['unit_capacity'] ?? 1)),
                'is_active' => true,
            ]);

            if (! empty($payload['default_short_time_packages']) && is_array($payload['default_short_time_packages'])) {
                foreach ($payload['default_short_time_packages'] as $pkgIndex => $pkg) {
                    $firstUnit->ratePackages()->create([
                        'label' => (string) ($pkg['label'] ?? '3 Hours'),
                        'duration_minutes' => max(60, min(1440, (int) ($pkg['duration_minutes'] ?? 180))),
                        'price' => max(0.0, (float) ($pkg['price'] ?? 0)),
                        'is_active' => true,
                        'sort_order' => $pkgIndex,
                    ]);
                }
            }

            $newOwner = null;
            $ownerEmail = mb_strtolower(trim((string) ($payload['owner_email'] ?? '')));
            $ownerPassword = (string) ($payload['owner_password'] ?? '');
            if ($ownerEmail !== '' && $ownerPassword !== '') {
                $ownerName = trim((string) ($payload['owner_name'] ?? ''));
                $newOwner = User::query()->create([
                    'name' => $ownerName !== '' ? $ownerName : "{$business->name} Owner",
                    'email' => $ownerEmail,
                    'password' => $ownerPassword,
                    'role' => UserRole::BusinessOwner,
                    'business_id' => $business->id,
                    'email_verified_at' => now(),
                ]);
            }

            $this->auditLogger->log(
                user: $actor,
                business: $business,
                action: 'business.onboarded',
                subject: $business->name,
                newValues: [
                    'category' => $category->slug,
                    'sport_types' => $business->sportTypeValues(),
                    'subscription_status' => SubscriptionStatus::Trial->value,
                    'group_sessions_enabled' => $business->group_sessions_enabled,
                ],
            );

            if ($newOwner !== null && empty($payload['skip_welcome_notification'])) {
                $this->notificationService->notifyUser(
                    user: $newOwner,
                    type: 'business.welcome',
                    title: "Welcome to {$business->name}",
                    body: 'Your partner business portal is live with a 30-day free trial. Configure your payment accounts and operating hours in Settings.',
                    actionUrl: '/owner/settings',
                    severity: UserNotification::SEVERITY_SUCCESS,
                    business: $business,
                );
            }

            $this->notificationService->notifySuperAdmins(
                type: 'business.onboarded',
                title: 'New Partner Business Onboarded',
                body: "{$actor->name} onboarded {$business->name} ({$category->label()}).",
                actionUrl: '/admin/businesses',
                severity: UserNotification::SEVERITY_INFO,
                business: $business,
                excludeUserId: $actor->id,
            );

            return $business->fresh(['businessCategory', 'bookableUnits', 'owners']);
        });
    }

    /**
     * Update an existing partner business profile and operational parameters.
     *
     * @param  array<string, mixed>  $payload
     */
    public function updateBusiness(User $actor, Business $business, array $payload): Business
    {
        $this->assertSuperAdmin($actor, 'Only Super Admins can edit partner business profiles.');

        return DB::transaction(function () use ($actor, $business, $payload): Business {
            $locked = Business::query()->with('businessCategory')->whereKey($business->id)->lockForUpdate()->firstOrFail();

            $oldValues = [
                'name' => $locked->name,
                'category' => $locked->categorySlug(),
                'sport_types' => $locked->sportTypeValues(),
                'status' => $locked->status->value,
                'unit_label' => $locked->unit_label,
                'session_label' => $locked->session_label,
                'group_sessions_enabled' => $locked->group_sessions_enabled,
                'operating_open_time' => $locked->operating_open_time,
                'operating_close_time' => $locked->operating_close_time,
                'max_daily_hours_per_customer' => $locked->max_daily_hours_per_customer,
            ];

            $requestedCategory = $payload['category'] ?? null;
            $category = ($requestedCategory !== null && $requestedCategory !== '')
                ? ($this->categoryService->findBySlug((string) $requestedCategory) ?? $locked->businessCategory ?? $this->categoryService->fallbackCategory())
                : ($locked->businessCategory ?? $this->categoryService->fallbackCategory());
            $status = BusinessStatus::tryFrom((string) ($payload['status'] ?? '')) ?? $locked->status;
            $nextName = self::cleanBusinessName((string) ($payload['name'] ?? $locked->name));

            $this->assertUniqueBusinessName($nextName, $locked->id);

            $nextEnabledModes = array_key_exists('enabled_booking_modes', $payload) && is_array($payload['enabled_booking_modes'])
                ? (PricingModel::sanitizeValues($payload['enabled_booking_modes']) ?: $locked->enabledBookingModeValues())
                : $locked->enabled_booking_modes;

            $isOpen24Hours = array_key_exists('is_open_24_hours', $payload)
                ? (bool) $payload['is_open_24_hours']
                : (bool) $locked->is_open_24_hours;

            $nextSportTypes = $category->slug === 'sports_court'
                ? (array_key_exists('sport_types', $payload) && is_array($payload['sport_types'])
                    ? (SportType::sanitizeValues($payload['sport_types']) ?: null)
                    : $locked->sport_types)
                : null;

            $locked->update([
                'name' => $nextName,
                'business_category_id' => $category->id,
                'sport_types' => $nextSportTypes,
                'status' => $status,
                'unit_label' => trim((string) ($payload['unit_label'] ?? $locked->unit_label)),
                'session_label' => trim((string) ($payload['session_label'] ?? $locked->session_label)) ?: $category->defaultSessionLabel(),
                'group_sessions_enabled' => $category->supportsOpenPlay()
                    ? (bool) ($payload['group_sessions_enabled'] ?? $locked->group_sessions_enabled)
                    : false,
                'enabled_booking_modes' => $nextEnabledModes,
                'address' => trim((string) ($payload['address'] ?? $locked->address)),
                'contact_phone' => trim((string) ($payload['contact_phone'] ?? $locked->contact_phone)),
                'is_open_24_hours' => $isOpen24Hours,
                'operating_open_time' => $isOpen24Hours ? '00:00:00' : $this->normalizeTime((string) ($payload['operating_open_time'] ?? $locked->operating_open_time)),
                'operating_close_time' => $isOpen24Hours ? '23:59:59' : $this->normalizeTime((string) ($payload['operating_close_time'] ?? $locked->operating_close_time)),
                'check_in_time' => array_key_exists('check_in_time', $payload)
                    ? $this->normalizeTime((string) $payload['check_in_time'])
                    : $locked->check_in_time,
                'check_out_time' => array_key_exists('check_out_time', $payload)
                    ? $this->normalizeTime((string) $payload['check_out_time'])
                    : $locked->check_out_time,
                'max_daily_hours_per_customer' => (int) ($payload['max_daily_hours_per_customer'] ?? $locked->max_daily_hours_per_customer),
                'max_advance_booking_days' => array_key_exists('max_advance_booking_days', $payload)
                    ? max(1, min(365, (int) $payload['max_advance_booking_days']))
                    : $locked->max_advance_booking_days,
            ]);

            $this->auditLogger->log(
                user: $actor,
                business: $locked,
                action: 'business.updated',
                subject: $locked->name,
                oldValues: $oldValues,
                newValues: [
                    'name' => $locked->name,
                    'category' => $category->slug,
                    'sport_types' => $locked->sportTypeValues(),
                    'status' => $locked->status->value,
                    'unit_label' => $locked->unit_label,
                    'session_label' => $locked->session_label,
                    'group_sessions_enabled' => $locked->group_sessions_enabled,
                    'operating_open_time' => $locked->operating_open_time,
                    'operating_close_time' => $locked->operating_close_time,
                    'max_daily_hours_per_customer' => $locked->max_daily_hours_per_customer,
                ],
            );

            return $locked->fresh(['businessCategory', 'bookableUnits', 'owners']);
        });
    }

    /**
     * Add a new bookable unit to an existing partner business.
     *
     * @param  array<string, mixed>  $payload
     */
    public function addUnit(User $actor, Business $business, array $payload): BookableUnit
    {
        $this->assertSuperAdmin($actor, 'Only Super Admins can add bookable units from the admin console.');

        return DB::transaction(function () use ($actor, $business, $payload): BookableUnit {
            $pricingModel = PricingModel::tryFrom((string) ($payload['pricing_model'] ?? ''))
                ?? $business->defaultPricingModel();
            $roomType = RoomType::tryFrom(trim((string) ($payload['room_type'] ?? '')))?->value;

            $unitEnabledModes = isset($payload['enabled_booking_modes']) && is_array($payload['enabled_booking_modes'])
                ? PricingModel::sanitizeValues($payload['enabled_booking_modes'])
                : null;

            $unit = BookableUnit::query()->create([
                'business_id' => $business->id,
                'name' => trim((string) ($payload['name'] ?? '')),
                'description' => trim((string) ($payload['description'] ?? '')) ?: null,
                'room_type' => $roomType,
                'rate' => (float) ($payload['rate'] ?? 0),
                'pricing_model' => $pricingModel,
                'enabled_booking_modes' => $unitEnabledModes !== [] ? $unitEnabledModes : null,
                'allow_half_hour' => $pricingModel === PricingModel::PerHour ? (bool) ($payload['allow_half_hour'] ?? false) : false,
                'daily_rate' => isset($payload['daily_rate']) && $payload['daily_rate'] !== '' && $payload['daily_rate'] !== null
                    ? (float) $payload['daily_rate']
                    : null,
                'monthly_rate' => isset($payload['monthly_rate']) && $payload['monthly_rate'] !== '' && $payload['monthly_rate'] !== null
                    ? (float) $payload['monthly_rate']
                    : null,
                'slot_duration_minutes' => max(15, (int) ($payload['slot_duration_minutes'] ?? 60)),
                'capacity' => max(1, (int) ($payload['capacity'] ?? 1)),
                'is_active' => (bool) ($payload['is_active'] ?? true),
            ]);

            $this->auditLogger->log(
                user: $actor,
                business: $business,
                action: 'unit.created',
                subject: "{$business->name} · {$unit->name}",
                newValues: [
                    'unit_id' => $unit->id,
                    'room_type' => $unit->room_type?->value,
                    'rate' => $unit->rate,
                    'pricing_model' => $unit->pricing_model->value,
                    'slot_duration_minutes' => $unit->slot_duration_minutes,
                    'capacity' => $unit->capacity,
                    'is_active' => $unit->is_active,
                ],
            );

            return $unit;
        });
    }

    /**
     * Update a bookable unit's configuration.
     *
     * @param  array<string, mixed>  $payload
     */
    public function updateUnit(User $actor, BookableUnit $unit, array $payload): BookableUnit
    {
        $this->assertSuperAdmin($actor, 'Only Super Admins can edit bookable units from the admin console.');

        return DB::transaction(function () use ($actor, $unit, $payload): BookableUnit {
            $locked = BookableUnit::query()->with('business')->whereKey($unit->id)->lockForUpdate()->firstOrFail();

            $oldValues = [
                'name' => $locked->name,
                'room_type' => $locked->room_type?->value,
                'rate' => $locked->rate,
                'pricing_model' => ($locked->pricing_model ?? PricingModel::PerHour)->value,
                'slot_duration_minutes' => $locked->slot_duration_minutes,
                'capacity' => $locked->capacity,
                'is_active' => $locked->is_active,
            ];

            $nextPricing = PricingModel::tryFrom((string) ($payload['pricing_model'] ?? ''))
                ?? ($locked->pricing_model ?? PricingModel::PerHour);
            $nextRoomType = array_key_exists('room_type', $payload)
                ? RoomType::tryFrom(trim((string) ($payload['room_type'] ?? '')))?->value
                : $locked->room_type?->value;

            $nextUnitModes = array_key_exists('enabled_booking_modes', $payload)
                ? (is_array($payload['enabled_booking_modes']) && $payload['enabled_booking_modes'] !== []
                    ? PricingModel::sanitizeValues($payload['enabled_booking_modes'])
                    : null)
                : $locked->enabled_booking_modes;

            $locked->update([
                'name' => trim((string) ($payload['name'] ?? $locked->name)),
                'description' => array_key_exists('description', $payload)
                    ? (trim((string) $payload['description']) ?: null)
                    : $locked->description,
                'room_type' => $nextRoomType,
                'rate' => (float) ($payload['rate'] ?? $locked->rate),
                'pricing_model' => $nextPricing,
                'enabled_booking_modes' => $nextUnitModes,
                'allow_half_hour' => $nextPricing === PricingModel::PerHour ? $locked->allow_half_hour : false,
                'daily_rate' => array_key_exists('daily_rate', $payload)
                    ? ($payload['daily_rate'] !== '' && $payload['daily_rate'] !== null ? (float) $payload['daily_rate'] : null)
                    : $locked->daily_rate,
                'monthly_rate' => array_key_exists('monthly_rate', $payload)
                    ? ($payload['monthly_rate'] !== '' && $payload['monthly_rate'] !== null ? (float) $payload['monthly_rate'] : null)
                    : $locked->monthly_rate,
                'slot_duration_minutes' => max(15, (int) ($payload['slot_duration_minutes'] ?? $locked->slot_duration_minutes)),
                'capacity' => max(1, (int) ($payload['capacity'] ?? $locked->capacity)),
                'is_active' => (bool) ($payload['is_active'] ?? $locked->is_active),
            ]);

            $this->auditLogger->log(
                user: $actor,
                business: $locked->business,
                action: 'unit.updated',
                subject: "{$locked->business?->name} · {$locked->name}",
                oldValues: $oldValues,
                newValues: [
                    'name' => $locked->name,
                    'room_type' => $locked->room_type?->value,
                    'rate' => $locked->rate,
                    'pricing_model' => $locked->pricing_model->value,
                    'slot_duration_minutes' => $locked->slot_duration_minutes,
                    'capacity' => $locked->capacity,
                    'is_active' => $locked->is_active,
                ],
            );

            return $locked->fresh();
        });
    }

    /**
     * Toggle a bookable unit between Active and Paused.
     */
    public function toggleUnitActive(User $actor, BookableUnit $unit): BookableUnit
    {
        $this->assertSuperAdmin($actor, 'Only Super Admins can toggle unit availability from the admin console.');

        return DB::transaction(function () use ($actor, $unit): BookableUnit {
            $locked = BookableUnit::query()->with('business')->whereKey($unit->id)->lockForUpdate()->firstOrFail();
            $wasActive = $locked->is_active;

            $locked->update([
                'is_active' => ! $wasActive,
            ]);

            $this->auditLogger->log(
                user: $actor,
                business: $locked->business,
                action: 'unit.toggled',
                subject: "{$locked->business?->name} · {$locked->name}",
                oldValues: ['is_active' => $wasActive],
                newValues: ['is_active' => $locked->is_active],
            );

            return $locked->fresh();
        });
    }

    /**
     * Create and bind a new business_owner account to a partner business.
     */
    public function assignOwner(User $actor, Business $business, string $name, string $email, string $password): User
    {
        return $this->businessUserService->createBusinessUser(
            actor: $actor,
            business: $business,
            role: UserRole::BusinessOwner,
            name: $name,
            email: $email,
            password: $password,
        );
    }

    /**
     * Reset a business_owner account password without ever logging credentials.
     */
    public function resetOwnerPassword(User $actor, User $owner, string $newPassword): User
    {
        $this->assertSuperAdmin($actor, 'Only Super Admins can reset business owner passwords.');

        if (! $owner->isBusinessOwner() || $owner->business === null) {
            throw new AuthorizationException('Password resets here are restricted to Business Owner accounts.');
        }

        return $this->businessUserService->resetBusinessUserPassword(
            actor: $actor,
            business: $owner->business,
            target: $owner,
            newPassword: $newPassword,
        );
    }

    private function assertUniqueBusinessName(string $name, ?int $ignoreBusinessId = null): void
    {
        if (self::businessNameExists($name, $ignoreBusinessId)) {
            throw new DomainException("A business named \"{$name}\" is already listed on the platform.");
        }
    }

    private function assertSuperAdmin(User $actor, string $message): void
    {
        if (! $actor->isSuperAdmin()) {
            throw new AuthorizationException($message);
        }
    }

    private function normalizeTime(string $time): string
    {
        $trimmed = trim($time);
        if (preg_match('/^\d{2}:\d{2}$/', $trimmed) === 1) {
            return "{$trimmed}:00";
        }

        return $trimmed !== '' ? $trimmed : '06:00:00';
    }
}
