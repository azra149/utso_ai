<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    use HasFactory;

    public const STAGES = [
        'Fikir', 'Ön değerlendirme', 'Hazırlanıyor', 'Başvuruldu', 'Değerlendirmede',
        'Revizyon/Clarification', 'Kabul', 'Red', 'Sözleşme', 'Uygulama', 'Tamamlandı',
    ];

    public const CURRENCIES = ['TRY' => '₺', 'EUR' => '€', 'USD' => '$'];

    public const ROLES = ['Proje Sahibi', 'Proje Ortağı'];

    protected $fillable = [
        'title', 'code', 'manager', 'program', 'budget', 'currency', 'stage', 'role',
        'partners', 'start_date', 'end_date', 'contract_date', 'description', 'strategic_goal_id',
        'evaluation_id', 'funding_call_id',
    ];

    public function tasks()
    {
        return $this->hasMany(Task::class);
    }

    public function strategicGoal()
    {
        return $this->belongsTo(StrategicGoal::class);
    }

    public function evaluation()
    {
        return $this->belongsTo(Evaluation::class);
    }

    public function fundingCall()
    {
        return $this->belongsTo(FundingCall::class);
    }
}