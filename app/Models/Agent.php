<?php

namespace App\Models;

use App\Models\Concerns\InteractsWithCrm;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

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

    protected function catalogLabel(): Attribute
    {
        return Attribute::get(function (): string {
            return collect([$this->full_name, $this->type_label, $this->phone])
                ->filter(fn (?string $part): bool => filled($part))
                ->implode(' : ');
        });
    }

    /**
     * @param  Collection<int, self>  $agents
     * @return list<array{id: int, label: string}>
     */
    public static function selectOptions(Collection $agents): array
    {
        return $agents->map(fn (self $agent): array => [
            'id' => $agent->id,
            'label' => $agent->catalog_label,
        ])->values()->all();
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
