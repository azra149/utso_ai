<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KacirilanArama extends Model
{
    protected $table = 'kacirilan_aramalar';

    protected $fillable = ['sorgu', 'sayac', 'son_arama'];

    protected $casts = ['son_arama' => 'datetime'];
}