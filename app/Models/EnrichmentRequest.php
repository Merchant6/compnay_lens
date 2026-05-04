<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class EnrichmentRequest extends Model
{
    protected $fillable = [
        'input_company_name',
        'input_mailing_address',
        'normalized_query',
        'status',
        'error_message',
    ];

    public function result(): HasOne
    {
        return $this->hasOne(EnrichmentResult::class);
    }
}
