<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PropertyImage extends Model
{
    protected $guarded = ['id'];

    /** Photo sections shown on the add-property form and the public listing page. */
    public const SECTIONS = [
        'EXTERIOR' => 'Exterior / front view',
        'LIVING' => 'Living room / hall',
        'BEDROOM' => 'Bedroom',
        'KITCHEN' => 'Kitchen',
        'BATHROOM' => 'Bathroom',
        'BALCONY' => 'Balcony / terrace',
        'PLOT' => 'Land / plot / site',
        'FLOOR_PLAN' => 'Floor plan',
        'OTHER' => 'Other photos',
    ];

    public function property(): BelongsTo { return $this->belongsTo(Property::class); }

    public function url(): string { return asset('storage/'.$this->path); }

    public function sectionLabel(): string
    {
        if ($this->kind === 'MAIN') {
            return 'Cover';
        }

        return self::SECTIONS[$this->section] ?? 'Other photos';
    }
}
