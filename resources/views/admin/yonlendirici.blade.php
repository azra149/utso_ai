@extends(request()->routeIs('uye.*') ? 'layouts.uye' : 'layouts.admin')

@section('title', 'Araştırma & Yönlendirme - UTSO')
@section('header', 'Araştırma & Yönlendirme')

@section('content')
@php
    $gruplar = [
        'uluslararasi' => 'Uluslararası fon / hibe',
        'ulusal'       => 'Ulusal / yurt içi fon / hibe',
        'diger'        => 'Diğer yönlendirmeler',
    ];
@endphp

<div class="card mb-3">
    <div class="card-body">
        <form method="GET" action="{{ route(request()->routeIs('uye.*') ? 'uye.arastirma' : 'admin.yonlendirici') }}" class="d-flex gap-2">
            <input type="text" name="q" value="{{ $q }}" class="form-control form-control-lg" placeholder="Bir kelime yazın: kosgeb, ihracat desteği, hibe, ortak arama..." autofocus>
            <button class="btn btn-primary btn-lg">Yönlendir</button>
        </form>
        <div class="mt-2 small text-muted">
            Örnekler:
            @foreach($ornekler as $o)
                <a href="{{ route(request()->routeIs('uye.*') ? 'uye.arastirma' : 'admin.yonlendirici', ['q' => $o]) }}" class="badge bg-secondary-lt text-decoration-none">{{ $o }}</a>
            @endforeach
        </div>
    </div>
</div>

@if($q !== '' && !$sonuc)
    <div class="alert alert-warning">En az 2 harf yazın.</div>
@endif

@if($sonuc && count($sonuc['eslesenler']))
    @php $gruplu = collect($sonuc['eslesenler'])->groupBy(fn ($s) => $s['kategori']['grup'] ?? 'diger'); @endphp
    <div class="text-muted mb-1">«{{ $q }}» için {{ count($sonuc['eslesenler']) }} yönlendirme bulundu.</div>
    @foreach($gruplar as $kod => $baslik)
        @if($gruplu->has($kod))
            <h3 class="mt-3 mb-2">{{ $baslik }}</h3>
            <div class="row row-cards">
                @foreach($gruplu[$kod] as $s)
                    @include('admin._yonlendirme_karti', ['s' => $s])
                @endforeach
            </div>
        @endif
    @endforeach
@elseif($sonuc)
    <div class="alert alert-warning">«{{ $q }}» için kesin bir eşleşme bulunamadı. En yakın olabilecek kategoriler:</div>
    <div class="row row-cards">
        @foreach($sonuc['oneriler'] as $s)
            @include('admin._yonlendirme_karti', ['s' => $s])
        @endforeach
    </div>
@endif

@if($sonuc && $radarSayisi !== null)
    <div class="card mt-4">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center">
                <div>Çağrı Radarı'nda bu kelimeyle şu an <strong>{{ $radarSayisi }}</strong> açık çağrı var.</div>
                @if($radarSayisi > 0 && ! request()->routeIs('uye.*'))
                    <a href="{{ route('admin.radar.index', ['q' => $q]) }}" class="btn btn-sm btn-outline-primary">Radar'da gör</a>
                @endif
            </div>
            @if($yaklasan->count())
                <div class="mt-3 fw-bold small">Yaklaşan son başvuru tarihleri</div>
                @foreach($yaklasan as $c)
                    <div class="d-flex justify-content-between flex-wrap gap-2 py-1 border-top small">
                        <a href="{{ $c->url }}" target="_blank" rel="noopener">{{ \Illuminate\Support\Str::limit($c->title, 90) }}</a>
                        <span>{{ \Carbon\Carbon::parse($c->deadline)->format('d.m.Y') }} · {!! \App\Support\KalanGun::rozet($c->deadline) !!}</span>
                    </div>
                @endforeach
            @endif
        </div>
    </div>
@endif
@hasanyrole('super-admin|yonetici|uzman')
    <div class="mt-3 small"><a href="{{ route('admin.yonlendirici.kacirilanlar') }}">Sözlükte bulunamayan aramalar</a></div>
@endhasanyrole
@endsection