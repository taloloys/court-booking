<?php

namespace App\Models;

use App\Enums\PartnerApplicationStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'reference_code',
    'business_name',
    'business_category_id',
    'unit_label',
    'units_count',
    'starting_rate',
    'address',
    'contact_name',
    'contact_phone',
    'contact_email',
    'notes',
    'status',
    'approved_business_id',
    'reviewed_by_user_id',
    'reviewed_at',
    'review_notes',
])]
class PartnerApplication extends Model
{
    protected function casts(): array
    {
        return [
            'business_category_id' => 'integer',
            'units_count' => 'integer',
            'starting_rate' => 'float',
            'status' => PartnerApplicationStatus::class,
            'reviewed_at' => 'datetime',
        ];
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
}
