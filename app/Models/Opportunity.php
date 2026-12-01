<?php

namespace App\Models;

use App\Models\Concerns\InteractsWithCrm;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Fillable([
    'reference', 'name', 'business_unit_id', 'account_id', 'contact_id', 'lead_id', 'owner_id',
    'sales_manager_id', 'type', 'product', 'deal_value', 'expected_investment', 'probability',
    'expected_close_date', 'opportunity_stage_id', 'source', 'description', 'lost_reason',
    'created_by', 'updated_by',
])]
class Opportunity extends Model
{
    use InteractsWithCrm;

    public function referenceType(): string
    {
        return 'opportunity';
    }

    protected function casts(): array
    {
        return [
            'deal_value' => 'decimal:2',
            'expected_investment' => 'decimal:2',
            'expected_close_date' => 'date',
        ];
    }

    public function weightedValue(): float
    {
        return round((float) $this->deal_value * ($this->probability / 100), 2);
    }

    public function businessUnit(): BelongsTo
    {
        return $this->belongsTo(BusinessUnit::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function salesManager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sales_manager_id');
    }

    public function stage(): BelongsTo
    {
        return $this->belongsTo(OpportunityStage::class, 'opportunity_stage_id');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class)->latest('activity_date')->latest('id');
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable')->latest();
    }

    public function customFieldValues(): MorphMany
    {
        return $this->morphMany(CustomFieldValue::class, 'fieldable');
    }

    public function statusHistories(): MorphMany
    {
        return $this->morphMany(StatusHistory::class, 'subject')->latest();
    }

    public function ownershipHistories(): MorphMany
    {
        return $this->morphMany(OwnershipHistory::class, 'subject')->latest();
    }
}
