<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ExternalCall;
use App\Models\FundingCall;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class RadarController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $source = $request->query('source');
        $showClosed = $request->boolean('closed');

        $query = ExternalCall::query()
            ->when($source, fn ($s) => $s->where('source', $source))
            ->when(! $showClosed, function ($s) {
                $s->where(function ($w) {
                    $w->whereNull('deadline')->orWhereDate('deadline', '>=', now()->toDateString());
                });
            });

        // Sayfalar arasında gezerken tekrar sayılmasın
        if (! $request->has('page')) {
            app(\App\Services\AramaGecmisiServisi::class)->kaydet($q);
        }

        // Her anahtar kelime, kayıtların en az bir alanında geçmeli
        foreach (preg_split('/\s+/u', $q, -1, PREG_SPLIT_NO_EMPTY) as $kelime) {
            $query->where(function ($w) use ($kelime) {
                foreach (['title', 'call_code', 'ai_summary', 'ai_keywords', 'support_amount', 'eligible', 'raw_content'] as $kolon) {
                    $w->orWhere($kolon, 'like', '%' . $kelime . '%');
                }
            });
        }

        $calls = $query->orderByRaw('deadline is null asc')->orderBy('deadline')->paginate(30)->withQueryString();

        return view('admin.radar.index', [
            'kaynaklar'   => ExternalCall::query()->select('source')->distinct()->orderBy('source')->pluck('source'),
            'calls'       => $calls,
            'q'           => $q,
            'source'      => $source,
            'showClosed'  => $showClosed,
            'total'       => ExternalCall::count(),
            'lastFetched' => ExternalCall::max('fetched_at'),
        ]);
    }

    // Çağrıyı kendi "Fon & Çağrı" havuzumuza aktarır
    public function transfer(ExternalCall $externalCall)
    {
        if ($externalCall->funding_call_id) {
            return back()->with('success', 'Bu çağrı zaten Fon & Çağrı havuzunda.');
        }

        if (! $externalCall->deadline) {
            return back()->withErrors(['transfer' => 'Son başvuru tarihi olmayan kayıt havuza aktarılamaz. Fon & Çağrı sayfasından elle ekleyebilirsiniz.']);
        }

        $fonCagrisi = FundingCall::create([
            'title'               => Str::limit($externalCall->title, 250, ''),
            'institution'         => $externalCall->source,
            'deadline'            => $externalCall->deadline,
            'status'              => 'Açık',
            'budget'              => Str::limit((string) $externalCall->support_amount, 250, ''),
            'eligible_applicants' => $externalCall->eligible,
            'description'         => trim(($externalCall->ai_summary ?? '') . "\n\nKaynak: " . $externalCall->url),
        ]);

        $externalCall->update(['funding_call_id' => $fonCagrisi->id]);

        return back()->with('success', 'Çağrı Fon & Çağrı havuzuna aktarıldı. Ayrıntıları orada tamamlayabilirsiniz.');
    }
}