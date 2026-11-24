<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Partner extends Model
{
    use \App\Models\Concerns\Loglanir;
    use HasFactory;

    public const TYPES = [
        'Ticaret/Sanayi Odası', 'Üniversite', 'OSB / Teknopark', 'Kamu Kurumu',
        'Kalkınma Ajansı', 'Okul', 'Şirket / Danışmanlık', 'STK / Dernek / Vakıf', 'Diğer',
    ];

    public const RATINGS = [1 => '1 - Zayıf', 2 => '2 - Sınırlı', 3 => '3 - Yeterli', 4 => '4 - İyi', 5 => '5 - Çok iyi'];

    protected $fillable = [
        'name', 'country', 'org_type', 'sector', 'expertise', 'target_group', 'previous_projects',
        'technical_capacity', 'financial_capacity', 'experience_level',
        'contact_person', 'email', 'phone', 'website', 'notes',
    ];

    public function assignments()
    {
        return $this->hasMany(ProjectPartner::class);
    }

    // Kapasite puanı: 3 puanın ortalaması, 100 üzerinden
    public function getScoreAttribute(): ?int
    {
        $puanlar = array_filter(
            [$this->technical_capacity, $this->financial_capacity, $this->experience_level],
            fn ($p) => ! is_null($p)
        );

        if (! count($puanlar)) {
            return null;
        }

        return (int) round(array_sum($puanlar) / count($puanlar) / 5 * 100);
    }
}