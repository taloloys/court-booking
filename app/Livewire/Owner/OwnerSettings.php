<?php

namespace App\Livewire\Owner;

use App\Enums\PaymentMethod;
use App\Enums\PricingModel;
use App\Enums\RoomType;
use App\Enums\SportType;
use App\Enums\ThemePreset;
use App\Exceptions\InvalidImageUploadException;
use App\Http\Middleware\EnsureOwnerHasBusinessAccess;
use App\Models\BookableUnit;
use App\Models\Business;
use App\Models\BusinessPromo;
use App\Models\UnitRatePackage;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\ImageUploadService;
use App\Services\ShowroomMediaService;
use App\Services\StayBookingService;
use App\Support\PhoneNormalizer;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.staff')]
class OwnerSettings extends Component
{
    use WithFileUploads;

    #[Locked]
    public Business $business;

    public bool $isOpen24Hours = false;

    public string $operatingOpenTime = '06:00';

    public string $operatingCloseTime = '22:00';

    public string $checkInTime = '14:00';

    public string $checkOutTime = '12:00';

    public int|string $maxDailyHoursPerCustomer = 2;

    public int|string $maxAdvanceBookingDays = 14;

    public string $unitLabel = 'Unit';

    public string $sessionLabel = 'Group Session';

    public bool $groupSessionsEnabled = false;

    /** @var array<int, string> */
    public array $enabledBookingModes = ['per_hour'];

    /** @var array<int, string> */
    public array $sportTypes = [];

    public string $rules = '';

    public string $themePreset = 'plum';

    // Direct-to-Owner Payment & Anti-Ghosting Controls
    public bool $autoConfirmBookings = true;

    public int $paymentHoldMinutes = 15;

    public string $gcashAccountName = '';

    public string $gcashAccountNumber = '';

    public bool $useSeparatePaymentAccounts = false;

    /** @var array<string, array{bank_name: string, account_name: string, account_number: string}> */
    public array $paymentAccounts = [];

    /** @var array<string, mixed> */
    public array $paymentQrUploads = [];

    /** @var array<int, string> */
    public array $acceptedPaymentMethods = ['gcash'];

    /** @var array<int, array{id: int, name: string, description: string, room_type: string, rate: float, pricing_model: string, enabled_booking_modes: array<int, string>, allow_half_hour: bool, half_hour_rate: ?float, daily_rate: ?float, monthly_rate: ?float, capacity: int, is_active: bool}> */
    public array $unitsState = [];

    // Short-Time Rate Packages Form (per-unit keyed + legacy scalar fallback)
    public ?int $packageUnitId = null;

    /** @var array<int, array{label: string, duration_hours: int|string, duration_minutes: int|string, price: float|string}> */
    public array $newPackages = [];

    public string $newPackageLabel = '';

    public int|string $newPackageDurationMinutes = 180;

    public float|string $newPackagePrice = 450;

    public ?string $packageError = null;

    // Self-Service Add New Unit Form
    public string $newUnitName = '';

    public string $newUnitDescription = '';

    public string $newUnitRoomType = '';

    public string $newUnitPricingModel = 'per_hour';

    public float|string $newUnitRate = 300;

    public int $newUnitCapacity = 4;

    // Business Promos Form
    public string $promoTitle = '';

    public string $promoBadge = '';

    public string $promoDescription = '';

    public string $promoStartsOn = '';

    public string $promoEndsOn = '';

    public ?string $saveMessage = null;

    public ?string $unitError = null;

    public ?int $confirmingDeleteUnitId = null;

    public string $confirmingDeleteUnitName = '';

    // Facility Showroom Media Manager
    public mixed $showroomPhotoUpload = null;

    public string $showroomCaption = '';

    public string $showroomCategory = 'Main Lounge';

    public ?int $showroomUnitId = null;

    public bool $showroomVisible = true;

    public ?string $editingShowroomPhotoId = null;

    public string $editShowroomCaption = '';

    public string $editShowroomCategory = 'Main Lounge';

    public ?int $editShowroomUnitId = null;

    public ?string $showroomError = null;

    public function mount(): void
    {
        $this->business = $this->resolveBusiness();
        $this->authorizeOwnerAction();
        $this->loadFromBusiness();
    }

    public function saveSettings(
        AuditLogger $auditLogger,
        ImageUploadService $imageUploadService,
    ): void {
        $actor = $this->authorizeOwnerAction();
        $this->unitError = null;

        $requireSportSelection = $this->business->isSportsCategory()
            && $this->business->sportTypeValues() !== [];

        $this->validate([
            'isOpen24Hours' => ['boolean'],
            'operatingOpenTime' => $this->isOpen24Hours ? ['nullable', 'date_format:H:i'] : ['required', 'date_format:H:i'],
            'operatingCloseTime' => $this->isOpen24Hours ? ['nullable', 'date_format:H:i'] : ['required', 'date_format:H:i', 'after:operatingOpenTime'],
            'checkInTime' => ['required', 'date_format:H:i'],
            'checkOutTime' => ['required', 'date_format:H:i'],
            'maxDailyHoursPerCustomer' => ['required', 'integer', 'min:1', 'max:24'],
            'maxAdvanceBookingDays' => ['required', 'integer', 'min:1', 'max:365'],
            'enabledBookingModes' => ['required', 'array', 'min:1'],
            'enabledBookingModes.*' => ['string', Rule::in(PricingModel::values())],
            'sportTypes' => $requireSportSelection ? ['required', 'array', 'min:1'] : ['nullable', 'array'],
            'sportTypes.*' => ['string', Rule::in(SportType::values())],
            'unitLabel' => ['required', 'string', 'min:2', 'max:40'],
            'sessionLabel' => ['required', 'string', 'min:2', 'max:60'],
            'themePreset' => ['required', 'string', Rule::in(ThemePreset::values())],
            'paymentHoldMinutes' => ['required', 'integer', 'min:5', 'max:120'],
            'gcashAccountName' => ['nullable', 'string', 'min:2', 'max:100'],
            'gcashAccountNumber' => [
                'nullable',
                'string',
                'max:11',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $trimmed = trim((string) $value);
                    if ($trimmed !== '' && ! PhoneNormalizer::isValid($trimmed)) {
                        $fail('Enter a valid 11-digit Philippine mobile number starting with 09 (e.g. 09178001122).');
                    }
                },
            ],
            'acceptedPaymentMethods' => ['required', 'array', 'min:1'],
            'paymentQrUploads.*' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'paymentAccounts.*.bank_name' => [
                'nullable',
                'string',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $methodKey = explode('.', $attribute)[1] ?? '';
                    if (! in_array($methodKey, $this->acceptedPaymentMethods, true)) {
                        return;
                    }
                    $trimmed = trim((string) $value);
                    if ($trimmed !== '' && (mb_strlen($trimmed) < 2 || mb_strlen($trimmed) > 60)) {
                        $fail('Bank name must be between 2 and 60 characters.');
                    }
                },
            ],
            'paymentAccounts.*.account_name' => [
                'nullable',
                'string',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $methodKey = explode('.', $attribute)[1] ?? '';
                    if (! in_array($methodKey, $this->acceptedPaymentMethods, true)) {
                        return;
                    }
                    $trimmed = trim((string) $value);
                    if ($trimmed !== '' && (mb_strlen($trimmed) < 2 || mb_strlen($trimmed) > 100)) {
                        $fail('Registered account name must be between 2 and 100 characters.');
                    }
                },
            ],
            'paymentAccounts.*.account_number' => [
                'nullable',
                'string',
                'max:32',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $parts = explode('.', $attribute);
                    $methodKey = $parts[1] ?? '';

                    if (! in_array($methodKey, $this->acceptedPaymentMethods, true)) {
                        return;
                    }

                    $trimmed = trim((string) $value);
                    if ($trimmed === '') {
                        return;
                    }

                    $methodEnum = PaymentMethod::tryFrom($methodKey);

                    if ($methodEnum !== null && $methodEnum->usesBankAccountNumber()) {
                        if (preg_match('/^\d{8,20}$/', $trimmed) !== 1) {
                            $fail("{$methodEnum->shortLabel()} account/mobile number must contain 8 to 20 digits only.");
                        }

                        return;
                    }

                    if (! PhoneNormalizer::isValid($trimmed)) {
                        $label = $methodEnum?->shortLabel() ?? 'E-wallet';
                        $fail("{$label} mobile number must be a valid 11-digit Philippine mobile number starting with 09 (e.g. 09178001122).");
                    }
                },
            ],
            'unitsState.*.name' => ['required', 'string', 'min:2', 'max:80'],
            'unitsState.*.description' => ['nullable', 'string', 'max:160'],
            'unitsState.*.room_type' => ['nullable', 'string', Rule::in(array_merge([''], RoomType::values()))],
            'unitsState.*.rate' => ['required', 'numeric', 'min:0', 'max:100000'],
            'unitsState.*.pricing_model' => ['required', 'string', Rule::in(PricingModel::values())],
            'unitsState.*.enabled_booking_modes' => ['nullable', 'array'],
            'unitsState.*.enabled_booking_modes.*' => ['string', Rule::in(PricingModel::values())],
            'unitsState.*.allow_half_hour' => ['boolean'],
            'unitsState.*.half_hour_rate' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'unitsState.*.daily_rate' => ['nullable', 'numeric', 'min:0', 'max:500000'],
            'unitsState.*.monthly_rate' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'unitsState.*.capacity' => ['required', 'integer', 'min:1', 'max:500'],
        ], [
            'sportTypes.required' => 'Please select at least one sport offered by your venue.',
            'sportTypes.min' => 'Please select at least one sport offered by your venue.',
        ]);

        $validMethods = array_values(array_intersect(
            $this->acceptedPaymentMethods,
            array_map(static fn (PaymentMethod $m) => $m->value, PaymentMethod::publicOnlineCases()),
        ));

        if ($validMethods === []) {
            $validMethods = [PaymentMethod::GCash->value];
        }

        $this->acceptedPaymentMethods = $validMethods;

        $oldValues = [
            'operating_open_time' => $this->business->operating_open_time,
            'operating_close_time' => $this->business->operating_close_time,
            'max_daily_hours_per_customer' => $this->business->max_daily_hours_per_customer,
            'sport_types' => $this->business->sportTypeValues(),
            'accepted_payment_methods' => array_map(static fn (PaymentMethod $m): string => $m->value, $this->business->publicPaymentMethods()),
            'theme_preset' => $this->business->resolvedThemePreset(),
            'auto_confirm_bookings' => $this->business->auto_confirm_bookings,
            'payment_hold_minutes' => $this->business->payment_hold_minutes,
        ];

        $cleanGcashNumber = preg_replace('/\D+/', '', trim($this->gcashAccountNumber)) ?? '';
        $this->gcashAccountNumber = $cleanGcashNumber;
        $maxDailySlots = (int) $this->maxDailyHoursPerCustomer;
        $this->maxDailyHoursPerCustomer = $maxDailySlots;

        $existingAccounts = is_array($this->business->payment_accounts) ? $this->business->payment_accounts : [];
        $gcashQrPath = $this->business->gcash_qr_path;
        $mayaQrPath = $this->business->maya_qr_path;

        $cleanPaymentAccounts = [];
        $newlyStoredQrPaths = [];
        $replacedQrPaths = [];
        $hasNonBankOverride = false;

        foreach (PaymentMethod::publicOnlineCases() as $methodCase) {
            if (! in_array($methodCase->value, $validMethods, true)) {
                continue;
            }

            $existingQr = trim((string) ($existingAccounts[$methodCase->value]['qr_path'] ?? ''));
            $uploadedFile = $this->paymentQrUploads[$methodCase->value] ?? null;
            $storedQrPath = $existingQr !== '' ? $existingQr : null;

            if ($uploadedFile !== null) {
                try {
                    $newPath = $imageUploadService->store(
                        file: $uploadedFile,
                        directory: 'payment-qrs',
                        preset: ImageUploadService::PRESET_QR,
                    );
                } catch (InvalidImageUploadException $e) {
                    foreach ($newlyStoredQrPaths as $orphanPath) {
                        Storage::disk()->delete($orphanPath);
                    }
                    $this->addError("paymentQrUploads.{$methodCase->value}", $e->getMessage());

                    return;
                }

                $newlyStoredQrPaths[] = $newPath;

                if ($storedQrPath !== null && $storedQrPath !== $newPath) {
                    $replacedQrPaths[] = $storedQrPath;
                }
                $storedQrPath = $newPath;

                if ($methodCase === PaymentMethod::GCash) {
                    if ($gcashQrPath !== null && $gcashQrPath !== $newPath) {
                        $replacedQrPaths[] = $gcashQrPath;
                    }
                    $gcashQrPath = $newPath;
                } elseif ($methodCase === PaymentMethod::Maya) {
                    if ($mayaQrPath !== null && $mayaQrPath !== $newPath) {
                        $replacedQrPaths[] = $mayaQrPath;
                    }
                    $mayaQrPath = $newPath;
                }
            }

            $rawEntry = $this->paymentAccounts[$methodCase->value] ?? [];
            $entryBankName = $methodCase === PaymentMethod::BankTransfer
                ? trim((string) ($rawEntry['bank_name'] ?? ''))
                : '';
            $entryAccountName = trim((string) ($rawEntry['account_name'] ?? ''));
            $entryAccountNumber = preg_replace('/\D+/', '', trim((string) ($rawEntry['account_number'] ?? ''))) ?? '';

            $this->paymentAccounts[$methodCase->value] = [
                'bank_name' => $entryBankName,
                'account_name' => $entryAccountName,
                'account_number' => $entryAccountNumber,
            ];

            if ($methodCase !== PaymentMethod::BankTransfer && ($entryAccountName !== '' || $entryAccountNumber !== '')) {
                $hasNonBankOverride = true;
            }

            $entryData = array_filter([
                'bank_name' => $entryBankName !== '' ? $entryBankName : null,
                'account_name' => $entryAccountName !== '' ? $entryAccountName : null,
                'account_number' => $entryAccountNumber !== '' ? $entryAccountNumber : null,
                'qr_path' => $storedQrPath,
            ], static fn ($v): bool => $v !== null);

            if ($entryData !== []) {
                $cleanPaymentAccounts[$methodCase->value] = $entryData;
            }
        }

        $this->useSeparatePaymentAccounts = $hasNonBankOverride;
        $this->paymentQrUploads = [];

        $sanitizedSports = $this->business->isSportsCategory()
            ? SportType::sanitizeValues($this->sportTypes)
            : [];

        try {
            $this->business->update([
                'is_open_24_hours' => $this->isOpen24Hours,
                'operating_open_time' => $this->isOpen24Hours ? '00:00:00' : $this->operatingOpenTime.':00',
                'operating_close_time' => $this->isOpen24Hours ? '23:59:59' : $this->operatingCloseTime.':00',
                'check_in_time' => $this->checkInTime.':00',
                'check_out_time' => $this->checkOutTime.':00',
                'max_daily_hours_per_customer' => $maxDailySlots,
                'max_advance_booking_days' => max(1, min(365, (int) $this->maxAdvanceBookingDays)),
                'unit_label' => trim($this->unitLabel),
                'session_label' => $this->business->supportsOpenPlay() ? trim($this->sessionLabel) : $this->business->session_label,
                'group_sessions_enabled' => $this->business->supportsOpenPlay() ? $this->groupSessionsEnabled : false,
                'sport_types' => $this->business->isSportsCategory()
                    ? ($sanitizedSports !== [] ? $sanitizedSports : null)
                    : null,
                'enabled_booking_modes' => PricingModel::sanitizeValues($this->enabledBookingModes) ?: [PricingModel::PerHour->value],
                'rules' => trim($this->rules),
                'theme_preset' => $this->themePreset,
                'auto_confirm_bookings' => $this->autoConfirmBookings,
                'payment_hold_minutes' => $this->paymentHoldMinutes,
                'gcash_account_name' => trim($this->gcashAccountName) ?: null,
                'gcash_account_number' => $cleanGcashNumber !== '' ? $cleanGcashNumber : null,
                'gcash_qr_path' => $gcashQrPath,
                'maya_qr_path' => $mayaQrPath,
                'payment_accounts' => $cleanPaymentAccounts !== [] ? $cleanPaymentAccounts : null,
                'accepted_payment_methods' => $validMethods,
            ]);
        } catch (\Throwable $e) {
            foreach ($newlyStoredQrPaths as $orphanPath) {
                Storage::disk()->delete($orphanPath);
            }
            throw $e;
        }

        foreach (array_unique($replacedQrPaths) as $oldQrPath) {
            Storage::disk()->delete($oldQrPath);
        }

        if ($actor->isBusinessOwner() && $actor->business_id === $this->business->id) {
            $actor->forceFill(['theme_preset' => $this->themePreset])->save();
        }

        foreach ($this->unitsState as $row) {
            $pricingModel = PricingModel::tryFrom((string) ($row['pricing_model'] ?? 'per_hour')) ?? PricingModel::PerHour;
            $roomType = RoomType::tryFrom(trim((string) ($row['room_type'] ?? '')))?->value;
            $allowHalfHour = $pricingModel === PricingModel::PerHour ? (bool) ($row['allow_half_hour'] ?? false) : false;
            $unitModes = isset($row['enabled_booking_modes']) && is_array($row['enabled_booking_modes'])
                ? PricingModel::sanitizeValues($row['enabled_booking_modes'])
                : [];
            if ($unitModes === []) {
                $unitModes = [$pricingModel->value];
            }

            BookableUnit::query()
                ->where('business_id', $this->business->id)
                ->whereKey($row['id'])
                ->update([
                    'name' => trim((string) $row['name']),
                    'description' => trim((string) ($row['description'] ?? '')) ?: null,
                    'room_type' => $roomType,
                    'rate' => (float) $row['rate'],
                    'pricing_model' => $pricingModel->value,
                    'enabled_booking_modes' => $unitModes,
                    'allow_half_hour' => $allowHalfHour,
                    'half_hour_rate' => $allowHalfHour && isset($row['half_hour_rate']) && $row['half_hour_rate'] !== '' && $row['half_hour_rate'] !== null
                        ? (float) $row['half_hour_rate']
                        : null,
                    'daily_rate' => isset($row['daily_rate']) && $row['daily_rate'] !== '' && $row['daily_rate'] !== null
                        ? (float) $row['daily_rate']
                        : null,
                    'monthly_rate' => isset($row['monthly_rate']) && $row['monthly_rate'] !== '' && $row['monthly_rate'] !== null
                        ? (float) $row['monthly_rate']
                        : null,
                    'capacity' => (int) $row['capacity'],
                    'is_active' => (bool) $row['is_active'],
                ]);
        }

        $auditLogger->log(
            user: $actor,
            business: $this->business,
            action: 'business.settings_updated',
            subject: $this->business->name,
            oldValues: $oldValues,
            newValues: [
                'operating_open_time' => $this->business->operating_open_time,
                'operating_close_time' => $this->business->operating_close_time,
                'max_daily_hours_per_customer' => $this->business->max_daily_hours_per_customer,
                'sport_types' => $this->business->sportTypeValues(),
                'accepted_payment_methods' => $validMethods,
                'theme_preset' => $this->business->resolvedThemePreset(),
                'auto_confirm_bookings' => $this->business->auto_confirm_bookings,
                'payment_hold_minutes' => $this->business->payment_hold_minutes,
            ],
        );

        $this->loadUnitsState();
        $this->saveMessage = 'Business settings & payment rules saved.';
        $this->dispatch('myres-toast', message: 'Business settings saved.');
    }

    public function addUnit(AuditLogger $auditLogger): void
    {
        $actor = $this->authorizeOwnerAction();
        $this->unitError = null;

        $this->validate([
            'newUnitName' => ['required', 'string', 'min:2', 'max:80'],
            'newUnitDescription' => ['nullable', 'string', 'max:160'],
            'newUnitRoomType' => ['nullable', 'string', Rule::in(array_merge([''], RoomType::values()))],
            'newUnitPricingModel' => ['required', 'string', Rule::in(PricingModel::values())],
            'newUnitRate' => ['required', 'numeric', 'min:0', 'max:100000'],
            'newUnitCapacity' => ['required', 'integer', 'min:1', 'max:500'],
        ], [
            'newUnitName.required' => 'Enter a name for the new '.$this->business->unit_label.' (e.g. Court 3, Table 1, Room 101).',
        ]);

        $pricingModel = PricingModel::tryFrom($this->newUnitPricingModel) ?? PricingModel::PerHour;
        $roomType = RoomType::tryFrom(trim($this->newUnitRoomType))?->value;

        $unit = $this->business->bookableUnits()->create([
            'name' => trim($this->newUnitName),
            'description' => trim($this->newUnitDescription) ?: null,
            'room_type' => $roomType,
            'rate' => (float) $this->newUnitRate,
            'pricing_model' => $pricingModel,
            'slot_duration_minutes' => 60,
            'capacity' => $this->newUnitCapacity,
            'is_active' => true,
        ]);

        $auditLogger->log(
            user: $actor,
            business: $this->business,
            action: 'unit.created',
            subject: "{$this->business->name} · {$unit->name}",
            newValues: [
                'unit_id' => $unit->id,
                'name' => $unit->name,
                'room_type' => $unit->room_type?->value,
                'rate' => $unit->rate,
                'pricing_model' => $pricingModel->value,
            ],
        );

        $this->newUnitName = '';
        $this->newUnitDescription = '';
        $this->newUnitRoomType = '';
        $this->unitsState[] = [
            'id' => $unit->id,
            'name' => $unit->name,
            'description' => (string) ($unit->description ?? ''),
            'room_type' => $unit->room_type?->value ?? '',
            'rate' => (float) $unit->rate,
            'pricing_model' => ($unit->pricing_model ?? PricingModel::PerHour)->value,
            'enabled_booking_modes' => $unit->enabledBookingModes(),
            'allow_half_hour' => (bool) $unit->allow_half_hour,
            'half_hour_rate' => $unit->half_hour_rate !== null ? (float) $unit->half_hour_rate : null,
            'daily_rate' => $unit->daily_rate !== null ? (float) $unit->daily_rate : null,
            'monthly_rate' => $unit->monthly_rate !== null ? (float) $unit->monthly_rate : null,
            'capacity' => (int) $unit->capacity,
            'is_active' => (bool) $unit->is_active,
        ];
        $this->newPackages[$unit->id] = [
            'label' => '',
            'duration_hours' => 3,
            'duration_minutes' => 180,
            'price' => 450,
        ];
        $this->dispatch('myres-toast', message: "Added {$unit->name}.");
    }

    public function addRatePackage(int $unitId, StayBookingService $stayService): void
    {
        $actor = $this->authorizeOwnerAction();
        $this->packageError = null;

        $perUnit = $this->newPackages[$unitId] ?? null;
        if (is_array($perUnit)) {
            $label = (string) ($perUnit['label'] ?? '');
            $durationMinutes = isset($perUnit['duration_hours']) && $perUnit['duration_hours'] !== ''
                ? (int) round(((float) $perUnit['duration_hours']) * 60)
                : (int) ($perUnit['duration_minutes'] ?? 0);
            $price = $perUnit['price'] ?? '';
        } else {
            $label = $this->newPackageLabel;
            $durationMinutes = (int) $this->newPackageDurationMinutes;
            $price = $this->newPackagePrice;
        }

        $validator = validator([
            'label' => $label,
            'duration_minutes' => $durationMinutes,
            'price' => $price,
        ], [
            'label' => ['required', 'string', 'min:2', 'max:80'],
            'duration_minutes' => ['required', 'integer', 'min:60', 'max:1440'],
            'price' => ['required', 'numeric', 'min:0', 'max:500000'],
        ]);

        if ($validator->fails()) {
            $this->packageError = $validator->errors()->first();

            return;
        }

        $unit = BookableUnit::query()
            ->where('business_id', $this->business->id)
            ->findOrFail($unitId);

        try {
            $pkg = $stayService->saveRatePackage($actor, $unit, [
                'label' => $label,
                'duration_minutes' => $durationMinutes,
                'price' => (float) $price,
                'is_active' => true,
            ]);
            $this->newPackageLabel = '';
            $this->newPackageDurationMinutes = 180;
            $this->newPackagePrice = 450;
            $this->newPackages[$unitId] = [
                'label' => '',
                'duration_hours' => 3,
                'duration_minutes' => 180,
                'price' => 450,
            ];
            $this->dispatch('myres-toast', message: "Added package \"{$pkg->label}\" to {$unit->name}.");
        } catch (\Throwable $e) {
            $this->packageError = $e->getMessage();
        }
    }

    public function seedDefaultPackages(int $unitId, StayBookingService $stayService): void
    {
        $actor = $this->authorizeOwnerAction();
        $this->packageError = null;

        $unit = BookableUnit::query()
            ->where('business_id', $this->business->id)
            ->findOrFail($unitId);

        $created = $stayService->seedDefaultShortTimePackages($actor, $unit);
        $count = $created->count();
        $this->dispatch('myres-toast', message: $count > 0
            ? "Added {$count} standard short-time packages (3h/6h/12h/24h) to {$unit->name}."
            : "{$unit->name} already has all standard duration packages.");
    }

    public function toggleRatePackage(int $packageId, StayBookingService $stayService): void
    {
        $actor = $this->authorizeOwnerAction();
        $package = UnitRatePackage::query()
            ->whereHas('bookableUnit', fn ($q) => $q->where('business_id', $this->business->id))
            ->findOrFail($packageId);

        $stayService->saveRatePackage($actor, $package->bookableUnit, [
            'label' => $package->label,
            'duration_minutes' => $package->duration_minutes,
            'price' => $package->price,
            'is_active' => ! $package->is_active,
        ], $package->id);
    }

    public function deleteRatePackage(int $packageId, StayBookingService $stayService): void
    {
        $actor = $this->authorizeOwnerAction();
        $package = UnitRatePackage::query()
            ->whereHas('bookableUnit', fn ($q) => $q->where('business_id', $this->business->id))
            ->findOrFail($packageId);

        $stayService->deleteRatePackage($actor, $package);
        $this->dispatch('myres-toast', message: 'Short-time rate package removed.');
    }

    public function removePaymentQr(string $methodValue, AuditLogger $auditLogger): void
    {
        $actor = $this->authorizeOwnerAction();
        $method = PaymentMethod::tryFrom($methodValue);
        if ($method === null || ! $method->requiresQrProof()) {
            return;
        }

        $accounts = is_array($this->business->payment_accounts) ? $this->business->payment_accounts : [];
        $oldPath = $this->business->paymentQrPathFor($method);

        if (isset($accounts[$method->value]['qr_path'])) {
            unset($accounts[$method->value]['qr_path']);
            if ($accounts[$method->value] === []) {
                unset($accounts[$method->value]);
            }
        }

        $update = ['payment_accounts' => $accounts !== [] ? $accounts : null];
        if ($method === PaymentMethod::GCash) {
            $update['gcash_qr_path'] = null;
        } elseif ($method === PaymentMethod::Maya) {
            $update['maya_qr_path'] = null;
        }

        $this->business->update($update);
        $this->business->refresh();

        if ($oldPath !== null) {
            Storage::disk()->delete($oldPath);
        }

        $auditLogger->log(
            user: $actor,
            business: $this->business,
            action: 'business.payment_qr_removed',
            subject: "{$this->business->name} ({$method->shortLabel()})",
        );

        $this->dispatch('myres-toast', message: "Removed {$method->shortLabel()} QR image.");
    }

    public function promptDeleteUnit(int $unitId): void
    {
        $this->authorizeOwnerAction();
        $this->unitError = null;

        $unit = BookableUnit::query()
            ->where('business_id', $this->business->id)
            ->findOrFail($unitId);

        $this->confirmingDeleteUnitId = $unit->id;
        $this->confirmingDeleteUnitName = $unit->name;
    }

    public function cancelDeleteUnit(): void
    {
        $this->confirmingDeleteUnitId = null;
        $this->confirmingDeleteUnitName = '';
    }

    public function confirmDeleteUnit(AuditLogger $auditLogger): void
    {
        $unitId = $this->confirmingDeleteUnitId;
        $this->cancelDeleteUnit();

        if ($unitId === null) {
            return;
        }

        $this->deleteUnit($unitId, $auditLogger);
    }

    public function deleteUnit(int $unitId, AuditLogger $auditLogger): void
    {
        $actor = $this->authorizeOwnerAction();
        $this->unitError = null;

        $unit = BookableUnit::query()
            ->where('business_id', $this->business->id)
            ->withCount(['bookingSlots', 'groupSessions'])
            ->findOrFail($unitId);

        if ($unit->booking_slots_count > 0 || $unit->group_sessions_count > 0) {
            $this->unitError = "{$unit->name} already has reservation history and cannot be deleted. Uncheck Active to pause it instead.";

            return;
        }

        $unitName = $unit->name;
        $unit->delete();

        $auditLogger->log(
            user: $actor,
            business: $this->business,
            action: 'unit.deleted',
            subject: "{$this->business->name} · {$unitName}",
            oldValues: ['unit_id' => $unitId, 'name' => $unitName],
        );

        $this->unitsState = array_values(array_filter(
            $this->unitsState,
            static fn (array $row): bool => (int) ($row['id'] ?? 0) !== $unitId,
        ));
        $this->dispatch('myres-toast', message: "Removed {$unitName}.");
    }

    public function applyPromoPreset(string $preset): void
    {
        if ($preset === '3plus1') {
            $this->promoTitle = '3+1 Hours Barkada Promo';
            $this->promoBadge = '3+1 HRS';
            $this->promoDescription = 'Reserve 3 hours and get 1 extra hour free on off-peak slots.';
        } elseif ($preset === 'water') {
            $this->promoTitle = 'Free Cold Water Per Booking';
            $this->promoBadge = 'FREE WATER';
            $this->promoDescription = 'Complimentary cold drinking water included with every confirmed slot.';
        } elseif ($preset === 'morning') {
            $this->promoTitle = 'Early Bird Morning Discount';
            $this->promoBadge = 'EARLY BIRD';
            $this->promoDescription = 'Special morning rate for 6:00 AM – 9:00 AM reservations.';
        }
    }

    public function addPromo(AuditLogger $auditLogger): void
    {
        $actor = $this->authorizeOwnerAction();

        $endsRules = ['nullable', 'date'];
        if (trim($this->promoStartsOn) !== '') {
            $endsRules[] = 'after_or_equal:promoStartsOn';
        }

        $this->validate([
            'promoTitle' => ['required', 'string', 'min:3', 'max:120'],
            'promoBadge' => ['nullable', 'string', 'max:40'],
            'promoDescription' => ['nullable', 'string', 'max:300'],
            'promoStartsOn' => ['nullable', 'date'],
            'promoEndsOn' => $endsRules,
        ], [
            'promoTitle.required' => 'Enter a promo headline (e.g. 3+1 Hours or Free Water).',
        ]);

        $promo = $this->business->promos()->create([
            'title' => trim($this->promoTitle),
            'badge_text' => trim($this->promoBadge) !== '' ? strtoupper(trim($this->promoBadge)) : null,
            'description' => trim($this->promoDescription) ?: null,
            'starts_on' => $this->promoStartsOn !== '' ? $this->promoStartsOn : null,
            'ends_on' => $this->promoEndsOn !== '' ? $this->promoEndsOn : null,
            'is_active' => true,
        ]);

        $auditLogger->log(
            user: $actor,
            business: $this->business,
            action: 'promo.created',
            subject: "{$this->business->name} · {$promo->title}",
            newValues: ['promo_id' => $promo->id, 'title' => $promo->title, 'badge_text' => $promo->badge_text],
        );

        $this->promoTitle = '';
        $this->promoBadge = '';
        $this->promoDescription = '';
        $this->promoStartsOn = '';
        $this->promoEndsOn = '';
        $this->dispatch('myres-toast', message: "Published promo: {$promo->title}.");
    }

    public function togglePromo(int $promoId, AuditLogger $auditLogger): void
    {
        $actor = $this->authorizeOwnerAction();

        $promo = BusinessPromo::query()
            ->where('business_id', $this->business->id)
            ->findOrFail($promoId);

        $promo->update(['is_active' => ! $promo->is_active]);

        $auditLogger->log(
            user: $actor,
            business: $this->business,
            action: 'promo.toggled',
            subject: "{$this->business->name} · {$promo->title}",
            newValues: ['is_active' => $promo->is_active],
        );

        $this->dispatch('myres-toast', message: $promo->is_active ? 'Promo activated.' : 'Promo paused.');
    }

    public function deletePromo(int $promoId, AuditLogger $auditLogger): void
    {
        $actor = $this->authorizeOwnerAction();

        $promo = BusinessPromo::query()
            ->where('business_id', $this->business->id)
            ->findOrFail($promoId);

        $title = $promo->title;
        $promo->delete();

        $auditLogger->log(
            user: $actor,
            business: $this->business,
            action: 'promo.deleted',
            subject: "{$this->business->name} · {$title}",
        );

        $this->dispatch('myres-toast', message: "Deleted promo: {$title}.");
    }

    public function addShowroomPhoto(ShowroomMediaService $showroomService): void
    {
        $actor = $this->authorizeOwnerAction();
        $this->showroomError = null;

        $this->validate([
            'showroomPhotoUpload' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'showroomCaption' => ['required', 'string', 'min:2', 'max:160'],
            'showroomCategory' => ['required', 'string', 'min:2', 'max:60'],
            'showroomUnitId' => ['nullable', 'integer'],
        ], [
            'showroomPhotoUpload.required' => 'Choose a facility photo to upload.',
            'showroomPhotoUpload.image' => 'Showroom file must be a valid image (JPG, PNG, or WebP).',
            'showroomPhotoUpload.mimes' => 'Showroom photo must be JPG, PNG, or WebP.',
            'showroomPhotoUpload.max' => 'Showroom photo must be 5MB or smaller.',
            'showroomCaption.required' => 'Enter a short caption describing this space.',
        ]);

        try {
            $showroomService->addPhoto(
                actor: $actor,
                business: $this->business,
                file: $this->showroomPhotoUpload,
                caption: $this->showroomCaption,
                category: $this->showroomCategory,
                bookableUnitId: $this->showroomUnitId ?: null,
                isVisible: $this->showroomVisible,
            );

            $this->business->refresh();
            $this->showroomPhotoUpload = null;
            $this->showroomCaption = '';
            $this->showroomUnitId = null;
            $this->showroomVisible = true;
            $this->dispatch('myres-toast', message: 'Showroom photo uploaded.');
        } catch (\Throwable $e) {
            $this->showroomError = $e->getMessage();
        }
    }

    public function startEditShowroomPhoto(string $photoId, ShowroomMediaService $showroomService): void
    {
        $this->authorizeOwnerAction();
        $this->showroomError = null;

        $photo = $showroomService->findPhoto($this->business->fresh(), $photoId);
        if ($photo === null) {
            return;
        }

        $this->editingShowroomPhotoId = $photo['id'];
        $this->editShowroomCaption = $photo['caption'];
        $this->editShowroomCategory = $photo['category'];
        $this->editShowroomUnitId = $photo['bookable_unit_id'];
    }

    public function cancelEditShowroomPhoto(): void
    {
        $this->editingShowroomPhotoId = null;
        $this->resetValidation(['editShowroomCaption', 'editShowroomCategory']);
    }

    public function saveShowroomPhoto(ShowroomMediaService $showroomService): void
    {
        $actor = $this->authorizeOwnerAction();
        if ($this->editingShowroomPhotoId === null) {
            return;
        }

        $this->validate([
            'editShowroomCaption' => ['required', 'string', 'min:2', 'max:160'],
            'editShowroomCategory' => ['required', 'string', 'min:2', 'max:60'],
            'editShowroomUnitId' => ['nullable', 'integer'],
        ]);

        try {
            $showroomService->updatePhoto(
                actor: $actor,
                business: $this->business,
                photoId: $this->editingShowroomPhotoId,
                caption: $this->editShowroomCaption,
                category: $this->editShowroomCategory,
                bookableUnitId: $this->editShowroomUnitId ?: null,
            );

            $this->business->refresh();
            $this->editingShowroomPhotoId = null;
            $this->dispatch('myres-toast', message: 'Showroom photo updated.');
        } catch (\Throwable $e) {
            $this->showroomError = $e->getMessage();
        }
    }

    public function toggleShowroomPhotoVisibility(string $photoId, ShowroomMediaService $showroomService): void
    {
        $actor = $this->authorizeOwnerAction();

        try {
            $visible = $showroomService->toggleVisibility($actor, $this->business, $photoId);
            $this->business->refresh();
            $this->dispatch('myres-toast', message: $visible ? 'Photo is now visible on your public page.' : 'Photo hidden from public showroom.');
        } catch (\Throwable $e) {
            $this->showroomError = $e->getMessage();
        }
    }

    public function reorderShowroomPhoto(string $photoId, string $direction, ShowroomMediaService $showroomService): void
    {
        $actor = $this->authorizeOwnerAction();
        $showroomService->reorderPhoto($actor, $this->business, $photoId, $direction);
        $this->business->refresh();
    }

    public function deleteShowroomPhoto(string $photoId, ShowroomMediaService $showroomService): void
    {
        $actor = $this->authorizeOwnerAction();
        $showroomService->deletePhoto($actor, $this->business, $photoId);
        $this->business->refresh();

        if ($this->editingShowroomPhotoId === $photoId) {
            $this->editingShowroomPhotoId = null;
        }

        $this->dispatch('myres-toast', message: 'Showroom photo deleted.');
    }

    public function render(ShowroomMediaService $showroomService): View
    {
        $this->authorizeOwnerAction();
        $this->business->refresh();
        $unitsById = $this->business->bookableUnits()->with('ratePackages')->orderBy('name')->get()->keyBy('id');

        $defaultName = trim($this->gcashAccountName);
        $defaultNumber = preg_replace('/\D+/', '', trim($this->gcashAccountNumber)) ?? '';
        $channelDiagnostics = [];

        foreach (PaymentMethod::publicOnlineCases() as $methodCase) {
            $entry = $this->paymentAccounts[$methodCase->value] ?? [];
            $bankName = $methodCase === PaymentMethod::BankTransfer
                ? trim((string) ($entry['bank_name'] ?? ''))
                : '';
            $typedName = trim((string) ($entry['account_name'] ?? ''));
            $typedNumber = preg_replace('/\D+/', '', trim((string) ($entry['account_number'] ?? ''))) ?? '';

            $resolvedName = $typedName !== '' ? $typedName : $defaultName;
            $resolvedNumber = $typedNumber !== ''
                ? $typedNumber
                : ($methodCase === PaymentMethod::BankTransfer ? '' : $defaultNumber);
            $qrUrl = $this->business->paymentQrUrlFor($methodCase);
            $hasQr = $qrUrl !== null;
            $isBank = $methodCase === PaymentMethod::BankTransfer;
            $isConfigured = $hasQr || ($isBank ? ($bankName !== '' && $resolvedNumber !== '') : $resolvedNumber !== '');

            $channelDiagnostics[$methodCase->value] = [
                'bank_name' => $bankName,
                'resolved_name' => $resolvedName,
                'resolved_number' => $resolvedNumber,
                'qr_url' => $qrUrl,
                'has_qr' => $hasQr,
                'is_configured' => $isConfigured,
                'missing_account_name' => $resolvedName === '',
                'is_incomplete_bank' => $isBank && ! $isConfigured,
            ];
        }

        return view('livewire.owner.owner-settings', [
            'paymentMethods' => PaymentMethod::publicOnlineCases(),
            'channelDiagnostics' => $channelDiagnostics,
            'pricingModels' => PricingModel::cases(),
            'themePresets' => ThemePreset::cases(),
            'sportTypeOptions' => SportType::cases(),
            'isSportsCategory' => $this->business->isSportsCategory(),
            'promos' => $this->business->promos()->get(),
            'showroomPhotos' => $showroomService->allPhotos($this->business),
            'showroomCategories' => ShowroomMediaService::DEFAULT_CATEGORIES,
            'unitsById' => $unitsById,
            'supportsOpenPlay' => $this->business->supportsOpenPlay(),
        ])->layoutData([
            'portal' => 'owner',
            'title' => "Settings & Payments — {$this->business->name} | myreservation.space",
            'businessName' => $this->business->name,
            'subscriptionBadge' => $this->business->subscriptionBadgeText(),
        ]);
    }

    private function loadFromBusiness(): void
    {
        $this->isOpen24Hours = $this->business->isOpen24Hours();
        $this->operatingOpenTime = substr((string) $this->business->operating_open_time, 0, 5);
        $this->operatingCloseTime = substr((string) $this->business->operating_close_time, 0, 5);
        $this->checkInTime = substr($this->business->normalizedCheckInTime(), 0, 5);
        $this->checkOutTime = substr($this->business->normalizedCheckOutTime(), 0, 5);
        $this->maxDailyHoursPerCustomer = $this->business->max_daily_hours_per_customer;
        $this->maxAdvanceBookingDays = $this->business->effectiveAdvanceBookingDays();
        $this->unitLabel = $this->business->unit_label;
        $this->sessionLabel = $this->business->session_label;
        $this->groupSessionsEnabled = (bool) $this->business->group_sessions_enabled;
        $this->enabledBookingModes = $this->business->enabledBookingModeValues();
        $this->sportTypes = $this->business->sportTypeValues();
        if ($this->business->isSportsCategory() && $this->sportTypes === []) {
            $inferred = SportType::inferFromText(implode(' ', array_filter([
                $this->business->name,
                $this->business->description,
            ])));
            if ($inferred !== []) {
                $this->sportTypes = $inferred;
            }
        }
        $this->rules = (string) ($this->business->rules ?? '');
        $this->themePreset = $this->business->resolvedThemePreset();
        $this->autoConfirmBookings = (bool) $this->business->auto_confirm_bookings;
        $this->paymentHoldMinutes = $this->business->payment_hold_minutes;
        $this->gcashAccountName = (string) ($this->business->gcash_account_name ?? '');
        $this->gcashAccountNumber = PhoneNormalizer::normalize((string) ($this->business->gcash_account_number ?? ''));
        $publicMethods = $this->business->publicPaymentMethods();
        $this->acceptedPaymentMethods = $publicMethods !== []
            ? array_map(static fn (PaymentMethod $m) => $m->value, $publicMethods)
            : [PaymentMethod::GCash->value];

        $savedAccounts = is_array($this->business->payment_accounts) ? $this->business->payment_accounts : [];
        $this->paymentAccounts = [];
        $hasNonBankOverride = false;
        foreach (PaymentMethod::publicOnlineCases() as $methodCase) {
            $entry = is_array($savedAccounts[$methodCase->value] ?? null) ? $savedAccounts[$methodCase->value] : [];
            $bankName = trim((string) ($entry['bank_name'] ?? ''));
            $acctName = trim((string) ($entry['account_name'] ?? ''));
            $rawAcctNumber = trim((string) ($entry['account_number'] ?? ''));
            $acctNumber = $methodCase->usesBankAccountNumber()
                ? (preg_replace('/\D+/', '', $rawAcctNumber) ?? '')
                : PhoneNormalizer::normalize($rawAcctNumber);

            $this->paymentAccounts[$methodCase->value] = [
                'bank_name' => $bankName,
                'account_name' => $acctName,
                'account_number' => $acctNumber,
            ];

            if ($methodCase !== PaymentMethod::BankTransfer && ($acctName !== '' || $acctNumber !== '')) {
                $hasNonBankOverride = true;
            }
        }
        $this->useSeparatePaymentAccounts = $hasNonBankOverride;

        $this->newUnitPricingModel = $this->business->defaultPricingModel()->value;
        $this->loadUnitsState();
    }

    private function loadUnitsState(): void
    {
        $units = $this->business->bookableUnits()
            ->with('activeRatePackages')
            ->orderBy('name')
            ->get();

        $this->unitsState = $units
            ->map(fn (BookableUnit $unit) => [
                'id' => $unit->id,
                'name' => $unit->name,
                'description' => (string) ($unit->description ?? ''),
                'room_type' => $unit->room_type?->value ?? '',
                'rate' => (float) $unit->rate,
                'pricing_model' => ($unit->pricing_model ?? PricingModel::PerHour)->value,
                'enabled_booking_modes' => $unit->enabledBookingModes(),
                'allow_half_hour' => (bool) $unit->allow_half_hour,
                'half_hour_rate' => $unit->half_hour_rate !== null ? (float) $unit->half_hour_rate : null,
                'daily_rate' => $unit->daily_rate !== null ? (float) $unit->daily_rate : null,
                'monthly_rate' => $unit->monthly_rate !== null ? (float) $unit->monthly_rate : null,
                'capacity' => (int) $unit->capacity,
                'is_active' => (bool) $unit->is_active,
            ])
            ->all();

        foreach ($units as $unit) {
            if (! isset($this->newPackages[$unit->id])) {
                $this->newPackages[$unit->id] = [
                    'label' => '',
                    'duration_hours' => 3,
                    'duration_minutes' => 180,
                    'price' => 450,
                ];
            }
        }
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
