@extends('layouts.admin')

@section('title', 'Yetki Özeti - UTSO')
@section('header', 'Yetki Özeti')

@section('content')
@php
    $hucre = function ($m, $tur, $rol) {
        $toplam = $m[$tur]['toplam'] ?? 0;
        if ($toplam === 0) {
            return ['-', 'text-muted'];
        }
        $n = $m[$tur][$rol] ?? 0;
        if ($n === $toplam) {
            return ['Tam', 'badge bg-green text-white'];
        }

        return $n > 0 ? ['Kısmen', 'badge bg-yellow text-dark'] : ['Yok', 'badge bg-red text-white'];
    };
    $bolumler = ['gorme' => 'Görüntüleme (sayfaları açabilme)', 'degistirme' => 'Değiştirme (ekleme, düzenleme, silme, onay)'];
@endphp

<div class="card mb-3">
    <div class="card-body small text-muted">
        Bu tablo sistemdeki gerçek erişim kurallarından otomatik üretilir.
        <strong>Tam</strong>: o bölümün tüm sayfa veya işlemleri açık.
        <strong>Kısmen</strong>: bir kısmı açık.
        <strong>Yok</strong>: hiçbiri açık değil.
    </div>
</div>

@foreach($bolumler as $tur => $baslik)
    <div class="card mb-3">
        <div class="card-header"><h3 class="card-title">{{ $baslik }}</h3></div>
        <div class="table-responsive">
            <table class="table table-vcenter card-table">
                <thead>
                    <tr>
                        <th>Bölüm</th>
                        @foreach($roller as $rolAd)<th>{{ $rolAd }}</th>@endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach($moduller as $anahtar => $m)
                        <tr>
                            <td class="fw-bold">{{ $adlar[$anahtar] ?? $anahtar }}</td>
                            @foreach($roller as $rol => $rolAd)
                                @php [$metin, $sinif] = $hucre($m, $tur, $rol); @endphp
                                <td><span class="{{ $sinif }}">{{ $metin }}</span></td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endforeach
@endsection