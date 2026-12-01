<?php

namespace App\Models;

use App\Scopes\CrmVisibilityScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Document extends Model
{
    protected $fillable = [
        'documentable_type', 'documentable_id', 'business_unit_id', 'disk', 'path',
        'original_name', 'mime', 'size', 'uploaded_by',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope(new CrmVisibilityScope);
    }

    public function documentable(): MorphTo
    {
        return $this->morphTo();
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function businessUnit(): BelongsTo
    {
        return $this->belongsTo(BusinessUnit::class);
    }
}
