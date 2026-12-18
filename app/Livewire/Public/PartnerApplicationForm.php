<?php

namespace App\Livewire\Public;

use App\Enums\PricingModel;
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

    public string $unitLabel = 'Court';

    /** @var array<int, string> */
    public array $preferredBookingModes = ['per_hour'];

    public string $unitsCount = '2';

    public string $startingRate = '350';

    public string $address = '';

    public string $contactName = '';

    public string $contactPhone = '';

    public string $contactEmail = '';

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
        }
    }

    public function updatedCategory(string $value, BusinessCategoryService $categoryService): void
    {
        $parsed = $categoryService->findActiveBySlug($value);
        if ($parsed !== null) {
            $this->unitLabel = $parsed->defaultUnitLabel();
            $this->preferredBookingModes = $parsed->defaultBookingModes();
        }
    }

    public function submit(PartnerApplicationService $applicationService): void
    {
        $this->rateLimitError = null;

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
                'unitLabel' => ['required', 'string', 'min:2', 'max:40'],
                'preferredBookingModes' => ['required', 'array', 'min:1'],
                'preferredBookingModes.*' => ['string', Rule::in(PricingModel::values())],
                'unitsCount' => ['required', 'regex:/^\d+$/', 'integer', 'min:1', 'max:50'],
                'startingRate' => ['required', 'regex:/^\d+$/', 'integer', 'min:0', 'max:100000'],
                'address' => ['required', 'string', 'min:4', 'max:255'],
                'contactName' => ['required', 'string', 'min:2', 'max:120'],
                'contactPhone' => ['required', 'regex:/^[0-9]{10,13}$/'],
                'contactEmail' => ['required', 'email', 'max:120'],
                'notes' => ['nullable', 'string', 'max:500'],
            ],
            [
                'unitsCount.regex' => 'Units must be a whole number only.',
                'startingRate.regex' => 'Rate must be a whole number only.',
                'contactPhone.regex' => 'Mobile number must contain digits only (10–13 digits, e.g. 09170000000).',
            ],
            [
                'businessName' => 'business name',
                'unitLabel' => 'unit type',
                'unitsCount' => 'units',
                'startingRate' => 'rate',
                'address' => 'location',
                'contactName' => 'contact person',
                'contactPhone' => 'mobile number',
                'contactEmail' => 'work email',
            ],
        );

        RateLimiter::hit($rateKey, 600);

        try {
            $application = $applicationService->submitApplication([
                'business_name' => $this->businessName,
                'category' => $this->category,
                'unit_label' => $this->unitLabel,
                'preferred_booking_modes' => PricingModel::sanitizeValues($this->preferredBookingModes),
                'units_count' => (int) $this->unitsCount,
                'starting_rate' => (float) $this->startingRate,
                'address' => $this->address,
                'contact_name' => $this->contactName,
                'contact_phone' => $this->contactPhone,
                'contact_email' => $this->contactEmail,
                'notes' => $this->notes,
            ]);
        } catch (DomainException $e) {
            $this->addError('businessName', $e->getMessage());

            return;
        }

        $this->submittedReferenceCode = $application->reference_code;
        $this->submittedBusinessName = $application->business_name;

        $this->reset([
            'businessName',
            'address',
            'contactName',
            'contactPhone',
            'contactEmail',
            'notes',
        ]);
        $this->unitsCount = '2';
        $this->startingRate = '350';

        $this->dispatch('rally-toast', message: "Application {$application->reference_code} received for review.");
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
        ]);
    }
}
