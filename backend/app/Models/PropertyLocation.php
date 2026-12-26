<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PropertyLocation extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['latitude' => 'float', 'longitude' => 'float'];
    }

    public function property(): BelongsTo { return $this->belongsTo(Property::class); }
    public function country(): BelongsTo { return $this->belongsTo(Location::class, 'country_id'); }
    public function state(): BelongsTo { return $this->belongsTo(Location::class, 'state_id'); }
    public function district(): BelongsTo { return $this->belongsTo(Location::class, 'district_id'); }
    public function city(): BelongsTo { return $this->belongsTo(Location::class, 'city_id'); }
    public function locality(): BelongsTo { return $this->belongsTo(Location::class, 'locality_id'); }
}
