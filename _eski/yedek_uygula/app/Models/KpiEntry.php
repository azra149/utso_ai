<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KpiEntry extends Model
{
    protected $fillable = ['year', 'metric', 'value'];
}