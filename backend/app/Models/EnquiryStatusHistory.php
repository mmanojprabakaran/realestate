<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EnquiryStatusHistory extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'enquiry_status_history';
    protected $guarded = ['id'];

    protected function casts(): array { return ['created_at' => 'datetime']; }

    public function enquiry(): BelongsTo { return $this->belongsTo(Enquiry::class); }
    public function changer(): BelongsTo { return $this->belongsTo(User::class, 'changed_by'); }
}
