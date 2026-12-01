<?php

namespace App\Models;

use App\Models\Concerns\InteractsWithCrm;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'reference', 'business_unit_id', 'lead_id', 'opportunity_id', 'account_id', 'activity_type_id',
    'subject', 'description', 'activity_date', 'start_time', 'end_time', 'assigned_to', 'created_by',
    'outcome', 'next_follow_up_date', 'completed_at', 'follow_up_notified_on',
])]
class Activity extends Model
{
    use InteractsWithCrm;

    public function referenceType(): string
    {
        return 'activity';
    }

    protected function casts(): array
    {
        return [
            'activity_date' => 'date',
            'next_follow_up_date' => 'date',
            'completed_at' => 'datetime',
            'follow_up_notified_on' => 'date',
        ];
    }

    public function businessUnit(): BelongsTo
    {
        return $this->belongsTo(BusinessUnit::class);
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(ActivityType::class, 'activity_type_id');
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function opportunity(): BelongsTo
    {
        return $this->belongsTo(Opportunity::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
