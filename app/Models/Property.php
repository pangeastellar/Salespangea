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
    'reference', 'business_unit_id', 'owner_id', 'agent_id', 'name', 'location', 'description',
    'type', 'landlord_name', 'floor', 'area_sqft', 'area_unit', 'rent_asking', 'security_deposit',
    'fitment_period', 'negotiable', 'fire_exit', 'ownership_clear', 'status', 'available_from',
    'parking_spaces', 'washrooms', 'ceiling_height', 'liquor_license', 'google_map_location',
    'property_age', 'capex', 'capex_details', 'property_stage', 'property_front', 'created_by',
])]
class Property extends Model
{
    use InteractsWithCrm;

    public const TYPES = [
        'flat_apartment' => 'Flat / Apartment',
        'builder_floor' => 'Builder Floor',
        'independent_house' => 'Independent House / Villa',
        'plot_land' => 'Plot / Land',
        'farmhouse' => 'Farmhouse',
        'agricultural_land' => 'Agricultural Land',
        'office_space' => 'Office Space',
        'shop_showroom' => 'Shop / Showroom',
        'commercial_building' => 'Commercial Building',
        'industrial_property' => 'Industrial Property',
        'warehouse' => 'Warehouse',
        'other' => 'Other',
    ];

    public const LEGACY_TYPES = [
        'commercial' => 'Commercial',
        'mall' => 'Mall',
    ];

    public const STATUSES = [
        'available' => 'Available',
        'lease' => 'Lease',
        'on_hold' => 'On hold',
        'rented' => 'Rented',
    ];

    public const YES_NO = [
        'yes' => 'Yes',
        'no' => 'No',
    ];

    public const AREA_UNITS = [
        'sq_ft' => 'Sq FT',
        'sq_yd' => 'Sq. yd/gaj',
        'acres' => 'Acres',
        'hectare' => 'Hectare',
        'bigha' => 'Bigha',
    ];

    public const STAGES = [
        'bare_shell' => 'Bare Shell',
        'furnished' => 'Furnished',
        'semi_furnished' => 'Semi Furnished',
    ];

    public const AGES = [
        'new' => 'New',
        'under_construction' => 'Under Construction',
    ];

    public const AGE_RANGES = [
        '1_3' => '1-3 years',
        '3_5' => '3-5 years',
        '5_7' => '5-7 years',
        '7_9' => '7-9 years',
        '9_11' => '9-11 years',
        '11_13' => '11-13 years',
        '13_15' => '13-15 years',
        '15_20' => '15-20 years',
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

    /**
     * @return array<string, string>
     */
    public static function months(): array
    {
        $months = [];

        foreach (range(1, 12) as $month) {
            $months[(string) $month] = $month === 1 ? '1 Month' : $month.' Months';
        }

        return $months;
    }

    /**
     * @return array<string, string>
     */
    public static function ages(): array
    {
        return self::AGES + self::AGE_RANGES;
    }

    /**
     * @param  array<string, string>  $choices
     */
    public static function choice(?string $value, array $choices): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        return $choices[$value] ?? $value;
    }

    public static function typeLabel(?string $type): string
    {
        return self::choice($type, self::TYPES + self::LEGACY_TYPES);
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
