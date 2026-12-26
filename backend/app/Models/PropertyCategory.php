<?php

namespace App\Models;

use App\Models\Concerns\IsMaster;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PropertyCategory extends Model
{
    use IsMaster;

    protected $guarded = ['id'];

    public function types(): HasMany
    {
        return $this->hasMany(PropertyType::class, 'category_id');
    }

    public function properties(): HasMany
    {
        return $this->hasMany(Property::class, 'category_id');
    }
}
