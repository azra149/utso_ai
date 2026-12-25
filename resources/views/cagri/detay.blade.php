@extends(auth()->guest() ? 'layouts.portal' : (auth()->user()->hasAnyRole(['uye', 'misafir']) ? 'layouts.uye' : 'layouts.admin'))
@section('title', $c->title)
@section('header', 'Çağrı Ayrıntısı')
@section('content')
@if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
@php($para = fn ($x) => $x === null ? 'Belirtilmemiş' : number_format($x, 0, ',', '.') . ' TL')
<div class="card card-body mb-3">
    <h2>{{ $c->title }}</h2>
    <p>{{ $c->ai_summary }}</p>
    @foreach([
        'Kurum' => $c->source, 'Destek' => $c->support_amount, 'Toplam proje bütçesi' => $para($c->total_budget), 'Destek üst limiti' => $para($c->support_max),
        'Destek oranı' => $c->support_rate !== null ? '%' . $c->support_rate : null, 'Eş finansman' => $c->cofinance, 'Kimler başvurabilir' => $c->eligible,
        'Belgeler' => $c->documents, 'Başvuru başlangıcı' => $c->start_date ? \Illuminate\Support\Carbon::parse($c->start_date)->format('d.m.Y') : null,
        'Son başvuru' => $c->deadline ? \Illuminate\Support\Carbon::parse($c->deadline)->format('d.m.Y') : null,
        'Son kontrol' => ($c->checked_at ?? $c->fetched_at) ? \Illuminate\Support\Carbon::parse($c->checked_at ?? $c->fetched_at)->format('d.m.Y') : null,
    ] as $ad => $deger)
        <div><b>{{ $ad }}:</b> {{ $deger ?: 'Belirtilmemiş' }}</div>
    @endforeach
    @if(preg_match('#^https?://#i', (string) $c->url))<a href="{{ $c->url }}" target="_blank" rel="noopener" class="mt-2">Resmî kaynağa git →</a>@endif
</div>

<div class="row g-3 mb-2">
    @foreach(['artilar' => ['Artılar', 'success'], 'eksiler' => ['Eksiler', 'danger']] as $k => [$ad, $renk])
        <div class="col-md-6"><div class="card card-body h-100 border-{{ $renk }}">
            <h3 class="text-{{ $renk }}">{{ $ad }}</h3>
            <ul class="mb-0">
                @forelse($analiz[$k] ?? [] as $m)<li>{{ $m['metin'] }}<div class="small text-muted">Dayanak: {{ $m['dayanak'] }}</div></li>
                @empty<li class="text-muted">Henüz değerlendirme yok.</li>@endforelse
            </ul>
        </div></div>
    @endforeach
</div>
<p class="small text-muted">Yapay zekâ çıktısı bilgilendirme amaçlıdır; resmî çağrı metnini esas alın.</p>

@auth @hasanyrole('super-admin|yonetici|uzman')
    <form method="POST" action="{{ route('cagri.arti-eksi', $c->id) }}" class="mb-3">@csrf<button class="btn btn-primary">Artı / Eksi değerlendirmesi oluştur</button></form>
    <form method="POST" action="{{ route('cagri.bilgi', $c->id) }}" class="card card-body">
        @csrf @method('PUT')
        <h3>Bilgileri tamamla (yalnızca resmî metinde yazanı girin)</h3>
        @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
        <div class="row g-2">
            <div class="col-md-3"><label class="form-label">Toplam bütçe (TL)</label><input type="number" name="total_budget" class="form-control" value="{{ $c->total_budget }}"></div>
            <div class="col-md-3"><label class="form-label">Üst limit (TL)</label><input type="number" name="support_max" class="form-control" value="{{ $c->support_max }}"></div>
            <div class="col-md-3"><label class="form-label">Destek oranı (%)</label><input type="number" name="support_rate" class="form-control" value="{{ $c->support_rate }}"></div>
            <div class="col-md-3"><label class="form-label">Başlangıç</label><input type="date" name="start_date" class="form-control" value="{{ $c->start_date ? \Illuminate\Support\Carbon::parse($c->start_date)->format('Y-m-d') : '' }}"></div>
            <div class="col-12"><label class="form-label">Eş finansman şartı</label><input name="cofinance" class="form-control" value="{{ $c->cofinance }}"></div>
            <div class="col-12"><label class="form-label">Belge listesi</label><textarea name="documents" class="form-control" rows="3">{{ $c->documents }}</textarea></div>
        </div>
        <div class="mt-2"><button class="btn btn-outline-primary">Kaydet</button></div>
    </form>
@endhasanyrole @endauth
@endsection
