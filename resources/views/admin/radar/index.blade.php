@extends('layouts.admin')

@section('title', 'Çağrı Radarı - UTSO')
@section('header', 'Çağrı Radarı: Ulusal ve Uluslararası Fonlar')

@section('content')

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif
@if($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

@php $guncelleniyor = \App\Http\Controllers\Admin\CagriGuncelleController::suruyor(); @endphp
@hasanyrole('super-admin|yonetici|uzman')
<div class="d-flex justify-content-end align-items-center gap-2 mb-2">
    @if($guncelleniyor)
        <span class="text-muted small">Güncelleme {{ \App\Http\Controllers\Admin\CagriGuncelleController::baslangic() }} saatinde başladı ve arka planda sürüyor. Bitince sayfayı yenileyin.</span>
        @if(\App\Http\Controllers\Admin\CagriGuncelleController::takildi())
            <form method="POST" action="{{ route('admin.radar.guncelle.sifirla') }}" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-link btn-sm p-0">Takıldıysa sıfırla</button>
            </form>
        @endif
    @endif
    <form method="POST" action="{{ route('admin.radar.guncelle') }}" onsubmit="return confirm('Çağrılar internetten yeniden toplanacak. Bu işlem 10-30 dakika sürebilir ve arka planda çalışır. Başlatılsın mı?')">
        @csrf
        <button type="submit" class="btn btn-outline-primary btn-sm" {{ $guncelleniyor ? 'disabled' : '' }}>
            {{ $guncelleniyor ? 'Güncelleniyor...' : 'Çağrıları güncelle' }}
        </button>
    </form>
</div>
@endhasanyrole

@include('partials.arama_gecmisi', ['rota' => 'admin.radar.index'])

<!-- Arama -->
<div class="card mb-3">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.radar.index') }}" class="row g-2 align-items-center">
            <div class="col-lg-6">
                <input type="text" name="q" value="{{ $q }}" class="form-control form-control-lg"
                       placeholder="Anahtar kelime ile çağrılarda ara (örn: Ar-Ge, KOBİ, hibe, dijital)...">
            </div>
            <div class="col-lg-2">
                <select name="source" class="form-select form-select-lg">
                    <option value="">Tüm kurumlar</option>
                    @foreach($kaynaklar as $kurum)                        <option value="{{ $kurum }}" {{ $source == $kurum ? 'selected' : '' }}>{{ $kurum }}</option>
                 
                    @endforeach
                </select>
            </div>
            <div class="col-lg-4 d-flex gap-3 align-items-center">
                <label class="form-check mb-0">
                    <input type="checkbox" class="form-check-input" name="closed" value="1" {{ $showClosed ? 'checked' : '' }}>
                    <span class="form-check-label">Kapananlar da</span>
                </label>
                <button type="submit" class="btn btn-primary">Ara</button>
                <a href="{{ route('admin.radar.index') }}" class="btn btn-link">Temizle</a>
            </div>
        </form>
        <div class="text-muted small mt-3">
            {{ $calls->total() }} çağrı listeleniyor · Toplam kayıt: {{ $total }}
            @if($lastFetched)
                · Son güncelleme: {{ \Carbon\Carbon::parse($lastFetched)->format('d.m.Y H:i') }}
            @endif
        </div>
    </div>
</div>

@if($total == 0)
    <div class="alert alert-warning">
        Henüz çağrı verisi yok. Sağ üstteki <strong>Çağrıları güncelle</strong> düğmesine basın; güncelleme sürüyorsa birkaç dakika sonra sayfayı yenileyin.
    </div>
@endif

<!-- Çağrı kartları -->
<div class="row row-cards">
    @forelse($calls as $call)
        @php
            $kalan = $call->deadline
                ? (int) now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($call->deadline)->startOfDay(), false)
                : null;
            $anahtarlar = array_filter(array_map('trim', explode(',', (string) $call->ai_keywords)));
        @endphp
        <div class="col-md-6 col-xl-4">
            <div class="card h-100">
                <div class="card-body d-flex flex-column">
                    <div class="mb-2">
                        <span class="badge {{ str_starts_with($call->source, 'AB') ? 'bg-indigo text-indigo-fg' : ($call->source == 'KOSGEB' ? 'bg-blue text-blue-fg' : ($call->source == 'TÜBİTAK' ? 'bg-green text-green-fg' : 'bg-orange text-orange-fg')) }}">{{ $call->source }}</span>
                        @if($call->call_code)
                            <span class="badge bg-secondary-lt">#{{ $call->call_code }}</span>
                        @endif
                    </div>

                    <h3 class="card-title mb-2">{{ $call->title }}</h3>
                    @if($call->published_at)
                        <div class="text-muted small mb-1">Yayın / başlangıç: {{ \Carbon\Carbon::parse($call->published_at)->format('d.m.Y') }}</div>
                    @else
                        <div class="text-muted small mb-1">Başlangıç tarihi: belirtilmemiş</div>
                    @endif
                    <div class="small mb-3">
                        @if($call->deadline)
                            <strong>Son başvuru:</strong> {{ \Carbon\Carbon::parse($call->deadline)->format('d.m.Y') }}
                            {!! \App\Support\KalanGun::rozet($call->deadline) !!}
                        @else
                            <span class="text-muted">Sürekli açık veya dönemsel (tarih belirtilmemiş)</span>
                        @endif
                    </div>

                    <div class="p-3 mb-3 rounded border" style="background: rgba(127,127,127,.08);">
                        <div class="small fw-bold text-primary mb-1">
                            {{ $call->ai_summary ? '🤖 Yapay zekâ özeti' : 'Sayfadan alınan metin (yapay zekâ özeti yok)' }}
                        </div>
                        <div class="small">{{ $call->ai_summary ?: \Illuminate\Support\Str::limit($call->raw_content, 320) }}</div>
                    </div>

                    @if($call->support_amount)
                        <div class="small mb-1"><strong>Destek:</strong> {{ $call->support_amount }}</div>
                    @endif
                    @if($call->eligible)
                        <div class="small mb-2"><strong>Kimler başvurabilir:</strong> {{ $call->eligible }}</div>
                    @endif

                    @if(count($anahtarlar))
                        <div class="mb-3">
                            @foreach($anahtarlar as $kelime)
                                <span class="badge bg-azure-lt me-1 mb-1">{{ $kelime }}</span>
                            @endforeach
                        </div>
                    @endif

                    <div class="mt-auto pt-2 d-flex justify-content-between align-items-center">
                        <a href="{{ $call->url }}" target="_blank" rel="noopener" class="small fw-bold">Resmi kaynağa git →</a>
                        <a href="{{ route('cagri.detay', $call->id) }}" class="small fw-bold">Ayrıntı ve Artı/Eksi</a>

                        @hasanyrole('super-admin|yonetici|uzman')
                            @if($call->funding_call_id)
                                <span class="badge bg-green-lt">Fon havuzunda ✓</span>
                            @elseif($call->deadline)
                                <form action="{{ route('admin.radar.transfer', $call->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-primary">Fon havuzuna ekle</button>
                                </form>
                            @endif
                        @endhasanyrole
                    </div>
                </div>
            </div>
        </div>
    @empty
        @if($total > 0)
            <div class="col-12">
                <div class="card"><div class="card-body text-center text-muted py-5">
                    Aradığınız kriterlere uygun çağrı bulunamadı.
                </div></div>
            </div>
        @endif
    @endforelse
</div>
<div class="mt-3">{{ $calls->links('pagination::bootstrap-5') }}</div>
@endsection