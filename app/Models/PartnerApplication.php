<?php

namespace App\Models;

use App\Enums\PartnerApplicationStatus;
use App\Enums\PricingModel;
use App\Enums\SportType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'reference_code',
    'business_name',
    'business_category_id',
    'sport_types',
    'unit_label',
    'preferred_booking_modes',
    'is_open_24_hours',
    'operating_open_time',
    'operating_close_time',
    'units_count',
    'starting_rate',
    'address',
    'contact_name',
    'contact_phone',
    'contact_email',
    'owner_password',
    'notes',
    'status',
    'approved_business_id',
    'reviewed_by_user_id',
    'reviewed_at',
    'review_notes',
])]
#[Hidden(['owner_password'])]
class PartnerApplication extends Model
{
    protected function casts(): array
    {
        return [
            'business_category_id' => 'integer',
            'sport_types' => 'array',
            'preferred_booking_modes' => 'array',
            'is_open_24_hours' => 'boolean',
            'units_count' => 'integer',
            'starting_rate' => 'float',
            'status' => PartnerApplicationStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * @return array<int, string>
     */
    public function sportTypeValues(): array
    {
        return is_array($this->sport_types) ? SportType::sanitizeValues($this->sport_types) : [];
    }

    public function sportTypesLabel(): ?string
    {
        $labels = array_values(array_filter(array_map(
            static fn (string $val): ?string => SportType::tryFrom($val)?->shortLabel(),
            $this->sportTypeValues(),
        )));

        return $labels !== [] ? implode(' · ', $labels) : null;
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

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', PartnerApplicationStatus::Pending->value);
    }

    public function approvedBusiness(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'approved_business_id');
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by_user_id');
    }

    public function isPending(): bool
    {
        return $this->status === PartnerApplicationStatus::Pending;
    }

    public function hasPresetOwnerPassword(): bool
    {
        return is_string($this->owner_password) && trim($this->owner_password) !== '';
    }

    /**
     * @return array<int, string>
     */
    public function preferredBookingModes(): array
    {
        $raw = $this->preferred_booking_modes;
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
}
