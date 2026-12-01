<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'slug', 'sort_order', 'is_active', 'is_converted', 'is_system'])]
class LeadStage extends Model
{
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_converted' => 'boolean',
            'is_system' => 'boolean',
        ];
    }
}
