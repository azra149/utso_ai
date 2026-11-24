<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    protected $fillable = [
        'user_id', 'user_name', 'action', 'model_type', 'model_id', 'label', 'detay', 'ip',
    ];

    protected $casts = [
        'detay' => 'array',
    ];
}
