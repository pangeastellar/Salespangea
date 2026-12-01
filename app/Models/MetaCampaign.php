<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'meta_connection_id', 'business_unit_id', 'external_id', 'name',
    'effective_status', 'name_flag', 'last_synced_at',
])]
class MetaCampaign extends Model
{
    public const FETCHABLE = ['ACTIVE', 'PAUSED', 'CAMPAIGN_PAUSED'];

    protected function casts(): array
    {
        return [
            'last_synced_at' => 'datetime',
        ];
    }

    public function connection(): BelongsTo
    {
        return $this->belongsTo(MetaConnection::class, 'meta_connection_id');
    }

    public function businessUnit(): BelongsTo
    {
        return $this->belongsTo(BusinessUnit::class);
    }

    public function isFetchable(): bool
    {
        return in_array($this->effective_status, self::FETCHABLE, true);
    }
}
