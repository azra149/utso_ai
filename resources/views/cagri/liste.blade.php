@extends(auth()->guest() ? 'layouts.portal' : (auth()->user()->hasAnyRole(['uye', 'misafir']) ? 'layouts.uye' : 'layouts.admin'))
@section('title', 'Destek Çağrıları')
@section('header', 'Destek Çağrıları')
@section('content')
@auth @include('partials.arama_gecmisi', ['rota' => 'cagri.liste']) @endauth
<form class="card card-body mb-3" method="GET">
    <div class="row g-2">
        <div class="col-md-4"><input name="q" class="form-control" placeholder="Konu veya kelime" value="{{ $v['q'] ?? '' }}"></div>
        <div class="col-md-3"><select name="alan" class="form-select">
            @foreach(\App\Services\CagriFiltre::ALANLAR as $k => $ad)<option value="{{ $k }}" @selected(($v['alan'] ?? '') === $k)>{{ $ad }}</option>@endforeach
        </select></div>
        <div class="col-6 col-md-2"><input type="number" min="0" name="min" class="form-control" placeholder="En az" value="{{ $v['min'] ?? '' }}"></div>
        <div class="col-6 col-md-2"><input type="number" min="0" name="max" class="form-control" placeholder="En çok" value="{{ $v['max'] ?? '' }}"></div>
        <div class="col-md-3"><select name="sirala" class="form-select">
            <option value="">Sıralama yok</option>
            <option value="artan" @selected(($v['sirala'] ?? '') === 'artan')>Küçükten büyüğe</option>
            <option value="azalan" @selected(($v['sirala'] ?? '') === 'azalan')>Büyükten küçüğe</option>
        </select></div>
        <div class="col-md-3"><label class="form-check mt-2"><input type="checkbox" name="eski" value="1" class="form-check-input" @checked(!empty($v['eski']))><span class="form-check-label">Süresi geçenler de</span></label></div>
        <div class="col-md-2"><button class="btn btn-primary w-100">Ara</button></div>
    </div>
</form>
<p class="text-muted">{{ $liste->total() }} çağrı</p>
<div class="row g-3">
    @forelse($liste as $c)
        @php($d = $filtre->deger($c, $v['alan'] ?? 'support_max'))
        <div class="col-md-6"><div class="card card-body h-100">
            <span class="badge bg-blue-lt align-self-start mb-2">{{ $c->source }}</span>
            <a href="{{ route('cagri.detay', $c->id) }}" class="fw-bold">{{ $c->title }}</a>
            <div class="small">{{ \App\Services\CagriFiltre::ALANLAR[$v['alan'] ?? 'support_max'] }}:
                <b>{{ $d === null ? 'Bütçe bilgisi belirtilmemiş' : number_format($d, 0, ',', '.') }}</b></div>
            <div class="small text-muted">Son başvuru: {{ $c->deadline ? \Illuminate\Support\Carbon::parse($c->deadline)->format('d.m.Y') : 'Belirtilmemiş' }}</div>
        </div></div>
    @empty
        <p class="text-muted">Uygun çağrı bulunamadı.</p>
    @endforelse
</div>
<div class="mt-3">{{ $liste->links('pagination::bootstrap-5') }}</div>
@endsection
