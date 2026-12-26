<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EnquiryAssignment extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_current' => 'boolean', 'assigned_at' => 'datetime', 'released_at' => 'datetime'];
    }

    public function enquiry(): BelongsTo { return $this->belongsTo(Enquiry::class); }
    public function employee(): BelongsTo { return $this->belongsTo(User::class, 'employee_id'); }
    public function assigner(): BelongsTo { return $this->belongsTo(User::class, 'assigned_by'); }
}
