<?php

namespace App\Models;

use App\Enums\BusinessStatus;
use App\Enums\PaymentMethod;
use App\Enums\PricingModel;
use App\Enums\RoomType;
use App\Enums\SportType;
use App\Enums\SubscriptionStatus;
use App\Enums\ThemePreset;
use App\Enums\UserRole;
use Carbon\CarbonImmutable;
use Database\Factories\BusinessFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

#[Fillable([
    'name',
    'slug',
    'business_category_id',
    'sport_types',
    'unit_label',
    'session_label',
    'group_sessions_enabled',
    'enabled_booking_modes',
    'address',
    'lat',
    'lng',
    'contact_phone',
    'description',
    'rules',
    'theme_preset',
    'cover_photo_path',
    'gallery_photos',
    'operating_open_time',
    'operating_close_time',
    'is_open_24_hours',
    'check_in_time',
    'check_out_time',
    'max_daily_hours_per_customer',
    'max_advance_booking_days',
    'status',
    'subscription_status',
    'trial_ends_at',
    'subscription_ends_at',
    'is_manually_suspended',
    'suspension_reason',
    'gcash_qr_path',
    'maya_qr_path',
    'gcash_account_name',
    'gcash_account_number',
    'payment_accounts',
    'accepted_payment_methods',
    'auto_confirm_bookings',
    'payment_hold_minutes',
])]
class Business extends Model
{
    /** @use HasFactory<BusinessFactory> */
    use HasFactory;

    public const SUBSCRIPTION_GRACE_DAYS = 5;

    public const SUBSCRIPTION_WARNING_DAYS = 5;

    protected function casts(): array
    {
        return [
            'business_category_id' => 'integer',
            'sport_types' => 'array',
            'group_sessions_enabled' => 'boolean',
            'enabled_booking_modes' => 'array',
            'lat' => 'float',
            'lng' => 'float',
            'gallery_photos' => 'array',
            'is_open_24_hours' => 'boolean',
            'max_daily_hours_per_customer' => 'integer',
            'max_advance_booking_days' => 'integer',
            'status' => BusinessStatus::class,
            'subscription_status' => SubscriptionStatus::class,
            'trial_ends_at' => 'datetime',
            'subscription_ends_at' => 'datetime',
            'is_manually_suspended' => 'boolean',
            'payment_accounts' => 'array',
            'accepted_payment_methods' => 'array',
            'auto_confirm_bookings' => 'boolean',
            'payment_hold_minutes' => 'integer',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', BusinessStatus::Active->value);
    }

    public function scopeCategory(Builder $query, BusinessCategory|string $category): Builder
    {
        if ($category instanceof BusinessCategory) {
            return $query->where('business_category_id', $category->id);
        }

        return $query->whereHas('businessCategory', fn (Builder $q) => $q->where('slug', $category));
    }

    public function scopeAcceptingBookings(Builder $query): Builder
    {
        $graceCutoff = now()->subDays(self::SUBSCRIPTION_GRACE_DAYS);

        return $query->active()
            ->where('is_manually_suspended', false)
            ->where('subscription_status', '!=', SubscriptionStatus::Suspended->value)
            ->where(function (Builder $sub) use ($graceCutoff): void {
                $sub->where(function (Builder $trial) use ($graceCutoff): void {
                    $trial->where('subscription_status', SubscriptionStatus::Trial->value)
                        ->where(fn (Builder $t) => $t->whereNull('trial_ends_at')->orWhere('trial_ends_at', '>', $graceCutoff));
                })->orWhere(function (Builder $active) use ($graceCutoff): void {
                    $active->where('subscription_status', SubscriptionStatus::Active->value)
                        ->where(fn (Builder $a) => $a->whereNull('subscription_ends_at')->orWhere('subscription_ends_at', '>', $graceCutoff));
                })->orWhere(function (Builder $pastDue) use ($graceCutoff): void {
                    $pastDue->where('subscription_status', SubscriptionStatus::PastDue->value)
                        ->where(function (Builder $p) use ($graceCutoff): void {
                            $p->where(fn (Builder $s) => $s->whereNotNull('subscription_ends_at')->where('subscription_ends_at', '>', $graceCutoff))
                                ->orWhere(fn (Builder $t) => $t->whereNull('subscription_ends_at')->whereNotNull('trial_ends_at')->where('trial_ends_at', '>', $graceCutoff))
                                ->orWhere(fn (Builder $n) => $n->whereNull('subscription_ends_at')->whereNull('trial_ends_at'));
                        });
                });
            });
    }

    public function scopeSubscriptionPastDue(Builder $query): Builder
    {
        $now = now();
        $graceCutoff = $now->copy()->subDays(self::SUBSCRIPTION_GRACE_DAYS);

        return $query->where('is_manually_suspended', false)
            ->where('subscription_status', '!=', SubscriptionStatus::Suspended->value)
            ->where(function (Builder $q) use ($now, $graceCutoff): void {
                $q->where(function (Builder $trial) use ($now, $graceCutoff): void {
                    $trial->where('subscription_status', SubscriptionStatus::Trial->value)
                        ->whereNotNull('trial_ends_at')
                        ->where('trial_ends_at', '<=', $now)
                        ->where('trial_ends_at', '>', $graceCutoff);
                })->orWhere(function (Builder $active) use ($now, $graceCutoff): void {
                    $active->where('subscription_status', SubscriptionStatus::Active->value)
                        ->whereNotNull('subscription_ends_at')
                        ->where('subscription_ends_at', '<=', $now)
                        ->where('subscription_ends_at', '>', $graceCutoff);
                })->orWhere(function (Builder $pastDue) use ($now, $graceCutoff): void {
                    $pastDue->where('subscription_status', SubscriptionStatus::PastDue->value)
                        ->where(function (Builder $p) use ($now, $graceCutoff): void {
                            $p->where(fn (Builder $s) => $s->whereNotNull('subscription_ends_at')->where('subscription_ends_at', '<=', $now)->where('subscription_ends_at', '>', $graceCutoff))
                                ->orWhere(fn (Builder $t) => $t->whereNull('subscription_ends_at')->whereNotNull('trial_ends_at')->where('trial_ends_at', '<=', $now)->where('trial_ends_at', '>', $graceCutoff));
                        });
                });
            });
    }

    public function scopeSubscriptionExpired(Builder $query): Builder
    {
        $graceCutoff = now()->subDays(self::SUBSCRIPTION_GRACE_DAYS);

        return $query->where('is_manually_suspended', false)
            ->where('subscription_status', '!=', SubscriptionStatus::Suspended->value)
            ->where(function (Builder $q) use ($graceCutoff): void {
                $q->where(function (Builder $trial) use ($graceCutoff): void {
                    $trial->where('subscription_status', SubscriptionStatus::Trial->value)
                        ->whereNotNull('trial_ends_at')
                        ->where('trial_ends_at', '<=', $graceCutoff);
                })->orWhere(function (Builder $active) use ($graceCutoff): void {
                    $active->where('subscription_status', SubscriptionStatus::Active->value)
                        ->whereNotNull('subscription_ends_at')
                        ->where('subscription_ends_at', '<=', $graceCutoff);
                })->orWhere(function (Builder $pastDue) use ($graceCutoff): void {
                    $pastDue->where('subscription_status', SubscriptionStatus::PastDue->value)
                        ->where(function (Builder $p) use ($graceCutoff): void {
                            $p->where(fn (Builder $s) => $s->whereNotNull('subscription_ends_at')->where('subscription_ends_at', '<=', $graceCutoff))
                                ->orWhere(fn (Builder $t) => $t->whereNull('subscription_ends_at')->whereNotNull('trial_ends_at')->where('trial_ends_at', '<=', $graceCutoff));
                        });
                });
            });
    }

    public function businessCategory(): BelongsTo
    {
        return $this->belongsTo(BusinessCategory::class, 'business_category_id');
    }

    public function categoryLabel(): string
    {
        return $this->businessCategory?->name ?? 'Other Services';
    }

    public function categorySlug(): string
    {
        return $this->businessCategory?->slug ?? 'other';
    }

    public function isSportsCategory(): bool
    {
        return $this->categorySlug() === 'sports_court';
    }

    /**
     * @return array<int, string>
     */
    public function sportTypeValues(): array
    {
        if (! $this->isSportsCategory()) {
            return [];
        }

        return is_array($this->sport_types) ? SportType::sanitizeValues($this->sport_types) : [];
    }

    /**
     * @return array<int, SportType>
     */
    public function sportTypes(): array
    {
        return array_values(array_filter(array_map(
            static fn (string $val): ?SportType => SportType::tryFrom($val),
            $this->sportTypeValues(),
        )));
    }

    public function sportTypesLabel(): ?string
    {
        $labels = array_map(
            static fn (SportType $sport): string => $sport->shortLabel(),
            $this->sportTypes(),
        );

        return $labels !== [] ? implode(' · ', $labels) : null;
    }

    public function categoryWithSportsLabel(): string
    {
        $sportLabel = $this->sportTypesLabel();

        return $sportLabel !== null
            ? "{$this->categoryLabel()} · {$sportLabel}"
            : $this->categoryLabel();
    }

    public function hasSportType(SportType|string $sport): bool
    {
        $value = $sport instanceof SportType ? $sport->value : trim($sport);

        return in_array($value, $this->sportTypeValues(), true);
    }

    /**
     * Open Play / drop-in court rotations are restricted to Sports & Courts businesses.
     */
    public function supportsOpenPlay(): bool
    {
        $category = $this->relationLoaded('businessCategory')
            ? $this->businessCategory
            : $this->businessCategory()->first();

        return $category?->supportsOpenPlay() ?? false;
    }

    public function bookableUnits(): HasMany
    {
        return $this->hasMany(BookableUnit::class);
    }

    public function activeUnits(): HasMany
    {
        return $this->hasMany(BookableUnit::class)->where('is_active', true)->orderBy('name');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function groupSessions(): HasMany
    {
        return $this->hasMany(GroupSession::class);
    }

    public function owners(): HasMany
    {
        return $this->hasMany(User::class)->where('role', UserRole::BusinessOwner->value);
    }

    public function staff(): HasMany
    {
        return $this->hasMany(User::class)->where('role', UserRole::BusinessStaff->value);
    }

    public function teamUsers(): HasMany
    {
        return $this->hasMany(User::class)->whereIn('role', [
            UserRole::BusinessOwner->value,
            UserRole::BusinessStaff->value,
        ]);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    public function subscriptionPayments(): HasMany
    {
        return $this->hasMany(SubscriptionPayment::class);
    }

    public function promos(): HasMany
    {
        return $this->hasMany(BusinessPromo::class)->orderByDesc('is_active')->latest('id');
    }

    public function activePromos(): HasMany
    {
        $today = CarbonImmutable::now('Asia/Manila')->toDateString();

        return $this->hasMany(BusinessPromo::class)
            ->where('is_active', true)
            ->where(fn (Builder $q) => $q->whereNull('starts_on')->orWhereDate('starts_on', '<=', $today))
            ->where(fn (Builder $q) => $q->whereNull('ends_on')->orWhereDate('ends_on', '>=', $today))
            ->latest('id');
    }

    public function daysUntilRenewalExpiry(): ?int
    {
        $expiry = $this->renewalExpiryDate();
        if ($expiry === null) {
            return null;
        }

        return (int) now()->diffInDays($expiry, false);
    }

    public function isSubscriptionSuspended(): bool
    {
        if ($this->is_manually_suspended || $this->subscription_status === SubscriptionStatus::Suspended) {
            return true;
        }

        $expiry = $this->renewalExpiryDate();
        if ($expiry === null) {
            return false;
        }

        return $expiry->lessThanOrEqualTo(now()->subDays(self::SUBSCRIPTION_GRACE_DAYS));
    }

    public function isInGracePeriod(): bool
    {
        if ($this->isSubscriptionSuspended()) {
            return false;
        }

        $expiry = $this->renewalExpiryDate();
        if ($expiry !== null && $expiry->lessThanOrEqualTo(now())) {
            return true;
        }

        return $this->subscription_status === SubscriptionStatus::PastDue;
    }

    public function gracePeriodEndsAt(): ?Carbon
    {
        $expiry = $this->renewalExpiryDate();

        return $expiry?->copy()->addDays(self::SUBSCRIPTION_GRACE_DAYS);
    }

    public function graceDaysRemaining(): ?int
    {
        if (! $this->isInGracePeriod()) {
            return null;
        }

        $graceEnd = $this->gracePeriodEndsAt();
        if ($graceEnd === null) {
            return self::SUBSCRIPTION_GRACE_DAYS;
        }

        $remainingSeconds = now()->diffInSeconds($graceEnd, false);

        return max(1, min(self::SUBSCRIPTION_GRACE_DAYS, (int) ceil($remainingSeconds / 86400)));
    }

    public function daysOverdue(): int
    {
        $expiry = $this->renewalExpiryDate();
        if ($expiry === null || $expiry->isFuture()) {
            return 0;
        }

        return max(1, (int) ceil($expiry->diffInSeconds(now(), false) / 86400));
    }

    public function needsRenewalPopup(): bool
    {
        return $this->isInGracePeriod() || $this->isExpiringSoon(self::SUBSCRIPTION_WARNING_DAYS);
    }

    public function isExpiringSoon(int $withinDays = 7): bool
    {
        if ($this->isSubscriptionSuspended()) {
            return false;
        }

        $now = now();
        $threshold = $now->copy()->addDays($withinDays);

        if ($this->subscription_status === SubscriptionStatus::Trial && $this->trial_ends_at !== null) {
            return $this->trial_ends_at->greaterThan($now) && $this->trial_ends_at->lessThanOrEqualTo($threshold);
        }

        if ($this->subscription_status === SubscriptionStatus::Active && $this->subscription_ends_at !== null) {
            return $this->subscription_ends_at->greaterThan($now) && $this->subscription_ends_at->lessThanOrEqualTo($threshold);
        }

        return false;
    }

    public function renewalExpiryDate(): ?Carbon
    {
        if ($this->subscription_status === SubscriptionStatus::Trial) {
            return $this->trial_ends_at;
        }

        if ($this->subscription_status === SubscriptionStatus::Active) {
            return $this->subscription_ends_at;
        }

        return $this->subscription_ends_at ?? $this->trial_ends_at;
    }

    public function hasActiveSubscription(): bool
    {
        return ! $this->isSubscriptionSuspended();
    }

    public function isAcceptingPublicBookings(): bool
    {
        return $this->status === BusinessStatus::Active && $this->hasActiveSubscription();
    }

    public function unitLabelPlural(): string
    {
        return Str::plural($this->unit_label ?: 'Unit');
    }

    public function resolvedThemePreset(): string
    {
        $preset = is_string($this->theme_preset) ? $this->theme_preset : '';

        return in_array($preset, ThemePreset::values(), true)
            ? $preset
            : ThemePreset::Plum->value;
    }

    /**
     * @return array<int, PaymentMethod>
     */
    public function acceptedPaymentMethods(): array
    {
        $raw = $this->accepted_payment_methods;

        if (! is_array($raw) || $raw === []) {
            return [PaymentMethod::GCash];
        }

        $methods = [];
        foreach ($raw as $value) {
            $parsed = PaymentMethod::tryFrom((string) $value);
            if ($parsed !== null && ! in_array($parsed, $methods, true)) {
                $methods[] = $parsed;
            }
        }

        return $methods !== [] ? $methods : [PaymentMethod::GCash];
    }

    /**
     * Online e-wallet payment methods accepted for public bookings (GCash / Maya only).
     *
     * @return array<int, PaymentMethod>
     */
    public function publicPaymentMethods(): array
    {
        $raw = $this->accepted_payment_methods;
        if (! is_array($raw) || $raw === []) {
            return [];
        }

        $methods = [];
        foreach ($raw as $value) {
            $parsed = PaymentMethod::tryFrom((string) $value);
            if ($parsed !== null && $parsed->requiresQrProof() && ! in_array($parsed, $methods, true)) {
                $methods[] = $parsed;
            }
        }

        return $methods;
    }

    public function acceptsPaymentMethod(PaymentMethod $method): bool
    {
        return in_array($method, $this->acceptedPaymentMethods(), true);
    }

    public function acceptsPublicPaymentMethod(PaymentMethod $method): bool
    {
        return $method->requiresQrProof() && in_array($method, $this->publicPaymentMethods(), true);
    }

    /**
     * Resolve recipient account details for a specific online payment method,
     * falling back to the business's shared default account when no per-method override is configured.
     *
     * @return array{channel_label: string, bank_name: ?string, account_name: ?string, account_number: ?string, qr_path: ?string}
     */
    public function paymentAccountFor(PaymentMethod $method): array
    {
        $accounts = is_array($this->payment_accounts) ? $this->payment_accounts : [];
        $override = is_array($accounts[$method->value] ?? null) ? $accounts[$method->value] : [];

        $bankName = trim((string) ($override['bank_name'] ?? ''));
        $accountName = trim((string) ($override['account_name'] ?? ''));
        $accountNumber = trim((string) ($override['account_number'] ?? ''));
        $qrPath = $this->paymentQrPathFor($method);

        $resolvedName = $accountName !== ''
            ? $accountName
            : (trim((string) ($this->gcash_account_name ?? '')) ?: null);
        $resolvedNumber = $accountNumber !== ''
            ? $accountNumber
            : ($method === PaymentMethod::BankTransfer ? null : (trim((string) ($this->gcash_account_number ?? '')) ?: null));

        $channelLabel = $method === PaymentMethod::BankTransfer && $bankName !== ''
            ? "Bank Transfer ({$bankName})"
            : $method->shortLabel();

        return [
            'channel_label' => $channelLabel,
            'bank_name' => $bankName !== '' ? $bankName : null,
            'account_name' => $resolvedName,
            'account_number' => $resolvedNumber,
            'qr_path' => $qrPath,
        ];
    }

    public function paymentQrPathFor(PaymentMethod $method): ?string
    {
        $accounts = is_array($this->payment_accounts) ? $this->payment_accounts : [];
        $override = is_array($accounts[$method->value] ?? null) ? $accounts[$method->value] : [];
        $overrideQr = trim((string) ($override['qr_path'] ?? ''));

        if ($overrideQr !== '') {
            return $overrideQr;
        }

        if ($method === PaymentMethod::GCash) {
            $path = trim((string) ($this->gcash_qr_path ?? ''));

            return $path !== '' ? $path : null;
        }

        if ($method === PaymentMethod::Maya) {
            $path = trim((string) ($this->maya_qr_path ?? ''));

            return $path !== '' ? $path : null;
        }

        return null;
    }

    public function paymentQrUrlFor(PaymentMethod $method): ?string
    {
        if ($this->paymentQrPathFor($method) === null) {
            return null;
        }

        return route('businesses.payment-qr', [
            'business' => $this->slug,
            'method' => $method->value,
        ]);
    }

    public function isPaymentMethodConfigured(PaymentMethod $method): bool
    {
        if (! $method->requiresQrProof()) {
            return false;
        }

        if ($this->paymentQrPathFor($method) !== null) {
            return true;
        }

        $account = $this->paymentAccountFor($method);
        if ($method === PaymentMethod::BankTransfer) {
            return $account['account_number'] !== null && $account['bank_name'] !== null;
        }

        return $account['account_number'] !== null;
    }

    /**
     * Public online payment methods that are BOTH enabled AND have valid account details or QR configured.
     *
     * @return array<int, PaymentMethod>
     */
    public function configuredPublicPaymentMethods(): array
    {
        return array_values(array_filter(
            $this->publicPaymentMethods(),
            fn (PaymentMethod $method): bool => $this->isPaymentMethodConfigured($method),
        ));
    }

    public function hasCustomPaymentAccounts(): bool
    {
        $accounts = is_array($this->payment_accounts) ? $this->payment_accounts : [];

        foreach ($accounts as $entry) {
            if (! is_array($entry)) {
                continue;
            }
            if (
                trim((string) ($entry['account_name'] ?? '')) !== ''
                || trim((string) ($entry['account_number'] ?? '')) !== ''
                || trim((string) ($entry['bank_name'] ?? '')) !== ''
            ) {
                return true;
            }
        }

        return false;
    }

    public function hasOnlinePaymentConfigured(): bool
    {
        return $this->configuredPublicPaymentMethods() !== [];
    }

    public function isOpen24Hours(): bool
    {
        return (bool) $this->is_open_24_hours;
    }

    public function formattedOperatingHours(): string
    {
        if ($this->isOpen24Hours()) {
            return 'Open 24 Hours';
        }

        $open = CarbonImmutable::parse($this->operating_open_time)->format('h:i A');
        $close = CarbonImmutable::parse($this->operating_close_time)->format('h:i A');

        return "{$open} – {$close}";
    }

    public function startingRate(): float
    {
        $units = $this->relationLoaded('activeUnits') ? $this->activeUnits : $this->activeUnits()->get();

        if ($units->isEmpty()) {
            return 0.0;
        }

        return (float) $units->min('rate');
    }

    public function hasConsumableUnits(): bool
    {
        $units = $this->relationLoaded('activeUnits') ? $this->activeUnits : $this->activeUnits()->get();

        return $units->contains(static fn (BookableUnit $unit): bool => $unit->isConsumable());
    }

    public function allActiveUnitsConsumable(): bool
    {
        $units = $this->relationLoaded('activeUnits') ? $this->activeUnits : $this->activeUnits()->get();

        return $units->isNotEmpty() && $units->every(static fn (BookableUnit $unit): bool => $unit->isConsumable());
    }

    /**
     * @return array<int, string>
     */
    public function enabledBookingModeValues(): array
    {
        $raw = $this->enabled_booking_modes;
        if (is_array($raw)) {
            $sanitized = PricingModel::sanitizeValues($raw);
            if ($sanitized !== []) {
                return $sanitized;
            }
        }

        if ($this->businessCategory !== null) {
            return $this->businessCategory->defaultBookingModes();
        }

        return [PricingModel::PerHour->value];
    }

    /**
     * @return array<int, PricingModel>
     */
    public function enabledBookingModes(): array
    {
        return array_values(array_filter(array_map(
            static fn (string $v): ?PricingModel => PricingModel::tryFrom($v),
            $this->enabledBookingModeValues(),
        )));
    }

    public function supportsBookingMode(PricingModel|string $mode): bool
    {
        $value = $mode instanceof PricingModel ? $mode->value : trim($mode);

        return in_array($value, $this->enabledBookingModeValues(), true);
    }

    public function hasLodgingModes(): bool
    {
        foreach ($this->enabledBookingModes() as $mode) {
            if ($mode->isLodging()) {
                return true;
            }
        }

        return false;
    }

    public function hasHourlyGridModes(): bool
    {
        foreach ($this->enabledBookingModes() as $mode) {
            if ($mode->usesHourlyGrid()) {
                return true;
            }
        }

        return false;
    }

    public function normalizedCheckInTime(): string
    {
        $raw = trim((string) ($this->check_in_time ?? ''));

        return $raw !== '' ? BookingSlot::normalizeTime($raw) : '14:00:00';
    }

    public function normalizedCheckOutTime(): string
    {
        $raw = trim((string) ($this->check_out_time ?? ''));

        return $raw !== '' ? BookingSlot::normalizeTime($raw) : '12:00:00';
    }

    public function formattedCheckInTime(): string
    {
        return CarbonImmutable::parse($this->normalizedCheckInTime())->format('h:i A');
    }

    public function formattedCheckOutTime(): string
    {
        return CarbonImmutable::parse($this->normalizedCheckOutTime())->format('h:i A');
    }

    public function effectiveAdvanceBookingDays(): int
    {
        $configured = (int) ($this->max_advance_booking_days ?? 0);
        if ($configured >= 1) {
            return min(365, $configured);
        }

        $maxDefault = 14;
        foreach ($this->enabledBookingModes() as $mode) {
            $maxDefault = max($maxDefault, $mode->defaultAdvanceBookingDays());
        }

        return $maxDefault;
    }

    public function defaultPricingModel(): PricingModel
    {
        return $this->enabledBookingModes()[0] ?? PricingModel::PerHour;
    }

    /**
     * Ordered unique RoomType cases across this business's active units (reuses eager-loaded relation when available).
     *
     * @return array<int, RoomType>
     */
    public function distinctRoomTypes(): array
    {
        $units = $this->relationLoaded('activeUnits')
            ? $this->activeUnits
            : $this->activeUnits()->get();

        $present = [];
        foreach ($units as $unit) {
            if ($unit->room_type instanceof RoomType) {
                $present[$unit->room_type->value] = true;
            }
        }

        if ($present === []) {
            return [];
        }

        $ordered = [];
        foreach (RoomType::cases() as $case) {
            if (isset($present[$case->value])) {
                $ordered[] = $case;
            }
        }

        return $ordered;
    }

    public function subscriptionBadgeText(): string
    {
        if ($this->is_manually_suspended || $this->subscription_status === SubscriptionStatus::Suspended) {
            return 'Suspended';
        }

        if ($this->isInGracePeriod()) {
            $graceLeft = $this->graceDaysRemaining() ?? 1;

            return "Past Due · {$graceLeft}d grace left";
        }

        if ($this->subscription_status === SubscriptionStatus::Trial && $this->trial_ends_at !== null) {
            if ($this->trial_ends_at->isPast()) {
                return 'Trial Expired';
            }

            $days = max(1, (int) now()->diffInDays($this->trial_ends_at, false));

            return "Trial · {$days}d left";
        }

        if ($this->subscription_status === SubscriptionStatus::Active && $this->subscription_ends_at !== null) {
            if ($this->subscription_ends_at->isPast()) {
                return 'Subscription Expired';
            }

            return 'Active · Until '.$this->subscription_ends_at->timezone('Asia/Manila')->format('M j, Y');
        }

        return $this->subscription_status->label();
    }
}
