@extends('layouts.admin')

@section('title', 'Takip Süreci - UTSO')
@section('header', 'Takip Süreci · Genel Sekreterlik Görünümü')

@section('content')
@include('admin.takip._sekmeler')

<div class="row row-cards mb-3">
    @foreach([[0, 'GECİKTİ / KRİTİK', 'bg-red text-white'], [1, 'DİKKAT', 'bg-yellow text-dark'], [2, 'YOLUNDA', 'bg-green text-white']] as [$kod, $ad, $sinif])
        <div class="col-sm-4">
            <div class="card">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <span class="badge {{ $sinif }}">{{ $ad }}</span>
                    <span class="h2 mb-0">{{ $sayilar[$kod] ?? 0 }}</span>
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead>
                <tr>
                    <th>Proje</th><th>Aşama</th><th>Sorumlu birim</th><th>İlerleme</th><th>Durum</th><th>Uyarılar</th><th>Sonraki rapor</th><th>Son güncelleme</th>
                </tr>
            </thead>
            <tbody>
            @forelse($satirlar as $s)
                @php $p = $s['proje']; $d = $s['durum']; @endphp
                <tr>
                    <td>
                        <a href="{{ route('admin.takip.birim', ['proje' => $p->id]) }}" class="fw-bold">{{ $p->title }}</a>
                        <div class="text-muted small">{{ $p->responsible ?: '-' }}</div>
                    </td>
                    <td>
                        <span class="fw-bold">{{ $s['asama'] }}</span>
                        <div class="text-muted small">{{ $p->stage }}</div>
                    </td>
                    <td>{{ $p->unit ?: '-' }}</td>
                    <td>@if($d['ilerleme'] !== null){{ $d['tamam'] }}/{{ $d['toplam'] }} (%{{ $d['ilerleme'] }})@else<span class="text-muted">-</span>@endif</td>
                    <td><span class="badge {{ $d['sinif'] }}">{{ $d['etiket'] }}</span></td>
                    <td class="small">
                        @forelse($d['nedenler'] as $n)
                            <div>{{ $n }}</div>
                        @empty
                            <span class="text-muted">-</span>
                        @endforelse
                    </td>
                    <td>{!! \App\Support\KalanGun::rozet($p->raporTarihi()) ?: '<span class="text-muted small">-</span>' !!}</td>
                    <td class="small">
                        @if($s['son'])
                            {{ $s['son']['metin'] }}
                            <div class="text-muted">{{ $s['son']['tarih']->format('d.m.Y H:i') }}</div>
                        @else
                            <span class="text-muted">-</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-muted py-4">Takip edilecek proje yok.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection