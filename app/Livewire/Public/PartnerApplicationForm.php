<?php

namespace App\Livewire\Public;

use App\Enums\PricingModel;
use App\Enums\SportType;
use App\Models\PartnerApplication;
use App\Models\User;
use App\Rules\PhilippineMobileNumber;
use App\Services\BusinessAdminService;
use App\Services\BusinessCategoryService;
use App\Services\PartnerApplicationService;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Livewire\Component;

class PartnerApplicationForm extends Component
{
    public string $businessName = '';

    public string $category = 'sports_court';

    /** @var array<int, string> */
    public array $sportTypes = [];

    public string $unitLabel = 'Court';

    /** @var array<int, string> */
    public array $preferredBookingModes = ['per_hour'];

    public bool $isOpen24Hours = false;

    public string $operatingOpenTime = '06:00';

    public string $operatingCloseTime = '22:00';

    public string $unitsCount = '2';

    public string $startingRate = '350';

    public string $address = '';

    public string $contactName = '';

    public string $contactPhone = '';

    public string $contactEmail = '';

    public string $ownerPassword = '';

    public string $ownerPasswordConfirmation = '';

    public string $notes = '';

    // Anti-bot honeypot field
    public string $websiteHp = '';

    public ?string $submittedReferenceCode = null;

    public ?string $submittedBusinessName = null;

    public ?string $rateLimitError = null;

    public function mount(BusinessCategoryService $categoryService): void
    {
        $defaultCategory = $categoryService->findActiveBySlug($this->category)
            ?? $categoryService->active()->first();

        if ($defaultCategory !== null) {
            $this->category = $defaultCategory->slug;
            $this->unitLabel = $defaultCategory->defaultUnitLabel();
            $this->preferredBookingModes = $defaultCategory->defaultBookingModes();
            $this->isOpen24Hours = $defaultCategory->hasLodgingDefaultModes();
        }
    }

    public function updatedCategory(string $value, BusinessCategoryService $categoryService): void
    {
        if ($value !== 'sports_court') {
            $this->sportTypes = [];
        }

        $parsed = $categoryService->findActiveBySlug($value);
        if ($parsed !== null) {
            $this->unitLabel = $parsed->defaultUnitLabel();
            $this->preferredBookingModes = $parsed->defaultBookingModes();
            $this->isOpen24Hours = $parsed->hasLodgingDefaultModes();
        }
    }

    public function submit(
        PartnerApplicationService $applicationService,
        #[\SensitiveParameter] ?string $submittedPassword = null,
        #[\SensitiveParameter] ?string $submittedPasswordConfirmation = null,
    ): void {
        $this->rateLimitError = null;

        if ($submittedPassword !== null) {
            $this->ownerPassword = $submittedPassword;
        }
        if ($submittedPasswordConfirmation !== null) {
            $this->ownerPasswordConfirmation = $submittedPasswordConfirmation;
        }

        try {
            // Silently discard automated honeypot submissions
            if (trim($this->websiteHp) !== '') {
                $this->submittedReferenceCode = 'PA-RECEIVED';
                $this->submittedBusinessName = trim($this->businessName) ?: 'Your Business';

                return;
            }

            $rateKey = 'partner-application:'.(request()->ip() ?? 'unknown');
            if (RateLimiter::tooManyAttempts($rateKey, 5)) {
                $seconds = RateLimiter::availableIn($rateKey);
                $billingPhone = (string) config('billing.account_number', '09224689057');
                $this->rateLimitError = "Too many applications submitted recently. Please try again in {$seconds} seconds or text {$billingPhone}.";

                return;
            }

            // Increment before validation so failed email/name probes are rate-limited
            RateLimiter::hit($rateKey, 600);

            $this->validate(
                [
                    'businessName' => [
                        'required',
                        'string',
                        'min:2',
                        'max:120',
                        function (string $attribute, mixed $value, \Closure $fail): void {
                            $clean = BusinessAdminService::cleanBusinessName((string) $value);
                            if (BusinessAdminService::businessNameExists($clean)) {
                                $fail("A business named \"{$clean}\" is already listed. Please use a distinct business or branch name.");
                            } elseif (PartnerApplicationService::pendingApplicationNameExists($clean)) {
                                $fail("An application for \"{$clean}\" is already pending review.");
                            }
                        },
                    ],
                    'category' => ['required', 'string', Rule::exists('business_categories', 'slug')->where('is_active', true)],
                    'sportTypes' => $this->category === 'sports_court' ? ['required', 'array', 'min:1'] : ['nullable', 'array'],
                    'sportTypes.*' => ['string', Rule::in(SportType::values())],
                    'unitLabel' => ['required', 'string', 'min:2', 'max:40'],
                    'preferredBookingModes' => ['required', 'array', 'min:1'],
                    'preferredBookingModes.*' => ['string', Rule::in(PricingModel::values())],
                    'isOpen24Hours' => ['boolean'],
                    'operatingOpenTime' => $this->isOpen24Hours ? ['nullable', 'date_format:H:i'] : ['required', 'date_format:H:i'],
                    'operatingCloseTime' => $this->isOpen24Hours ? ['nullable', 'date_format:H:i'] : ['required', 'date_format:H:i', 'after:operatingOpenTime'],
                    'unitsCount' => ['required', 'regex:/^\d+$/', 'integer', 'min:1', 'max:50'],
                    'startingRate' => ['required', 'regex:/^\d+$/', 'integer', 'min:0', 'max:100000'],
                    'address' => ['required', 'string', 'min:4', 'max:255'],
                    'contactName' => ['required', 'string', 'min:2', 'max:100'],
                    'contactPhone' => ['required', 'string', 'size:11', new PhilippineMobileNumber],
                    'contactEmail' => [
                        'required',
                        'email',
                        'max:120',
                        function (string $attribute, mixed $value, \Closure $fail): void {
                            $normalized = mb_strtolower(trim((string) $value));
                            if ($normalized === '') {
                                return;
                            }

                            $existsInUsers = User::query()->whereRaw('LOWER(email) = ?', [$normalized])->exists();
                            $existsInPending = PartnerApplication::query()->pending()->whereRaw('LOWER(contact_email) = ?', [$normalized])->exists();

                            if ($existsInUsers || $existsInPending) {
                                $fail('This work email cannot be used for a new application right now. Please use another email or contact support.');
                            }
                        },
                    ],
                    'ownerPassword' => [
                        'required',
                        'string',
                        'min:8',
                        'max:128',
                        'same:ownerPasswordConfirmation',
                        function (string $attribute, mixed $value, \Closure $fail): void {
                            if (trim((string) $value) === '') {
                                $fail('Password cannot be blank or spaces only.');
                            }
                        },
                    ],
                    'ownerPasswordConfirmation' => ['required', 'string', 'min:8', 'max:128'],
                    'notes' => ['nullable', 'string', 'max:500'],
                ],
                [
                    'sportTypes.required' => 'Please select at least one sport for Sports & Courts.',
                    'sportTypes.min' => 'Please select at least one sport for Sports & Courts.',
                    'unitsCount.regex' => 'Units must be a whole number only.',
                    'startingRate.regex' => 'Rate must be a whole number only.',
                    'contactPhone.size' => 'Enter a valid 11-digit Philippine mobile number starting with 09 (e.g. 09170000000).',
                    'ownerPassword.same' => 'Password and confirmation password must match.',
                    'ownerPassword.min' => 'Password must be at least 8 characters.',
                ],
                [
                    'businessName' => 'business name',
                    'sportTypes' => 'sport(s) offered',
                    'unitLabel' => 'unit type',
                    'unitsCount' => 'units',
                    'startingRate' => 'rate',
                    'address' => 'location',
                    'contactName' => 'contact person',
                    'contactPhone' => 'mobile number',
                    'contactEmail' => 'work email',
                    'ownerPassword' => 'account password',
                    'ownerPasswordConfirmation' => 'confirm password',
                ],
            );

            try {
                $application = $applicationService->submitApplication([
                    'business_name' => $this->businessName,
                    'category' => $this->category,
                    'sport_types' => $this->category === 'sports_court' ? SportType::sanitizeValues($this->sportTypes) : [],
                    'unit_label' => $this->unitLabel,
                    'preferred_booking_modes' => PricingModel::sanitizeValues($this->preferredBookingModes),
                    'is_open_24_hours' => $this->isOpen24Hours,
                    'operating_open_time' => $this->isOpen24Hours ? '00:00:00' : $this->operatingOpenTime.':00',
                    'operating_close_time' => $this->isOpen24Hours ? '23:59:59' : $this->operatingCloseTime.':00',
                    'units_count' => (int) $this->unitsCount,
                    'starting_rate' => (float) $this->startingRate,
                    'address' => $this->address,
                    'contact_name' => $this->contactName,
                    'contact_phone' => $this->contactPhone,
                    'contact_email' => $this->contactEmail,
                    'owner_password' => $this->ownerPassword,
                    'notes' => $this->notes,
                ]);
            } catch (DomainException $e) {
                if (str_contains(mb_strtolower($e->getMessage()), 'work email')) {
                    $this->addError('contactEmail', $e->getMessage());
                } else {
                    $this->addError('businessName', $e->getMessage());
                }

                return;
            }

            $this->submittedReferenceCode = $application->reference_code;
            $this->submittedBusinessName = $application->business_name;

            $this->reset([
                'businessName',
                'sportTypes',
                'address',
                'contactName',
                'contactPhone',
                'contactEmail',
                'ownerPassword',
                'ownerPasswordConfirmation',
                'notes',
            ]);
            $this->isOpen24Hours = false;
            $this->operatingOpenTime = '06:00';
            $this->operatingCloseTime = '22:00';
            $this->unitsCount = '2';
            $this->startingRate = '350';

            $this->dispatch('partner-app-submitted');
            $this->dispatch('myres-toast', message: "Application {$application->reference_code} received for review.");
        } finally {
            // Never dehydrate plaintext passwords back into Livewire snapshots or DOM
            $this->ownerPassword = '';
            $this->ownerPasswordConfirmation = '';
        }
    }

    public function startAnother(): void
    {
        $this->submittedReferenceCode = null;
        $this->submittedBusinessName = null;
        $this->rateLimitError = null;
        $this->resetValidation();
    }

    public function render(BusinessCategoryService $categoryService): View
    {
        return view('livewire.public.partner-application-form', [
            'categories' => $categoryService->active(),
            'bookingModes' => PricingModel::cases(),
            'sportTypeOptions' => SportType::cases(),
        ]);
    }
}
