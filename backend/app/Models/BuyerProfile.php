<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BuyerProfile extends Model
{
    protected $fillable = ['user_id', 'address', 'city', 'state_id', 'pincode', 'preferences', 'terms_accepted_at'];

    protected function casts(): array
    {
        return [
            'preferences' => 'array',
            'terms_accepted_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function state(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'state_id');
    }
}
