<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'slug', 'sort_order', 'is_active', 'is_closed', 'is_won', 'is_lost', 'is_finance_visible', 'is_system'])]
class OpportunityStage extends Model
{
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_closed' => 'boolean',
            'is_won' => 'boolean',
            'is_lost' => 'boolean',
            'is_finance_visible' => 'boolean',
            'is_system' => 'boolean',
        ];
    }
}
