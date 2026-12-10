<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'slug',
    'summary',
    'default_unit_label',
    'default_session_label',
    'default_group_sessions_enabled',
    'search_keywords',
    'sort_order',
    'is_active',
    'show_in_showcase',
])]
class BusinessCategory extends Model
{
    protected function casts(): array
    {
        return [
            'default_group_sessions_enabled' => 'boolean',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
            'show_in_showcase' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    public function scopeShowcase(Builder $query): Builder
    {
        return $query->active()->where('show_in_showcase', true)->ordered();
    }

    public function businesses(): HasMany
    {
        return $this->hasMany(Business::class, 'business_category_id');
    }

    public function partnerApplications(): HasMany
    {
        return $this->hasMany(PartnerApplication::class, 'business_category_id');
    }

    public function label(): string
    {
        return $this->name;
    }

    public function defaultUnitLabel(): string
    {
        return $this->default_unit_label ?: 'Unit';
    }

    public function defaultSessionLabel(): string
    {
        return $this->default_session_label ?: 'Group Session';
    }
}
