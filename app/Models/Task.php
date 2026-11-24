<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Task extends Model
{
    use \App\Models\Concerns\Loglanir;
    use HasFactory;

    public const STATUSES = ['Yapılacak', 'Devam Ediyor', 'Tamamlandı', 'Ertelendi'];

    public const DELIVERABLE_STATUSES = ['Bekliyor', 'Hazırlanıyor', 'Teslim edildi', 'Onaylandı'];

    protected $fillable = [
        'project_id', 'title', 'assigned_to', 'start_date', 'due_date', 'progress', 'status',
                'work_package_id',
        'planned_budget', 'actual_spent',
        'deliverable', 'deliverable_status',
        'indicator', 'indicator_target', 'indicator_actual',
        'evidence', 'evidence_collected',
        'description',
    ];

    protected $casts = [
        'evidence_collected' => 'boolean',
    ];
    public function workPackage()
    {
        return $this->belongsTo(WorkPackage::class);
    }
    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    // Süresi geçti mi? (tamamlanmamış ve bitiş tarihi geçmiş)
    public function isOverdue(): bool
    {
        return $this->due_date
            && $this->status !== 'Tamamlandı'
            && Carbon::parse($this->due_date)->endOfDay()->isPast();
    }

    // Gösterge gerçekleşme yüzdesi
    public function getIndicatorPercentAttribute(): ?int
    {
        if (! $this->indicator_target || (float) $this->indicator_target == 0) {
            return null;
        }

        return (int) round(((float) $this->indicator_actual) / ((float) $this->indicator_target) * 100);
    }
}