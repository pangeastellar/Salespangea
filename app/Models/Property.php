<?php

namespace App\Models;

use App\Models\Concerns\InteractsWithCrm;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'reference', 'business_unit_id', 'owner_id', 'agent_id', 'name', 'location', 'nearby_places',
    'type', 'landlord_name', 'floor', 'area_sqft', 'rent_asking', 'security_deposit', 'negotiable',
    'fire_exit', 'ownership_clear', 'status', 'available_from', 'parking_spaces', 'washrooms', 'created_by',
])]
class Property extends Model
{
    use InteractsWithCrm;

    public const TYPES = [
        'commercial' => 'Commercial',
        'mall' => 'Mall',
        'other' => 'Other',
    ];

    public const STATUSES = [
        'available' => 'Available',
        'on_hold' => 'On hold',
        'rented' => 'Rented',
    ];

    public function referenceType(): string
    {
        return 'property';
    }

    protected function casts(): array
    {
        return [
            'area_sqft' => 'decimal:2',
            'rent_asking' => 'decimal:2',
            'security_deposit' => 'decimal:2',
            'negotiable' => 'boolean',
            'fire_exit' => 'boolean',
            'ownership_clear' => 'boolean',
            'available_from' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(function (Property $property): void {
            $property->documents()->withoutGlobalScopes()->get()->each(function (Document $document): void {
                Storage::disk($document->disk)->delete($document->path);
                $document->delete();
            });
        });
    }

    /**
     * @return list<string>
     */
    public static function floors(): array
    {
        $floors = ['Basement', 'Ground'];

        foreach (range(1, 30) as $number) {
            $suffix = match (true) {
                in_array($number % 100, [11, 12, 13], true) => 'th',
                $number % 10 === 1 => 'st',
                $number % 10 === 2 => 'nd',
                $number % 10 === 3 => 'rd',
                default => 'th',
            };
            $floors[] = $number.$suffix;
        }

        return $floors;
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class);
    }

    public function businessUnit(): BelongsTo
    {
        return $this->belongsTo(BusinessUnit::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    public function discussions(): HasMany
    {
        return $this->hasMany(PropertyDiscussion::class)->latest();
    }

    public function latestDiscussion(): HasOne
    {
        return $this->hasOne(PropertyDiscussion::class)->latestOfMany();
    }
}
