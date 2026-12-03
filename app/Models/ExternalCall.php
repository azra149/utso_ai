<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExternalCall extends Model
{
    protected $fillable = [
        'uid', 'source', 'title', 'call_code', 'url', 'raw_content',
        'ai_summary', 'ai_keywords', 'support_amount', 'eligible',
        'deadline', 'published_at', 'fetched_at', 'funding_call_id',
    ];

    public function fundingCall()
    {
        return $this->belongsTo(FundingCall::class);
    }

    // Çağrı olmayan sayfaları (kurum birimleri, form sayfaları) tanır
    public static function cagriDegil(?string $source, ?string $title): bool
    {
        // Türkçe büyük İ ve I harfleri küçültülürken bozulmasın diye önce elle çeviriyoruz
        $t = mb_strtolower(strtr(trim((string) $title), ['İ' => 'i', 'I' => 'ı']));

        foreach (['genel müdürlüğü', 'dairesi', 'daire başkanlığı', 'ilgili kişi', 'statistik programı'] as $k) {
            if (str_contains($t, $k)) {
                return true;
            }
        }

        // TKDK sitesinde haber/duyuru çok: yalnızca "çağrı ilanı" başlıklılar çağrıdır
        // (eğitim, ödeme haberi, başvuru listeleri, süre duyuruları, sıkça sorulan sorular çağrı değildir)
        if (str_contains((string) $source, 'TKDK')) {
            if (! str_contains($t, 'çağrı ilanı')) {
                return true;
            }
            foreach (['sıkça', 'sorulan', 'listeleri', 'sonuç'] as $k) {
                if (str_contains($t, $k)) {
                    return true;
                }
            }
        }

        // İŞKUR menü başlıkları "..." ile biter
        if (str_contains((string) $source, 'İŞKUR') && str_ends_with($t, '...')) {
            return true;
        }

        return false;
    }
}
