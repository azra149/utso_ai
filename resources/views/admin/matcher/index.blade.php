@extends('layouts.admin')

@section('title', 'Çağrı Eşleştirici - UTSO')
@section('header', 'Çağrı Eşleştirici: Probleminize uygun çağrıyı bulun')

@section('content')

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif
@if($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif
@if($toplam == 0)
    <div class="alert alert-warning">Henüz çağrı verisi yok. Çağrı Radarı sayfasındaki <strong>Çağrıları güncelle</strong> düğmesine basarak verileri hazırlayın.</div>
@endif

<div class="card mb-3">
    <div class="card-body">
        <form method="POST" action="{{ route('admin.matcher.match') }}">
            @csrf
            <label class="form-label">Problemi veya ihtiyacı yazın</label>
            <textarea name="problem" rows="5" class="form-control"
                      placeholder="Örn: Fabrikamızda enerji maliyetleri çok yüksek, üretim hatlarımızı dijitalleştirmek ve Ar-Ge desteği almak istiyoruz.">{{ old('problem', $problem) }}</textarea>
            <div class="mt-3 d-flex gap-3 align-items-center">
                <button type="submit" class="btn btn-primary">Eşleştir</button>
                <span class="text-muted small">{{ $toplam }} çağrı taranıyor</span>
            </div>
        </form>
    </div>
</div>

@if($uyari)
    <div class="alert alert-warning">{{ $uyari }}</div>
@endif

@if(!is_null($sonuclar))
    @if(count($sonuclar) === 0)
        <div class="alert alert-info">Bulunamadı. Bu problemle eşleşen açık bir çağrı yok. Problemi farklı kelimelerle yazıp tekrar deneyebilirsiniz.</div>
    @else
        <div class="alert alert-secondary small">
            Bu sonuçlar yapay zeka önerisidir. Başvurmadan önce resmi çağrı sayfasındaki koşulları mutlaka kontrol edin.
        </div>
        <div class="row row-cards">
            @foreach($sonuclar as $s)
                @php $c = $s['call']; @endphp
                <div class="col-12">
                    <div class="card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start gap-3">
                                <div>
                                    <span class="badge bg-blue-lt mb-1">{{ $c->source }}</span>
                                    <h3 class="card-title mb-1">{{ $c->title }}</h3>
                                    <div class="text-muted small">
                                        Son başvuru:
                                        {{ $c->deadline ? \Carbon\Carbon::parse($c->deadline)->format('d.m.Y') : 'Belirtilmemiş' }}
                                        @if($c->support_amount) · Destek: {{ \Illuminate\Support\Str::limit($c->support_amount, 100) }} @endif
                                    </div>
                                </div>
                                @if(!is_null($s['puan']))
                                    <span class="badge bg-green-lt fs-3">%{{ $s['puan'] }}</span>
                                @endif
                            </div>
                            <p class="mt-3 mb-2"><strong>Neden uygun:</strong> {{ $s['gerekce'] }}</p>
                            <div class="d-flex gap-2">
                                <a href="{{ $c->url }}" target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm">Resmi sayfa</a>
                                @hasanyrole('super-admin|yonetici|uzman')
                                    @if(!$c->funding_call_id && $c->deadline)
                                        <form method="POST" action="{{ route('admin.radar.transfer', $c) }}">
                                            @csrf
                                            <button class="btn btn-success btn-sm">Fon & Çağrı havuzuna aktar</button>
                                        </form>
                                    @elseif($c->funding_call_id)
                                        <span class="badge bg-secondary-lt align-self-center">Havuzda</span>
                                    @endif
                                @endhasanyrole
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
@endif

@endsection