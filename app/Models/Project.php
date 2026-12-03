<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    use \App\Models\Concerns\Loglanir;
    use HasFactory;

    public const STAGES = [
        'Fikir', 'Ön değerlendirme', 'Hazırlanıyor', 'Başvuruldu', 'Değerlendirmede',
        'Revizyon / Açıklama Talebi', 'Kabul', 'Red', 'Sözleşme', 'Uygulama', 'Tamamlandı',
    ];

    public const CURRENCIES = ['TRY' => '₺', 'EUR' => '€', 'USD' => '$'];

    public const ROLES = ['Proje Sahibi', 'Proje Ortağı'];

    public const DESIGN_STATUSES = ['Taslak', 'Onay Bekliyor', 'Onaylandı', 'Düzeltme Gerekli'];

    protected $fillable = [
        'title', 'code', 'manager', 'program', 'budget', 'currency', 'stage', 'role',
        'partners', 'start_date', 'end_date', 'contract_date', 'description', 'strategic_goal_id',
        'evaluation_id', 'funding_call_id',
        'application_no', 'application_date', 'expected_result_date', 'info_request', 'next_action', 'responsible',
                'methodology', 'management_plan', 'communication_plan', 'milestones',
        'report_frequency', 'next_report_date', 'interim_report_date', 'final_report_date', 'report_note',
                'unit',
        'problem', 'need', 'general_objective', 'specific_objectives', 'target_group',
        'expected_outputs', 'expected_results', 'indicators', 'expected_impact',
        'stakeholders', 'assumptions', 'sustainability_plan', 'dissemination_plan', 'visibility_plan',
        'design_status', 'design_note', 'design_approved_by', 'design_approved_at',
    ];

    protected $casts = [
        'design_approved_at' => 'datetime',
    ];
    public function workPackages()
    {
        return $this->hasMany(WorkPackage::class);
    }
    public function tasks()
    {
        return $this->hasMany(Task::class);
    }
    public function budgetItems()
    {
        return $this->hasMany(BudgetItem::class);
    }
    public function projectPartners()
    {
        return $this->hasMany(ProjectPartner::class);
    }
    public function gates()
    {
        return $this->hasMany(ProjectGate::class);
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

    // Ara rapor / nihai rapor / sonraki rapor arasından, bugüne en yakın (yaklaşan) tarih.
    // Yaklaşan yoksa en son geçmiş tarih döner. Hiçbiri yoksa null.
    public function raporTarihi(): ?string
    {
        $bugun = now()->startOfDay();
        $yaklasan = null;
        $gecmis = null;

        foreach (array_filter([$this->next_report_date, $this->interim_report_date, $this->final_report_date]) as $t) {
            $c = \Illuminate\Support\Carbon::parse($t)->startOfDay();
            if ($c->gte($bugun)) {
                $yaklasan = ($yaklasan === null || $c->lt($yaklasan)) ? $c : $yaklasan;
            } else {
                $gecmis = ($gecmis === null || $c->gt($gecmis)) ? $c : $gecmis;
            }
        }

        $sec = $yaklasan ?? $gecmis;

        return $sec ? $sec->toDateString() : null;
    }
}
