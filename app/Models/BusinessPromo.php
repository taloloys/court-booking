<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'business_id',
    'title',
    'badge_text',
    'description',
    'starts_on',
    'ends_on',
    'is_active',
])]
class BusinessPromo extends Model
{
    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function scopeActiveCurrently(Builder $query): Builder
    {
        $today = CarbonImmutable::now('Asia/Manila')->toDateString();

        return $query->where('is_active', true)
            ->where(fn (Builder $q) => $q->whereNull('starts_on')->orWhereDate('starts_on', '<=', $today))
            ->where(fn (Builder $q) => $q->whereNull('ends_on')->orWhereDate('ends_on', '>=', $today));
    }

    public function formattedDateRange(): ?string
    {
        if ($this->starts_on === null && $this->ends_on === null) {
            return null;
        }

        if ($this->starts_on !== null && $this->ends_on !== null) {
            return $this->starts_on->format('M j').' – '.$this->ends_on->format('M j, Y');
        }

        if ($this->ends_on !== null) {
            return 'Until '.$this->ends_on->format('M j, Y');
        }

        return 'From '.$this->starts_on->format('M j, Y');
    }
}
