<?php

namespace App\Models;

use App\Models\Concerns\InteractsWithCrm;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'reference', 'business_unit_id', 'owner_id', 'type', 'first_name', 'last_name', 'email', 'phone',
    'office_address', 'state', 'city', 'city_is_other', 'country', 'description', 'work_location',
    'linkedin_url', 'instagram_url', 'facebook_url', 'twitter_url', 'created_by',
])]
class Agent extends Model
{
    use InteractsWithCrm;

    public const TYPES = [
        'owner' => 'Owner',
        'agent' => 'Agent',
    ];

    public function referenceType(): string
    {
        return 'agent';
    }

    protected function casts(): array
    {
        return [
            'city_is_other' => 'boolean',
        ];
    }

    protected function fullName(): Attribute
    {
        return Attribute::get(fn (): string => trim($this->first_name.' '.$this->last_name));
    }

    protected function typeLabel(): Attribute
    {
        return Attribute::get(fn (): string => self::TYPES[$this->type] ?? '');
    }

    public function businessUnit(): BelongsTo
    {
        return $this->belongsTo(BusinessUnit::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function properties(): HasMany
    {
        return $this->hasMany(Property::class);
    }
}
