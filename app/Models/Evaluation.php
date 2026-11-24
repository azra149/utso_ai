<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Evaluation extends Model
{
    use \App\Models\Concerns\Loglanir;
    use HasFactory;

    // Word dosyasındaki 15 değerlendirme kriteri
    public const CRITERIA = [
        'c1'  => 'TSO uygun başvuru sahibi midir?',
        'c2'  => 'Proje TSO stratejik hedefleriyle uyumlu mudur?',
        'c3'  => 'Üyelere doğrudan veya dolaylı fayda sağlıyor mu?',
        'c4'  => 'Bölgesel ekonomik gelişmeye katkı sağlayacak mı?',
        'c5'  => 'Hedef grup yeterince açık mı?',
        'c6'  => "TSO'nun teknik kapasitesi yeterli mi?",
        'c7'  => 'İnsan kaynağı yeterli mi?',
        'c8'  => 'Proje ortakları bulunabilir mi?',
        'c9'  => 'Eş finansman gerekiyor mu? (Gerekiyorsa karşılanabilir mi?)',
        'c10' => 'Bütçe yönetilebilir mi?',
        'c11' => 'Satın alma yükü yönetilebilir mi?',
        'c12' => 'Raporlama yükü yönetilebilir mi?',
        'c13' => 'Proje uygulanabilir mi?',
        'c14' => 'Proje sonuçları sürdürülebilir mi?',
        'c15' => 'Kurumsal itibara ve hizmet kapasitesine katkısı var mı?',
    ];

    public const ANSWERS = ['Evet' => 2, 'Kısmen' => 1, 'Hayır' => 0];

    public const DECISIONS = ['GO', 'Revizyon / İleri Analiz', 'NO-GO'];

    public const APPROVALS = ['Onay Bekliyor', 'Onaylandı', 'Reddedildi'];

    protected $fillable = [
        'funding_call_id', 'demand_id', 'project_title', 'evaluator',
        'criteria', 'score', 'decision', 'decision_reason', 'notes', 'ai_details',
        'approval_status', 'approved_by',
    ];

    protected $casts = [
          'criteria' => 'array',
        'ai_details' => 'array',
    ];
    public function demand()
    {
        return $this->belongsTo(Demand::class);
    }
    public function fundingCall()
    {
        return $this->belongsTo(FundingCall::class);
    }
    public function project()
    {
        return $this->hasOne(Project::class);
    }
    // Puan (100 üzerinden) ve sistem önerisi
    public static function calculate(array $criteria): array
    {
        $toplam = 0;
        foreach (array_keys(self::CRITERIA) as $anahtar) {
            $toplam += self::ANSWERS[$criteria[$anahtar] ?? 'Hayır'] ?? 0;
        }

        $puan = (int) round($toplam / (count(self::CRITERIA) * 2) * 100);

        if (($criteria['c1'] ?? null) === 'Hayır') {
            $oneri = 'NO-GO';
        } elseif ($puan >= 75) {
            $oneri = 'GO';
        } elseif ($puan >= 50) {
            $oneri = 'Revizyon / İleri Analiz';
        } else {
            $oneri = 'NO-GO';
        }

        return ['score' => $puan, 'suggestion' => $oneri];
    }

    public function getSuggestionAttribute(): ?string
    {
        return $this->criteria ? self::calculate($this->criteria)['suggestion'] : null;
    }
}