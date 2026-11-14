@extends('layouts.admin')

@section('title', 'Performans Göstergeleri - UTSO')
@section('header', 'Proje Departmanı Performans Göstergeleri')

@section('content')
@php
    $pct = fn ($v) => '%' . number_format($v * 100, 0);
    $noktaRenk = ['green' => 'bg-green', 'yellow' => 'bg-yellow', 'red' => 'bg-red', 'gray' => 'bg-secondary'];
@endphp

<div class="card mb-3">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.performance') }}" class="d-flex gap-2 align-items-center">
            <label class="form-label mb-0">Yıl:</label>
            <select name="yil" class="form-select" style="max-width:140px;" onchange="this.form.submit()">
                @foreach($yillar as $y)
                    <option value="{{ $y }}" {{ $y === $yil ? 'selected' : '' }}>{{ $y }}</option>
                @endforeach
            </select>
            <noscript><button class="btn btn-primary">Göster</button></noscript>
        </form>
    </div>
</div>

{{-- 16 gösterge --}}
<div class="card mb-3">
    <div class="card-header"><h3 class="card-title">Departman göstergeleri ({{ $yil }})</h3></div>
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead><tr><th style="width:50px;">No</th><th>Gösterge</th><th>Değer</th><th>Hesaplama</th></tr></thead>
            <tbody>
            @foreach($gostergeler as [$no, $ad, $deger, $not])
                <tr>
                    <td>{{ $no }}</td>
                    <td>{{ $ad }}</td>
                    <td><strong>{{ $deger }}</strong></td>
                    <td class="text-muted small">{{ $not }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="card-footer text-muted small">
        Proje yılı olarak projenin başlangıç tarihi, o yoksa kayıt tarihi kullanılır. Para birimleri birbirine çevrilmeden ayrı gösterilir.
    </div>
</div>

{{-- Hedef 5.1 --}}
<div class="card mb-3">
    <div class="card-header"><h3 class="card-title">Stratejik Plan Hedef 5.1, F 5.1.1 ({{ $yil }} İş Planı göstergeleri)</h3></div>
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead><tr><th>Gösterge</th><th>Ağırlık</th><th>Hedef</th><th>Gerçekleşen</th><th>Başarı</th><th>Ağırlıklı başarı</th></tr></thead>
            <tbody>
            @foreach($hedef51 as $s)
                <tr>
                    <td>{{ $s['ad'] }}</td>
                    <td>{{ number_format($s['agirlik'], 1, ',', '.') }}</td>
                    <td>{{ $s['yuzde'] ? $pct($s['hedef']) : $s['hedef'] }}</td>
                    <td>
                        @if(is_null($s['gercek'])) — @else {{ $s['yuzde'] ? $pct($s['gercek']) : $s['gercek'] }} @endif
                    </td>
                    <td>{{ $pct($s['basari']) }}</td>
                    <td>{{ number_format($s['agirlikli'], 2, ',', '.') }}</td>
                </tr>
            @endforeach
            </tbody>
            <tfoot>
                <tr><th colspan="5" class="text-end">F 5.1.1 Ağırlıklı Başarı Oranı</th><th>{{ $pct($hedef51Toplam) }}</th></tr>
            </tfoot>
        </table>
    </div>
    <div class="card-footer text-muted small">
        Başarı = gerçekleşen / hedef (en fazla 1). Olumlu kapatma oranı: tamamlanan projeler içinde kapanış kapısı (Kapı 6) onaylı olanların oranı.
    </div>
</div>

{{-- Kapı 5 --}}
<div class="card mb-3">
    <div class="card-header"><h3 class="card-title">Kapı 5: Dönemsel performans (Kabul, Sözleşme ve Uygulamadaki projeler)</h3></div>
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead><tr><th>Proje</th><th>Aşama</th><th>Zaman</th><th>Bütçe</th><th>Gösterge</th><th>Genel</th></tr></thead>
            <tbody>
            @forelse($donemsel as $d)
                <tr>
                    <td><a href="{{ route('admin.projects.gates', $d['id']) }}">{{ \Illuminate\Support\Str::limit($d['baslik'], 50) }}</a></td>
                    <td class="small">{{ $d['asama'] }}</td>
                    <td><span class="badge {{ $noktaRenk[$d['renkler'][0]] }} me-1">&nbsp;</span>{{ is_null($d['zaman']) ? '—' : '%' . $d['zaman'] }}</td>
                    <td><span class="badge {{ $noktaRenk[$d['renkler'][1]] }} me-1">&nbsp;</span>{{ is_null($d['butce']) ? '—' : '%' . $d['butce'] }}</td>
                    <td><span class="badge {{ $noktaRenk[$d['renkler'][2]] }} me-1">&nbsp;</span>{{ is_null($d['gosterge']) ? '—' : '%' . $d['gosterge'] }}</td>
                    <td>
                        @php $metin = ['green' => 'Planlandığı gibi', 'yellow' => 'Dikkat', 'red' => 'Riskli', 'gray' => 'Veri yok'][$d['genel']]; @endphp
                        <span class="badge {{ $noktaRenk[$d['genel']] }}">{{ $metin }}</span>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-muted">Kabul edilmiş veya uygulamada proje yok.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer text-muted small">
        Zaman: vadesi gelen faaliyetlerden tamamlananlar (yeşil %80 ve üzeri, sarı %50-79, kırmızı altı).
        Bütçe: harcanan / planlanan (yeşil %90 ve altı, sarı %91-100, kırmızı %100 üzeri).
        Gösterge: gerçekleşen / hedef ortalaması (zamanla aynı eşikler). Genel durum, üç ölçütün en kötüsüdür.
    </div>
</div>

{{-- Elle giriş --}}
@hasanyrole('super-admin|yonetici|uzman')
<div class="card mb-3">
    <div class="card-header"><h3 class="card-title">Elle girilen göstergeler ({{ $yil }})</h3></div>
    <form method="POST" action="{{ route('admin.performance.manual') }}">
        @csrf
        <input type="hidden" name="yil" value="{{ $yil }}">
        <div class="card-body">
            <div class="row g-3">
                @foreach($manuelAlanlar as $anahtar => $ad)
                    <div class="col-md-6">
                        <label class="form-label">{{ $ad }}</label>
                        <input type="number" min="0" step="1" class="form-control" name="values[{{ $anahtar }}]"
                               value="{{ isset($manuel[$anahtar]) ? (int) $manuel[$anahtar] : '' }}">
                    </div>
                @endforeach
            </div>
        </div>
        <div class="card-footer text-end"><button type="submit" class="btn btn-primary">Kaydet</button></div>
    </form>
</div>
@endhasanyrole
@endsection 