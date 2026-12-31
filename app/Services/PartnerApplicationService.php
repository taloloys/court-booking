<?php

namespace App\Services;

use App\Enums\PartnerApplicationStatus;
use App\Enums\PricingModel;
use App\Enums\SportType;
use App\Models\Business;
use App\Models\PartnerApplication;
use App\Models\User;
use App\Models\UserNotification;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class PartnerApplicationService
{
    public function __construct(
        private readonly BusinessAdminService $businessAdminService,
        private readonly AuditLogger $auditLogger,
        private readonly NotificationService $notificationService,
        private readonly BusinessCategoryService $categoryService,
    ) {}

    public static function pendingApplicationNameExists(string $name, ?int $ignoreApplicationId = null): bool
    {
        $normalized = BusinessAdminService::normalizeBusinessName($name);
        if ($normalized === '') {
            return false;
        }

        return PartnerApplication::query()
            ->pending()
            ->when($ignoreApplicationId !== null, fn ($q) => $q->whereKeyNot($ignoreApplicationId))
            ->get(['id', 'business_name'])
            ->contains(fn (PartnerApplication $app): bool => BusinessAdminService::normalizeBusinessName($app->business_name) === $normalized);
    }

    /**
     * Record a public business onboarding application for Super Admin review.
     *
     * @param  array<string, mixed>  $payload
     */
    public function submitApplication(array $payload): PartnerApplication
    {
        $category = $this->categoryService->resolveOrFallback($payload['category'] ?? null, activeOnly: true);
        $businessName = BusinessAdminService::cleanBusinessName((string) ($payload['business_name'] ?? ''));
        $unitLabel = trim((string) ($payload['unit_label'] ?? '')) ?: $category->defaultUnitLabel();
        $unitsCount = max(1, min(50, (int) ($payload['units_count'] ?? 1)));
        $startingRate = max(0.0, (float) ($payload['starting_rate'] ?? 0));

        return DB::transaction(function () use ($payload, $category, $businessName, $unitLabel, $unitsCount, $startingRate): PartnerApplication {
            if (BusinessAdminService::businessNameExists($businessName)) {
                throw new DomainException("A business named \"{$businessName}\" is already listed. Please use a distinct business or branch name.");
            }

            if (self::pendingApplicationNameExists($businessName)) {
                throw new DomainException("An application for \"{$businessName}\" is already pending review.");
            }

            $preferredModes = isset($payload['preferred_booking_modes']) && is_array($payload['preferred_booking_modes'])
                ? PricingModel::sanitizeValues($payload['preferred_booking_modes'])
                : $category->defaultBookingModes();
            if ($preferredModes === []) {
                $preferredModes = $category->defaultBookingModes();
            }

            $normalizedEmail = mb_strtolower(trim((string) ($payload['contact_email'] ?? '')));
            if ($normalizedEmail !== '') {
                $emailTaken = User::query()->whereRaw('LOWER(email) = ?', [$normalizedEmail])->exists()
                    || PartnerApplication::query()->pending()->whereRaw('LOWER(contact_email) = ?', [$normalizedEmail])->exists();
                if ($emailTaken) {
                    throw new DomainException('This work email cannot be used for a new application right now. Please use another email or contact support.');
                }
            }

            $rawPassword = (string) ($payload['owner_password'] ?? '');
            $hashedPassword = trim($rawPassword) !== ''
                ? Hash::make($rawPassword)
                : null;
            $isOpen24Hours = (bool) ($payload['is_open_24_hours'] ?? false);
            $sportTypes = $category->slug === 'sports_court' && isset($payload['sport_types']) && is_array($payload['sport_types'])
                ? SportType::sanitizeValues($payload['sport_types'])
                : [];

            $application = PartnerApplication::query()->create([
                'reference_code' => $this->generateReferenceCode(),
                'business_name' => $businessName,
                'business_category_id' => $category->id,
                'sport_types' => $sportTypes !== [] ? $sportTypes : null,
                'unit_label' => $unitLabel,
                'preferred_booking_modes' => $preferredModes,
                'is_open_24_hours' => $isOpen24Hours,
                'operating_open_time' => $isOpen24Hours ? '00:00:00' : (($payload['operating_open_time'] ?? null) ?: null),
                'operating_close_time' => $isOpen24Hours ? '23:59:59' : (($payload['operating_close_time'] ?? null) ?: null),
                'units_count' => $unitsCount,
                'starting_rate' => $startingRate,
                'address' => trim((string) ($payload['address'] ?? '')),
                'contact_name' => trim((string) ($payload['contact_name'] ?? '')),
                'contact_phone' => trim((string) ($payload['contact_phone'] ?? '')),
                'contact_email' => $normalizedEmail,
                'owner_password' => $hashedPassword,
                'notes' => trim((string) ($payload['notes'] ?? '')) ?: null,
                'status' => PartnerApplicationStatus::Pending,
            ]);

            $this->auditLogger->log(
                user: null,
                business: null,
                action: 'partner_application.submitted',
                subject: "{$application->business_name} ({$application->reference_code})",
                newValues: [
                    'application_id' => $application->id,
                    'category' => $category->slug,
                    'units_count' => $unitsCount,
                    'contact_phone' => $application->contact_phone,
                    'contact_email' => $application->contact_email,
                ],
            );

            $this->notificationService->notifySuperAdmins(
                type: 'partner_application.submitted',
                title: 'New Partner Application',
                body: "{$application->business_name} ({$category->label()}) applied for a 30-day free trial — Ref {$application->reference_code}.",
                actionUrl: '/admin/businesses#pending-applications',
                severity: UserNotification::SEVERITY_INFO,
            );

            return $application;
        });
    }

    /**
     * Approve a pending partner application, onboard the business + units on a 30-day free trial,
     * and optionally create its initial owner account.
     */
    public function approveApplication(
        User $actor,
        PartnerApplication $application,
        ?string $ownerPassword = null,
        ?string $reviewNotes = null,
    ): Business {
        $this->assertSuperAdmin($actor, 'Only Super Admins can approve partner applications.');

        return DB::transaction(function () use ($actor, $application, $ownerPassword, $reviewNotes): Business {
            $locked = PartnerApplication::query()->with('businessCategory')->whereKey($application->id)->lockForUpdate()->firstOrFail();

            if (! $locked->isPending()) {
                throw new DomainException('This partner application has already been reviewed.');
            }

            if (BusinessAdminService::businessNameExists($locked->business_name)) {
                throw new DomainException("Cannot approve: a business named \"{$locked->business_name}\" is already listed. Decline this duplicate application instead.");
            }

            $rawOverridePassword = (string) ($ownerPassword ?? '');
            $effectivePassword = trim($rawOverridePassword) !== ''
                ? $rawOverridePassword
                : (is_string($locked->owner_password) ? $locked->owner_password : '');
            $normalizedEmail = mb_strtolower(trim((string) $locked->contact_email));
            $createOwnerEmail = '';
            if (trim($effectivePassword) !== '' && $normalizedEmail !== '' && ! User::query()->whereRaw('LOWER(email) = ?', [$normalizedEmail])->exists()) {
                $createOwnerEmail = $normalizedEmail;
            }

            $category = $locked->businessCategory ?? $this->categoryService->fallbackCategory();
            $enabledModes = is_array($locked->preferred_booking_modes) && $locked->preferred_booking_modes !== []
                ? PricingModel::sanitizeValues($locked->preferred_booking_modes)
                : $category->defaultBookingModes();
            if ($enabledModes === []) {
                $enabledModes = $category->defaultBookingModes();
            }

            $hasShortTime = in_array(PricingModel::ShortTime->value, $enabledModes, true);
            $hasPerDay = in_array(PricingModel::PerDay->value, $enabledModes, true);
            $hasPerMonth = in_array(PricingModel::PerMonth->value, $enabledModes, true);

            $defaultShortTimePackages = $hasShortTime
                ? [
                    [
                        'label' => '3 Hours',
                        'duration_minutes' => 180,
                        'price' => $hasPerDay && $locked->starting_rate > 0
                            ? round($locked->starting_rate * 0.5, 2)
                            : $locked->starting_rate,
                    ],
                ]
                : [];

            $business = $this->businessAdminService->onboardBusiness($actor, [
                'name' => $locked->business_name,
                'category' => $category->slug,
                'sport_types' => $locked->sportTypeValues(),
                'unit_label' => $locked->unit_label,
                'address' => $locked->address,
                'contact_phone' => $locked->contact_phone,
                'is_open_24_hours' => (bool) $locked->is_open_24_hours,
                'operating_open_time' => $locked->operating_open_time ?? '06:00:00',
                'operating_close_time' => $locked->operating_close_time ?? '22:00:00',
                'group_sessions_enabled' => $category->supportsOpenPlay() && $category->default_group_sessions_enabled,
                'enabled_booking_modes' => $enabledModes,
                'unit_name' => "{$locked->unit_label} 1",
                'unit_rate' => $locked->starting_rate,
                'unit_enabled_booking_modes' => $enabledModes,
                'unit_daily_rate' => $hasPerDay ? $locked->starting_rate : null,
                'unit_monthly_rate' => $hasPerMonth ? $locked->starting_rate : null,
                'default_short_time_packages' => $defaultShortTimePackages,
                'slot_duration_minutes' => 60,
                'owner_name' => $locked->contact_name,
                'owner_email' => $createOwnerEmail,
                'owner_password' => $createOwnerEmail !== '' ? $effectivePassword : '',
                'skip_welcome_notification' => true,
            ]);

            // Auto-provision additional initial units (up to form max of 50)
            $extraUnits = min(50, max(1, $locked->units_count));
            for ($i = 2; $i <= $extraUnits; $i++) {
                $unit = $this->businessAdminService->addUnit($actor, $business, [
                    'name' => "{$locked->unit_label} {$i}",
                    'rate' => $locked->starting_rate,
                    'enabled_booking_modes' => $enabledModes,
                    'daily_rate' => $hasPerDay ? $locked->starting_rate : null,
                    'monthly_rate' => $hasPerMonth ? $locked->starting_rate : null,
                    'slot_duration_minutes' => 60,
                    'capacity' => 1,
                    'is_active' => true,
                ]);

                foreach ($defaultShortTimePackages as $pkgIndex => $pkg) {
                    $unit->ratePackages()->create([
                        'label' => $pkg['label'],
                        'duration_minutes' => $pkg['duration_minutes'],
                        'price' => $pkg['price'],
                        'is_active' => true,
                        'sort_order' => $pkgIndex,
                    ]);
                }
            }

            $locked->update([
                'status' => PartnerApplicationStatus::Approved,
                'owner_password' => null,
                'approved_business_id' => $business->id,
                'reviewed_by_user_id' => $actor->id,
                'reviewed_at' => now(),
                'review_notes' => trim((string) $reviewNotes) ?: null,
            ]);

            $this->auditLogger->log(
                user: $actor,
                business: $business,
                action: 'partner_application.approved',
                subject: "{$locked->business_name} ({$locked->reference_code})",
                oldValues: ['status' => PartnerApplicationStatus::Pending->value],
                newValues: [
                    'status' => PartnerApplicationStatus::Approved->value,
                    'business_id' => $business->id,
                    'units_provisioned' => $extraUnits,
                    'owner_account_created' => $createOwnerEmail !== '',
                ],
            );

            $freshBusiness = $business->fresh(['bookableUnits', 'owners']);

            if ($createOwnerEmail !== '') {
                $this->notificationService->notifyBusinessOwners(
                    business: $freshBusiness,
                    type: 'partner_application.welcome',
                    title: "Welcome to {$freshBusiness->name}!",
                    body: "Your 30-day free trial is live with {$extraUnits} configured ".($extraUnits === 1 ? strtolower($locked->unit_label) : strtolower(Str::plural($locked->unit_label))).'. Configure your payment QR and hours in Settings.',
                    actionUrl: '/owner/settings',
                    severity: UserNotification::SEVERITY_SUCCESS,
                );
            }

            $this->notificationService->notifySuperAdmins(
                type: 'partner_application.approved',
                title: 'Partner Application Approved',
                body: "{$actor->name} approved {$locked->business_name} ({$locked->reference_code}) on a 30-day free trial.",
                actionUrl: '/admin/businesses',
                severity: UserNotification::SEVERITY_SUCCESS,
                business: $freshBusiness,
                excludeUserId: $actor->id,
            );

            return $freshBusiness;
        });
    }

    /**
     * Decline a pending partner application with an optional note.
     */
    public function rejectApplication(User $actor, PartnerApplication $application, ?string $reason = null): PartnerApplication
    {
        $this->assertSuperAdmin($actor, 'Only Super Admins can decline partner applications.');

        return DB::transaction(function () use ($actor, $application, $reason): PartnerApplication {
            $locked = PartnerApplication::query()->whereKey($application->id)->lockForUpdate()->firstOrFail();

            if (! $locked->isPending()) {
                throw new DomainException('This partner application has already been reviewed.');
            }

            $trimmedReason = trim((string) $reason) ?: null;

            $locked->update([
                'status' => PartnerApplicationStatus::Rejected,
                'owner_password' => null,
                'reviewed_by_user_id' => $actor->id,
                'reviewed_at' => now(),
                'review_notes' => $trimmedReason,
            ]);

            $this->auditLogger->log(
                user: $actor,
                business: null,
                action: 'partner_application.rejected',
                subject: "{$locked->business_name} ({$locked->reference_code})",
                oldValues: ['status' => PartnerApplicationStatus::Pending->value],
                newValues: [
                    'status' => PartnerApplicationStatus::Rejected->value,
                    'review_notes' => $trimmedReason,
                ],
            );

            return $locked->fresh();
        });
    }

    private function generateReferenceCode(): string
    {
        $dateStamp = now('Asia/Manila')->format('Ymd');

        do {
            $candidate = 'PA-'.$dateStamp.'-'.strtoupper(Str::random(4));
        } while (PartnerApplication::query()->where('reference_code', $candidate)->exists());

        return $candidate;
    }

    private function assertSuperAdmin(User $actor, string $message): void
    {
        if (! $actor->isSuperAdmin()) {
            throw new AuthorizationException($message);
        }
    }
}
