<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Location extends Model
{
    public const COUNTRY = 'COUNTRY';
    public const STATE = 'STATE';
    public const DISTRICT = 'DISTRICT';
    public const CITY = 'CITY';
    public const LOCALITY = 'LOCALITY';

    /** Child type allowed under each parent type. */
    public const HIERARCHY = [
        self::COUNTRY => self::STATE,
        self::STATE => self::DISTRICT,
        self::DISTRICT => self::CITY,
        self::CITY => self::LOCALITY,
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_popular' => 'boolean',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }
}
