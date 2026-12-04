@extends('layouts.report')

@section('title', 'Yönetim Raporu')

@section('actions')
    <a href="{{ route('admin.reports.export.yonetim', ['format' => 'pdf']) }}" class="btn btn-outline-danger">PDF indir</a>
    <a href="{{ route('admin.reports.export.yonetim', ['format' => 'xlsx']) }}" class="btn btn-outline-success">Excel (.xlsx) indir</a>
@endsection

@section('content')
@php
    $para = fn ($v) => number_format((float) $v, 0, ',', '.');
    $tarih = fn ($v) => $v ? \Illuminate\Support\Carbon::parse($v)->format('d.m.Y') : '-';
@endphp

<h1>Yönetim Raporu</h1>
<div class="text-muted">UTSO Proje Departmanı · {{ now()->format('d.m.Y') }}</div>

<div class="ozet">
    <div><div class="sayi">{{ $asamalar->sum() }}</div><div class="text-muted small">Toplam proje</div></div>
    <div><div class="sayi">{{ $ilerleme->count() }}</div><div class="text-muted small">Yürüyen proje</div></div>
    <div><div class="sayi">{{ $genelIlerleme !== null ? '%' . $genelIlerleme : '-' }}</div><div class="text-muted small">Genel ilerleme</div></div>
    <div><div class="sayi">{{ $gecikenler->count() }}</div><div class="text-muted small">Geciken faaliyet</div></div>
    <div><div class="sayi">{{ $riskler->count() }}</div><div class="text-muted small">Kritik / yüksek risk</div></div>
    <div><div class="sayi">{{ $kararlar->count() }}</div><div class="text-muted small">Karar bekleyen konu</div></div>
</div>

<h2>1. Genel ilerleme</h2>
<p>
    @foreach($asamalar as $asama => $adet)
        <span class="badge bg-blue-lt me-1">{{ $asama }}: {{ $adet }}</span>
    @endforeach
</p>
@if($ilerleme->isEmpty())
    <p class="text-muted">Kabul, Sözleşme veya Uygulama aşamasında proje yok.</p>
@else
    <table class="table table-sm table-bordered">
        <thead>
            <tr><th>Proje</th><th>Aşama</th><th>Faaliyet</th><th>Tamamlanan</th><th>İlerleme</th><th>Geciken</th><th>Planlanan</th><th>Harcanan</th></tr>
        </thead>
        <tbody>
            @foreach($ilerleme as $s)
                <tr>
                    <td>{{ $s['proje']->title }}</td>
                    <td>{{ $s['proje']->stage }}</td>
                    <td>{{ $s['faaliyet'] }}</td>
                    <td>{{ $s['tamam'] }}</td>
                    <td>{{ $s['ilerleme'] !== null ? '%' . $s['ilerleme'] : '-' }}</td>
                    <td>{{ $s['geciken'] }}</td>
                    <td>{{ $para($s['planli']) }}</td>
                    <td>{{ $para($s['harcanan']) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif

<h2>2. Kritik riskler</h2>
@if($riskler->isEmpty())
    <p class="text-muted">Açık kritik veya yüksek seviyeli risk yok.</p>
@else
    <table class="table table-sm table-bordered">
        <thead><tr><th>Proje</th><th>Risk</th><th>Seviye</th><th>Puan</th><th>Durum</th><th>Önlem</th></tr></thead>
        <tbody>
            @foreach($riskler as $r)
                <tr>
                    <td>{{ optional($r->project)->title }}</td>
                    <td>{{ $r->title }}</td>
                    <td>{{ $r->level }}</td>
                    <td>{{ $r->score }}</td>
                    <td>{{ $r->status }}</td>
                    <td>{{ $r->preventive_action }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif

<h2>3. Gecikmeler</h2>
@if($gecikenler->isEmpty())
    <p class="text-muted">Geciken faaliyet yok.</p>
@else
    <table class="table table-sm table-bordered">
        <thead><tr><th>Proje</th><th>Faaliyet</th><th>Sorumlu</th><th>Bitiş</th><th>Gecikme</th><th>İlerleme</th></tr></thead>
        <tbody>
            @foreach($gecikenler as $t)
                <tr>
                    <td>{{ optional($t->project)->title }}</td>
                    <td>{{ $t->title }}</td>
                    <td>{{ $t->assigned_to }}</td>
                    <td>{{ $tarih($t->due_date) }}</td>
                    <td>{{ (int) \Illuminate\Support\Carbon::parse($t->due_date)->diffInDays(now()) }} gün</td>
                    <td>%{{ $t->progress }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif

<h2>4. Bütçe sapmaları</h2>
@if(empty($sapmalar))
    <p class="text-muted">Bütçe sapması tespit edilmedi.</p>
@else
    <table class="table table-sm table-bordered">
        <thead><tr><th>Proje</th><th>Sapma türü</th><th>Tutar</th><th>Karşılaştırılan</th></tr></thead>
        <tbody>
            @foreach($sapmalar as $s)
                <tr>
                    <td>{{ $s['proje']->title }}</td>
                    <td>{{ $s['tur'] }}</td>
                    <td>{{ $para($s['a']) }}</td>
                    <td>{{ $para($s['b']) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif

<h2>5. Partner sorunları</h2>
@if($partnerSorunlari->isEmpty())
    <p class="text-muted">Yürüyen projelerde partner sorunu yok.</p>
@else
    <table class="table table-sm table-bordered">
        <thead><tr><th>Proje</th><th>Partner</th><th>Rol</th><th>Durum</th><th>Belgeler</th><th>Not</th></tr></thead>
        <tbody>
            @foreach($partnerSorunlari as $ps)
                <tr>
                    <td>{{ optional($ps->project)->title }}</td>
                    <td>{{ optional($ps->partner)->name }}</td>
                    <td>{{ $ps->role }}</td>
                    <td>{{ $ps->status }}</td>
                    <td>{{ $ps->documents_status }}</td>
                    <td>{{ $ps->note }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif

<h2>6. Karar alınması gereken konular</h2>
@if($kararlar->isEmpty())
    <p class="text-muted">Karar bekleyen konu yok.</p>
@else
    <table class="table table-sm table-bordered">
        <thead><tr><th>Konu türü</th><th>Ne için</th></tr></thead>
        <tbody>
            @foreach($kararlar as $k)
                <tr><td>{{ $k['tur'] }}</td><td>{{ $k['konu'] }}</td></tr>
            @endforeach
        </tbody>
    </table>
@endif

<h2>7. Önümüzdeki 30 günde sona erecek çağrılar</h2>
@if($yaklasanRadar->isEmpty() && $yaklasanFon->isEmpty())
    <p class="text-muted">Önümüzdeki 30 günde son başvurusu olan çağrı yok.</p>
@else
    <table class="table table-sm table-bordered">
        <thead><tr><th>Son başvuru</th><th>Çağrı</th><th>Kaynak</th></tr></thead>
        <tbody>
            @foreach($yaklasanFon as $f)
                <tr><td>{{ $tarih($f->deadline) }}</td><td>{{ $f->title }}</td><td>Fon havuzu</td></tr>
            @endforeach
            @foreach($yaklasanRadar as $c)
                <tr><td>{{ $tarih($c->deadline) }}</td><td>{{ $c->title }}</td><td>{{ $c->source }}</td></tr>
            @endforeach
        </tbody>
    </table>
@endif

<h2>8. Süresi dolmuş veya 30 gün içinde dolacak sözleşmeler</h2>
@if($sozlesmeler->isEmpty())
    <p class="text-muted">Süresi yaklaşan sözleşme yok.</p>
@else
    <table class="table table-sm table-bordered">
        <thead><tr><th>Bitiş</th><th>Proje</th><th>Sözleşme</th><th>Durum</th></tr></thead>
        <tbody>
            @foreach($sozlesmeler as $s)
                <tr>
                    <td>{{ $tarih($s->end_date) }} {!! \App\Support\KalanGun::rozet($s->end_date) !!}</td>
                    <td>{{ optional($s->project)->title }}</td>
                    <td>{{ $s->kind }}{{ $s->reference_no ? ' · ' . $s->reference_no : '' }}</td>
                    <td>{{ $s->status }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif

<h2>9. Kurumsal hizmete dönüşüm (Hafıza Kartları)</h2>
@if($hizmetler->isEmpty())
    <p class="text-muted">Planlanan veya başlayan kurumsal hizmet kaydı yok.</p>
@else
    <table class="table table-sm table-bordered">
        <thead><tr><th>Proje</th><th>Hizmet</th><th>Durum</th><th>Başlangıç</th></tr></thead>
        <tbody>
            @foreach($hizmetler as $h)
                <tr>
                    <td>{{ optional($h->project)->title }}</td>
                    <td>{{ $h->service_name ?: '-' }}</td>
                    <td>{{ $h->service_status }}</td>
                    <td>{{ $h->service_start ? $h->service_start->format('d.m.Y') : '-' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif
@endsection