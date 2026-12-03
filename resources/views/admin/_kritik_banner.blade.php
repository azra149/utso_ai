@auth
@php
    $kritikFon = collect();
    $kritikRapor = collect();
    $kritikRadar = 0;
    try {
        $b0 = now()->toDateString();
        $b1 = now()->addDay()->toDateString();
        $kritikFon = \App\Models\FundingCall::whereNotIn('status', ['Kapalı', 'Süresi Doldu'])->whereBetween('deadline', [$b0, $b1])->orderBy('deadline')->take(3)->get();
        $kritikRapor = \App\Models\Project::whereNotIn('stage', ['Tamamlandı', 'Red'])->get()->filter(function ($p) { $k = \App\Support\KalanGun::hesapla($p->raporTarihi()); return $k !== null && $k >= 0 && $k <= 1; })->take(3);
        $kritikRadar = \App\Models\ExternalCall::whereBetween('deadline', [$b0, $b1])->count();
    } catch (\Throwable $e) {
        // uyarı gösterilemezse sayfa yine de açılsın
    }
@endphp
@if($kritikFon->count() || $kritikRapor->count() || $kritikRadar > 0)
    <div class="alert alert-danger mb-3" role="alert" style="position: sticky; top: 8px; z-index: 50;">
        <strong>KRİTİK · son 1 gün</strong>
        <ul class="mb-0 mt-1">
            @foreach($kritikFon as $f)
                <li>Fon çağrısı: {{ $f->title }} · son başvuru {{ \Carbon\Carbon::parse($f->deadline)->format('d.m.Y') }}</li>
            @endforeach
            @foreach($kritikRapor as $r)
                <li>Rapor tarihi: {{ $r->title }} · {{ \Carbon\Carbon::parse($r->raporTarihi())->format('d.m.Y') }}</li>
            @endforeach
            @if($kritikRadar > 0)
                <li><a href="{{ route('admin.radar.index') }}" class="alert-link">Çağrı Radarı'nda {{ $kritikRadar }} çağrının son başvuru günü bugün veya yarın</a></li>
            @endif
        </ul>
    </div>
@endif
@endauth