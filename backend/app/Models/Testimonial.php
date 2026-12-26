<?php

namespace App\Models;

use App\Models\Concerns\IsMaster;
use Illuminate\Database\Eloquent\Model;

class Testimonial extends Model
{
    use IsMaster;

    protected $guarded = ['id'];
}
