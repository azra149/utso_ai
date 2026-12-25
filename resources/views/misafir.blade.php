@extends('layouts.portal')

@section('hero')
<div class="text-white py-6" style="background:linear-gradient(135deg,#0c2340,#15375f 60%,#b3282d)">
    <div class="container-xl">
        <h1>Uşak Ticaret ve Sanayi Odası</h1>
        <p class="fs-3 mb-3">İşletmelerin ihtiyaçlarını projelere, projeleri desteklere bağlayan platform.</p>
        @foreach(\App\Models\PortalContent::TURLER as $k => $ad)
            @if($icerik->has($k))<a href="#{{ $k }}" class="btn btn-light btn-sm mb-1">{{ $ad }}</a>@endif
        @endforeach
        <a href="#destekler" class="btn btn-light btn-sm mb-1">Destekler</a>
    </div>
</div>
@endsection

@section('content')
@foreach(\App\Models\PortalContent::TURLER as $k => $ad)
    @if($icerik->has($k))
        <h2 id="{{ $k }}" class="mt-4">{{ $ad }}</h2>
        <div class="row g-3">
            @foreach($icerik[$k]->take(6) as $i)
                <div class="col-md-4"><a href="{{ route('portal.detay', $i) }}" class="card h-100 text-reset text-decoration-none">
                    @if($i->image_path)<img src="{{ asset($i->image_path) }}" alt="{{ $i->title }}" class="card-img-top" style="height:140px;object-fit:contain">@endif
                    <div class="card-body">
                        <h3>{{ $i->title }}</h3>
                        @if($i->partner_type)<span class="badge bg-blue-lt">{{ $i->partner_type }}</span>@endif
                        <p class="text-muted mb-0">{{ $i->summary }}</p>
                    </div>
                </a></div>
            @endforeach
        </div>
    @endif
@endforeach

@if(! $icerik->has('hakkinda'))
    <h2 class="mt-2">Hizmetlerimiz</h2>
    <p class="text-muted">Üye hizmetleri, proje danışmanlığı, destek ve teşvik takibi, eğitimler. Ayrıntı ve iletişim:
        <a href="https://www.utso.org.tr" target="_blank" rel="noopener">utso.org.tr</a></p>
@endif

<h2 id="destekler" class="mt-4">Destekler ve Teşvikler</h2>
<div class="row g-3">
    @forelse($cagrilar as $c)
        <div class="col-md-4"><a href="{{ route('cagri.detay', $c->id) }}" class="card card-body h-100 text-reset text-decoration-none">
            <span class="badge bg-blue-lt align-self-start mb-2">{{ $c->source }}</span>
            <strong>{{ $c->title }}</strong>
            <span class="text-muted small">Son başvuru: {{ $c->deadline ? \Illuminate\Support\Carbon::parse($c->deadline)->format('d.m.Y') : 'Belirtilmemiş' }}</span>
        </a></div>
    @empty
        <p class="text-muted">Henüz çağrı yok.</p>
    @endforelse
</div>
<a href="{{ route('cagri.liste') }}" class="btn btn-primary mt-3">Tüm çağrılarda ara</a>

@if($sss->isNotEmpty())
    <h2 class="mt-4">Sıkça Sorulan Sorular</h2>
    @foreach($sss as $s)
        <details class="card card-body mb-2"><summary class="fw-bold">{{ $s->question }}</summary><div class="mt-2">{!! nl2br(e($s->answer)) !!}</div></details>
    @endforeach
@endif
@endsection
