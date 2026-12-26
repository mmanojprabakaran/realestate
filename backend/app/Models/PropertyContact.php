<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Private seller contact information — never exposed on public endpoints or views. */
class PropertyContact extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['authorization_confirmed_at' => 'datetime'];
    }

    public function property(): BelongsTo { return $this->belongsTo(Property::class); }
}
