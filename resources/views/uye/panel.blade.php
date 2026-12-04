@extends('layouts.uye')

@section('title', 'Üye Paneli - UTSO')
@section('header', 'Hoş geldiniz, ' . request()->user()->name)

@section('content')
@php $uyeMi = request()->user()->hasRole('uye'); @endphp

@if(! empty($veriSorunu))
    <div class="alert alert-warning">
        Bildirimleriniz şu an görüntülenemiyor. Lütfen birkaç dakika sonra sayfayı yenileyin; sorun sürerse Proje Departmanına bildirin.
    </div>
@endif

<div class="card mb-3">
    <div class="card-body">
        <p class="mb-0" style="font-size: 1.05rem;">
            @if($uyeMi)
                Üyelerimizin sorunları ve ihtiyaçları, projelerimizin başlangıç noktasıdır.
                Buradan yaşadığınız sorunu bildirebilir, durumunu takip edebilir ve probleminize uygun fon çağrılarını bulabilirsiniz.
            @else
                Misafir olarak fon çağrılarını arayabilir, Araştırma &amp; Yönlendirme ile doğru kuruma ulaşabilirsiniz. İhtiyaç bildirimi için UTSO üyesi hesabı gerekir.
            @endif
        </p>
    </div>
</div>

<div class="row row-cards mb-3">
    @if($uyeMi)
    <div class="col-md-6">
        <div class="card card-sm h-100">
            <div class="card-body">
                <h3 class="card-title">İhtiyaç / Problem Bildir</h3>
                <p class="text-muted">Firmanızın ya da sektörünüzün yaşadığı bir sorunu Proje Departmanına iletin. Uygun bulunursa proje olarak değerlendirilir.</p>
                <a href="{{ route('uye.ihtiyac.create') }}" class="btn btn-primary">Yeni bildirim oluştur</a>
            </div>
        </div>
    </div>
    @endif
    <div class="col-md-6">
        <div class="card card-sm h-100">
            <div class="card-body">
                <h3 class="card-title">Çağrı Eşleştirici</h3>
                <p class="text-muted">Probleminizi yazın; ulusal ve uluslararası fon çağrıları arasından size en uygun olanları bulalım.</p>
                <a href="{{ route('uye.eslestirici.index') }}" class="btn btn-outline-primary">Çağrı bul</a>
            </div>
        </div>
    </div>
</div>

@if($uyeMi)
<div class="row row-cards mb-3">
    @php
        $kutular = [
            ['Toplam bildirim', $toplam],
            ['İnceleniyor', $sayilar['Beklemede'] ?? 0],
            ['Kabul edildi', $sayilar['Kabul'] ?? 0],
            ['Ek bilgi bekleniyor', $sayilar['Revizyon'] ?? 0],
        ];
    @endphp
    @foreach($kutular as $k)
        <div class="col-6 col-lg-3">
            <div class="card card-sm">
                <div class="card-body text-center">
                    <div class="h1 mb-1">{{ $k[1] }}</div>
                    <div class="text-muted">{{ $k[0] }}</div>
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Son bildirimlerim</h3>
        <div class="card-actions"><a href="{{ route('uye.ihtiyac.index') }}">Tümü</a></div>
    </div>
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead>
                <tr><th>Başlık</th><th>Sektör</th><th>Tarih</th><th>Durum</th></tr>
            </thead>
            <tbody>
                @forelse($son as $d)
                    @php $durum = $d->uyeDurumu(); @endphp
                    <tr>
                        <td>{{ $d->title }}</td>
                        <td>{{ $d->sector }}</td>
                        <td class="text-nowrap">{{ $d->created_at->format('d.m.Y') }}</td>
                        <td><span class="badge {{ $durum[1] }}">{{ $durum[0] }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted py-4">Henüz bir bildiriminiz yok. İlk bildirimi oluşturarak başlayabilirsiniz.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endif

@endsection
