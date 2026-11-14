@extends('layouts.admin')

@section('title', 'Belge Analizi - UTSO')
@section('header', 'Yapay Zekâ Asistanı: Belge Analizi (Taslak)')

@section('content')
@php
    $butce = $s['butce'] ?? [];
    $fmt = fn ($n) => is_null($n) ? '—' : number_format($n, 2, ',', '.');
    $isaret = fn ($ok) => $ok
        ? '<span class="badge bg-green-lt">✔ Belgede bulundu</span>'
        : '<span class="badge bg-orange-lt">⚠ Kontrol edin</span>';
@endphp

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

<div class="alert alert-secondary small">
    Bu sonuçlar yapay zekanın belgeden çıkardığı <strong>taslaktır</strong>.
    ✔ işaretliler kaynak ifadesi (ve tutarı) belgede bulunanlardır.
    ⚠ işaretlileri belgeyle karşılaştırmadan kullanmayın.
</div>

<div class="card mb-3">
    <div class="card-body d-flex justify-content-between flex-wrap gap-2">
        <div>
            <strong>Belge:</strong> {{ $belge?->title ?? 'Silinmiş kayıt' }}
            @if($belge && $belge->file_path)
                · <a href="{{ asset('storage/' . $belge->file_path) }}" target="_blank">Dosyayı aç</a>
            @endif
        </div>
        <div class="text-muted small">Model: {{ $analiz->model_used }} · Durum: {{ $analiz->status }}</div>
    </div>
</div>

<div class="card mb-3">
    <div class="card-header"><h3 class="card-title">Bütçe</h3></div>
    <div class="card-body">
        <p class="mb-2">
            <strong>Toplam:</strong>
            {{ $fmt($butce['toplam'] ?? null) }} {{ $butce['para_birimi'] ?? '' }}
            @if(!is_null($butce['toplam'] ?? null)) {!! $isaret($butce['dogrulandi'] ?? false) !!} @endif
        </p>
        @if(!empty($butce['kaynak']))
            <p class="text-muted small">Kaynak: “{{ $butce['kaynak'] }}”</p>
        @endif
        <div class="table-responsive">
            <table class="table table-vcenter">
                <thead><tr><th>Kalem</th><th>Tutar</th><th>Doğrulama</th><th>Kaynak</th></tr></thead>
                <tbody>
                @forelse(($butce['kalemler'] ?? []) as $k)
                    <tr>
                        <td>{{ $k['kalem'] }}</td>
                        <td>{{ $fmt($k['tutar']) }}</td>
                        <td>{!! $isaret($k['dogrulandi']) !!}</td>
                        <td class="text-muted small">{{ $k['kaynak'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-muted">Belgede bütçe kalemi bulunamadı.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card mb-3">
    <div class="card-header"><h3 class="card-title">Faaliyetler</h3></div>
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead><tr><th>Faaliyet</th><th>Tarih</th><th>Bütçe</th><th>Doğrulama</th><th>Kaynak</th></tr></thead>
            <tbody>
            @forelse(($s['faaliyetler'] ?? []) as $f)
                <tr>
                    <td><strong>{{ $f['baslik'] }}</strong><div class="text-muted small">{{ $f['aciklama'] }}</div></td>
                    <td class="small">{{ $f['baslangic'] ?? '—' }} / {{ $f['bitis'] ?? '—' }}</td>
                    <td>{{ $fmt($f['butce']) }}</td>
                    <td>{!! $isaret($f['dogrulandi']) !!}</td>
                    <td class="text-muted small">{{ $f['kaynak'] }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-muted">Belgede faaliyet bulunamadı.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card mb-3">
    <div class="card-header"><h3 class="card-title">Riskler</h3></div>
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead><tr><th>Risk</th><th>Olasılık / Etki</th><th>Önlem</th><th>Doğrulama</th><th>Kaynak</th></tr></thead>
            <tbody>
            @forelse(($s['riskler'] ?? []) as $r)
                <tr>
                    <td><strong>{{ $r['baslik'] }}</strong><div class="text-muted small">{{ $r['aciklama'] }}</div></td>
                    <td class="small">{{ $r['olasilik'] ?? '—' }} / {{ $r['etki'] ?? '—' }}</td>
                    <td class="small">{{ $r['onlem'] ?: '—' }}</td>
                    <td>{!! $isaret($r['dogrulandi']) !!}</td>
                    <td class="text-muted small">{{ $r['kaynak'] }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-muted">Belgede risk bulunamadı.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card mb-3">
    <div class="card-header"><h3 class="card-title">Partnerler</h3></div>
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead><tr><th>Kurum</th><th>Ülke</th><th>Rol</th><th>Doğrulama</th><th>Kaynak</th></tr></thead>
            <tbody>
            @forelse(($s['partnerler'] ?? []) as $p)
                <tr>
                    <td><strong>{{ $p['ad'] }}</strong></td>
                    <td>{{ $p['ulke'] ?: '—' }}</td>
                    <td>{{ $p['rol'] ?: '—' }}</td>
                    <td>{!! $isaret($p['dogrulandi']) !!}</td>
                    <td class="text-muted small">{{ $p['kaynak'] }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-muted">Belgede partner bulunamadı.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

@if(!empty($s['eksik_bilgiler']))
    <div class="card mb-3">
        <div class="card-header"><h3 class="card-title">Belgede bulunamayan bilgiler</h3></div>
        <div class="card-body">
            <ul class="mb-0">
                @foreach($s['eksik_bilgiler'] as $e)
                    <li>{{ $e }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif
@include('admin.analyses._aktar')
<a href="{{ route('admin.knowledge.index') }}" class="btn btn-outline-secondary">← Bilgi Bankası'na dön</a>
@endsection