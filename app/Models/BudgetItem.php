<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BudgetItem extends Model
{
    use \App\Models\Concerns\Loglanir;
    // Belgenin 9. maddesindeki kontrol edilecek başlıklar
    public const CATEGORIES = [
        'Personel', 'Seyahat', 'Konaklama', 'Toplantılar', 'Eğitimler', 'Etkinlikler', 'Ekipman',
        'Yazılım', 'Hizmet alımları', 'Dış uzman', 'Görünürlük', 'Yönetim giderleri', 'Diğer uygun maliyetler',
    ];

    public const SOURCES = ['Hibe', 'TSO öz kaynağı (eş finansman)', 'Partner katkısı (eş finansman)', 'Diğer kaynak'];

    protected $fillable = [
        'project_id', 'task_id', 'project_partner_id', 'category', 'description', 'justification',
        'quantity', 'unit', 'unit_cost', 'total_cost', 'funding_source', 'eligible',
        'ineligible_reason', 'other_funding',
    ];

    protected $casts = [
        'eligible' => 'boolean',
    ];

    protected static function booted(): void
    {
        // Toplam maliyet her kayıtta miktar × birim maliyetten hesaplanır
        static::saving(function (BudgetItem $m) {
            $m->total_cost = round((float) $m->quantity * (float) $m->unit_cost, 2);
        });
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function task()
    {
        return $this->belongsTo(Task::class);
    }
    public function payments()
    {
        return $this->hasMany(BudgetPayment::class);
    }
    public function projectPartner()
    {
        return $this->belongsTo(ProjectPartner::class);
    }
}