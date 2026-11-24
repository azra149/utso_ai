<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Risk extends Model
{
    use \App\Models\Concerns\Loglanir;
    use HasFactory;

    public const KINDS = ['Risk', 'Sorun'];

    public const STATUSES = ['Açık', 'İzleniyor', 'Çözüm Sürecinde', 'Kapandı'];

    protected $fillable = [
        'project_id', 'kind', 'title', 'description',
        'probability', 'impact', 'score',
        'preventive_action', 'corrective_action',
        'responsible', 'due_date', 'status',
    ];

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public static function levelFor(?int $score): ?string
    {
        if (is_null($score)) {
            return null;
        }

        return match (true) {
            $score >= 20 => 'Kritik',
            $score >= 10 => 'Yüksek',
            $score >= 5  => 'Orta',
            default      => 'Düşük',
        };
    }

    public function getLevelAttribute(): ?string
    {
        return self::levelFor($this->score);
    }
}