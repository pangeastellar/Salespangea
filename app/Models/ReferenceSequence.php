<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReferenceSequence extends Model
{
    public $timestamps = false;

    protected $fillable = ['business_unit_id', 'type', 'year', 'last_number'];
}
