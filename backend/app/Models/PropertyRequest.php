<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PropertyRequest extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array { return ['handled_at' => 'datetime']; }

    public function property(): BelongsTo { return $this->belongsTo(Property::class); }
    public function requester(): BelongsTo { return $this->belongsTo(User::class, 'requested_by'); }
    public function handler(): BelongsTo { return $this->belongsTo(User::class, 'handled_by'); }
}
