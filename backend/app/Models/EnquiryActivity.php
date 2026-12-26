<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Append-only CRM timeline entry. Never updated or deleted by application code. */
class EnquiryActivity extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'activity_at' => 'datetime',
            'next_followup_at' => 'datetime',
            'discussed_budget' => 'float',
            'is_system' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    public function enquiry(): BelongsTo { return $this->belongsTo(Enquiry::class); }
    public function discussedProperty(): BelongsTo { return $this->belongsTo(Property::class, 'discussed_property_id'); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
}
