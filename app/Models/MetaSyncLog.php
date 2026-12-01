<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'meta_connection_id', 'status', 'campaigns_seen', 'leads_created',
    'repeats_attached', 'reviews_opened', 'message',
])]
class MetaSyncLog extends Model
{
    public function connection(): BelongsTo
    {
        return $this->belongsTo(MetaConnection::class, 'meta_connection_id');
    }
}
