<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PropertyVideo extends Model
{
    protected $guarded = ['id'];

    public function property(): BelongsTo { return $this->belongsTo(Property::class); }

    public function playbackUrl(): ?string
    {
        return $this->source === 'UPLOAD' && $this->path ? asset('storage/'.$this->path) : $this->url;
    }
}
