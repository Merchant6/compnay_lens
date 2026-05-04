<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EnrichmentResult extends Model
{
    protected $fillable = [
        'enrichment_request_id',
        'company_name',
        'company_matches',
        'source_links',
        'source_status',
        'confidence_score',
    ];

    protected $casts = [
        'company_matches' => 'array',
        'source_links' => 'array',
        'source_status' => 'array',
        'confidence_score' => 'integer',
    ];

    public function enrichmentRequest(): BelongsTo
    {
        return $this->belongsTo(EnrichmentRequest::class);
    }
}
