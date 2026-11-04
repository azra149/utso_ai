<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Analysis extends Model
{
    public const STATUSES = ['Taslak', 'Onaylandı', 'Reddedildi'];

    protected $table = 'analyses';

    protected $fillable = [
        'type', 'subject_type', 'subject_id', 'title',
        'result', 'model_used', 'status', 'created_by',
    ];

    protected $casts = [
        'result' => 'array',
    ];
}