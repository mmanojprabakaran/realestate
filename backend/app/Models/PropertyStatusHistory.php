<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PropertyStatusHistory extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'property_status_history';
    protected $guarded = ['id'];

    protected function casts(): array { return ['created_at' => 'datetime']; }

    public function property(): BelongsTo { return $this->belongsTo(Property::class); }
    public function changer(): BelongsTo { return $this->belongsTo(User::class, 'changed_by'); }
}
