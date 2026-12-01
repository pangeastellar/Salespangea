<?php

namespace App\Models;

use App\Scopes\CrmVisibilityScope;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['business_unit_id', 'account_id', 'first_name', 'last_name', 'email', 'mobile', 'is_primary'])]
class Contact extends Model
{
    protected static function booted(): void
    {
        static::addGlobalScope(new CrmVisibilityScope);
    }

    protected function casts(): array
    {
        return ['is_primary' => 'boolean'];
    }

    public function getFullNameAttribute(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function businessUnit(): BelongsTo
    {
        return $this->belongsTo(BusinessUnit::class);
    }
}
