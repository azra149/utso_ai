<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ExternalCall;
use App\Services\YonlendiriciServisi;
use Illuminate\Http\Request;

class YonlendiriciController extends Controller
{
    public function index(Request $request, YonlendiriciServisi $servis)
    {
        $q = trim((string) $request->query('q'));
        $sonuc = mb_strlen($q) >= 2 ? $servis->ara($q) : null;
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
        }

        if ($sonuc) {
            $yaklasan = ExternalCall::where(function ($w) use ($q) {
                foreach (['title', 'ai_summary', 'ai_keywords'] as $kolon) {
                    $w->orWhere($kolon, 'like', '%' . $q . '%');
                }
            })->whereNotNull('deadline')->whereDate('deadline', '>=', now()->toDateString())
                ->orderBy('deadline')->take(5)->get();
        }

        // Her kategori kartında, o kurumun yaklaşan son başvuru tarihleri
        if ($sonuc) {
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
}