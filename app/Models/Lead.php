<?php

namespace App\Models;

use App\Models\Concerns\InteractsWithCrm;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Fillable([
    'reference', 'business_unit_id', 'owner_id', 'first_name', 'last_name', 'company_name',
    'email', 'mobile', 'alternate_mobile', 'country', 'state', 'city', 'job_title', 'address',
    'lead_source_id', 'lead_campaign', 'lead_stage_id', 'priority', 'industry_id',
    'interested_brand', 'expected_investment', 'description', 'duplicate_of_id', 'first_venture', 'last_activity_at',
    'next_follow_up_date', 'created_by', 'updated_by', 'archived_at', 'converted_at',
    'converted_by', 'account_id', 'contact_id', 'opportunity_id', 'external_platform',
    'external_id', 'campaign_name', 'campaign_external_id', 'ad_set_name', 'ad_set_external_id',
    'ad_name', 'ad_external_id', 'meta_name_flag',
])]
class Lead extends Model
{
    use InteractsWithCrm;

    public function referenceType(): string
    {
        return 'lead';
    }

    protected function casts(): array
    {
        return [
            'expected_investment' => 'decimal:2',
            'last_activity_at' => 'datetime',
            'next_follow_up_date' => 'date',
            'archived_at' => 'datetime',
            'converted_at' => 'datetime',
        ];
    }

    public function getFullNameAttribute(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }

    public function businessUnit(): BelongsTo
    {
        return $this->belongsTo(BusinessUnit::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function duplicateOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'duplicate_of_id')->withoutGlobalScopes();
    }

    public function stage(): BelongsTo
    {
        return $this->belongsTo(LeadStage::class, 'lead_stage_id');
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(LeadSource::class, 'lead_source_id');
    }

    public function industry(): BelongsTo
    {
        return $this->belongsTo(Industry::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function opportunity(): BelongsTo
    {
        return $this->belongsTo(Opportunity::class);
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

    public function audits(): MorphMany
    {
        return $this->morphMany(Audit::class, 'auditable')->latest();
    }
}
