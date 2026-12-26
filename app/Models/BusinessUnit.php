<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'code', 'is_active', 'lead_round_robin_user_id', 'lead_round_robin_enabled'])]
class BusinessUnit extends Model
{
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'lead_round_robin_enabled' => 'boolean',
        ];
    }

    public function assignsLeadsRoundRobin(): bool
    {
        return (bool) $this->lead_round_robin_enabled;
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function leadRoundRobinUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'lead_round_robin_user_id');
    }
}
