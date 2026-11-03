<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExternalCall extends Model
{
    protected $fillable = [
        'uid', 'source', 'title', 'call_code', 'url', 'raw_content',
        'ai_summary', 'ai_keywords', 'support_amount', 'eligible',
        'deadline', 'published_at', 'fetched_at', 'funding_call_id',
    ];

    public function fundingCall()
    {
        return $this->belongsTo(FundingCall::class);
    }
}