<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'slug', 'group', 'sort_order', 'is_active'])]
class ActivityType extends Model
{
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
