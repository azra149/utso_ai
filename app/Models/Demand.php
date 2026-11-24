<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Demand extends Model
{
    use \App\Models\Concerns\Loglanir;
    use HasFactory;

    public const STATUSES = ['Beklemede', 'Kabul', 'Ret', 'Revizyon'];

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
        'status',
        'priority_score',
        'decision_note',
        'decided_by',
        'decided_at',
    ];

    protected $casts = [
        'decided_at' => 'datetime',
    ];

    public function evaluations()
    {
        return $this->hasMany(Evaluation::class);
    }

    // Kural tabanlı öncelik puanı önerisi (yönetici kararda değiştirebilir)
    public function oneriDokumu(): array
    {
        $oncelik = ['Düşük' => 10, 'Orta' => 20, 'Yüksek' => 35, 'Kritik' => 50][$this->priority] ?? 20;
        $potansiyel = (int) round(((int) $this->project_potential) * 0.3);
        $etki = filled(trim((string) $this->expected_impact)) ? 10 : 0;
        $fon = filled(trim((string) $this->potential_funding_source)) ? 10 : 0;

        return [
            'oncelik'    => $oncelik,
            'potansiyel' => $potansiyel,
            'etki'       => $etki,
            'fon'        => $fon,
            'toplam'     => min(100, $oncelik + $potansiyel + $etki + $fon),
        ];
    }
}