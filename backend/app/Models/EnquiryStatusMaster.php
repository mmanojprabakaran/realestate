<?php

namespace App\Models;

use App\Models\Concerns\IsMaster;
use Illuminate\Database\Eloquent\Model;

/** Configurable labels/colours/order for the fixed enquiry workflow codes in App\Enums\EnquiryStatus. */
class EnquiryStatusMaster extends Model
{
    use IsMaster;

    protected $table = 'enquiry_statuses';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_terminal' => 'boolean',
            'is_system' => 'boolean',
        ];
    }
}
