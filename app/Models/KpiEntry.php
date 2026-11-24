<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KpiEntry extends Model
{
    use \App\Models\Concerns\Loglanir;
    protected $fillable = ['year', 'metric', 'value'];
}