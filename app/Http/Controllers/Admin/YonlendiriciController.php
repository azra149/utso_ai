<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ExternalCall;
use App\Models\KacirilanArama;
use App\Services\YonlendiriciServisi;
use Illuminate\Http\Request;

class YonlendiriciController extends Controller
{
    public function index(Request $request, YonlendiriciServisi $servis)
    {
        $q = trim((string) $request->query('q'));
        $sonuc = mb_strlen($q) >= 2 ? $servis->ara($q, (bool) config('services.yonlendirici_anlamsal')) : null;
        $radarSayisi = null;
        $yaklasan = collect();
        $tarihler = [];

        if ($sonuc) {
            $radarSayisi = ExternalCall::where(function ($w) use ($q) {
                foreach (['title', 'ai_summary', 'ai_keywords'] as $kolon) {
                    $w->orWhere($kolon, 'like', '%' . $q . '%');
                }
            })->where(function ($w) {
                $w->whereNull('deadline')->orWhereDate('deadline', '>=', now()->toDateString());
            })->count();

            if (! $sonuc['sozlukte']) {
                $this->kacirilaniKaydet($q);
            }
        }

        if ($sonuc) {
            // Yaklaşan son başvuru tarihleri (kelimeyle eşleşen radar çağrıları)
            $yaklasan = ExternalCall::where(function ($w) use ($q) {
                foreach (['title', 'ai_summary', 'ai_keywords'] as $kolon) {
                    $w->orWhere($kolon, 'like', '%' . $q . '%');
                }
            })->whereNotNull('deadline')->whereDate('deadline', '>=', now()->toDateString())
                ->orderBy('deadline')->take(5)->get();

            // Her kategori kartında o kurumun yaklaşan son başvuru tarihleri
            foreach (array_merge($sonuc['eslesenler'], $sonuc['oneriler']) as $s) {
                $k = $s['kategori'];
                if (empty($k['kaynak'])) {
                    continue;
                }
                $tarihler[$k['id']] = ExternalCall::where(function ($w) use ($k) {
                    foreach ($k['kaynak'] as $kaynak) {
                        $w->orWhere('source', 'like', '%' . $kaynak . '%');
                    }
                })->whereNotNull('deadline')->whereDate('deadline', '>=', now()->toDateString())
                    ->orderBy('deadline')->take(2)->get();
            }
        }

        return view('admin.yonlendirici', [
            'yaklasan'    => $yaklasan,
            'tarihler'    => $tarihler,
            'q'           => $q,
            'sonuc'       => $sonuc,
            'radarSayisi' => $radarSayisi,
            'ornekler'    => ['kosgeb', 'ihracat desteği', 'hibe', 'dijital dönüşüm', 'tarım', 'ortak arama', 'kosgep'],
        ]);
    }

    // Sözlükte bulunamayan aramalar: sık aranan kelimeler JSON dosyasına eklenebilir
    public function kacirilanlar()
    {
        return view('admin.yonlendirici_kacirilanlar', [
            'kayitlar' => KacirilanArama::orderByDesc('sayac')->orderByDesc('son_arama')->limit(100)->get(),
        ]);
    }

    private function kacirilaniKaydet(string $q): void
    {
        try {
            $sorgu = mb_substr(mb_strtolower($q, 'UTF-8'), 0, 120);
            $kayit = KacirilanArama::firstOrCreate(['sorgu' => $sorgu], ['sayac' => 0]);
            $kayit->update(['sayac' => $kayit->sayac + 1, 'son_arama' => now()]);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}