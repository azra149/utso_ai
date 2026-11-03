<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Demand extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'source',
        'sector',
        'target_group',
        'priority',
        'expected_impact',
        'project_potential',
        'potential_funding_source',
        'description',
    ];
}