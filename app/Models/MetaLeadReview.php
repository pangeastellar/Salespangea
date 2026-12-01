<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'meta_connection_id', 'business_unit_id', 'lead_id', 'email_lead_id', 'mobile_lead_id',
    'reason', 'campaign_name', 'ad_set_name', 'answers', 'resolved_at',
])]
class MetaLeadReview extends Model
{
    protected function casts(): array
    {
        return [
            'answers' => 'array',
            'resolved_at' => 'datetime',
        ];
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function emailLead(): BelongsTo
    {
        return $this->belongsTo(Lead::class, 'email_lead_id');
    }

    public function mobileLead(): BelongsTo
    {
        return $this->belongsTo(Lead::class, 'mobile_lead_id');
    }

    public function businessUnit(): BelongsTo
    {
        return $this->belongsTo(BusinessUnit::class);
    }
}
