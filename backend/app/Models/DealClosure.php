<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DealClosure extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'final_price' => 'float',
            'booking_amount' => 'float',
            'commission_amount' => 'float',
            'booking_date' => 'date',
            'closure_date' => 'date',
            'is_active' => 'boolean',
            'reopened_at' => 'datetime',
        ];
    }

    public function enquiry(): BelongsTo { return $this->belongsTo(Enquiry::class); }
    public function property(): BelongsTo { return $this->belongsTo(Property::class); }
    public function buyer(): BelongsTo { return $this->belongsTo(User::class, 'buyer_id'); }
    public function lostReason(): BelongsTo { return $this->belongsTo(LostReason::class); }
    public function closer(): BelongsTo { return $this->belongsTo(User::class, 'closed_by'); }
    public function reopener(): BelongsTo { return $this->belongsTo(User::class, 'reopened_by'); }
    public function payments(): HasMany { return $this->hasMany(DealPayment::class)->latest('payment_date'); }
}
