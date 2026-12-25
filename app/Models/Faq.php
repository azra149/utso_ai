<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Faq extends Model
{
    protected $fillable = ['category', 'question', 'answer', 'is_active', 'sort_order', 'is_public', 'updated_by'];

    protected $casts = ['is_active' => 'boolean'];
}
