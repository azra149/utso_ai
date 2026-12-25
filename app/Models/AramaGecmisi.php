<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AramaGecmisi extends Model
{
    protected $table = 'search_histories';

    protected $fillable = ['user_id', 'term', 'normalized_term', 'usage_count', 'last_used_at'];

    protected $casts = ['last_used_at' => 'datetime'];
}
