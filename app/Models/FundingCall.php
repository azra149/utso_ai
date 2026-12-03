<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FundingCall extends Model
{
    use \App\Models\Concerns\Loglanir;
    use HasFactory;

    protected $fillable = [
        'title', 'institution', 'program', 'start_date', 'deadline', 'status',
        'budget', 'support_per_project', 'support_rate', 'cofinancing_rate', 'duration',
        'eligible_applicants', 'partnership_requirements', 'priorities',
        'eligible_activities', 'eligible_costs',
        'suitability_score', 'member_benefit', 'description',
    ];
}