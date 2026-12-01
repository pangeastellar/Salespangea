<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'business_unit_id', 'app_id', 'graph_version', 'page_id', 'ad_account_id',
    'app_secret', 'access_token', 'webhook_verify_token', 'default_owner_id',
    'is_enabled', 'last_synced_at', 'last_error',
])]
#[Hidden(['app_secret', 'access_token'])]
class MetaConnection extends Model
{
    protected function casts(): array
    {
        return [
            'app_secret' => 'encrypted',
            'access_token' => 'encrypted',
            'is_enabled' => 'boolean',
            'last_synced_at' => 'datetime',
        ];
    }

    public function businessUnit(): BelongsTo
    {
        return $this->belongsTo(BusinessUnit::class);
    }

    public function defaultOwner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'default_owner_id');
    }

    public function campaigns(): HasMany
    {
        return $this->hasMany(MetaCampaign::class);
    }

    public function adAccountPath(): string
    {
        $id = trim($this->ad_account_id);

        return str_starts_with($id, 'act_') ? $id : 'act_'.$id;
    }
}
