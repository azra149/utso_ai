@extends('layouts.report')

@section('title', 'Finansal Rapor')

@section('actions')
    <a href="{{ route('admin.reports.financial', [$project->id, 'indir' => 'excel']) }}" class="btn btn-outline-success">Excel olarak indir</a>
    <a href="{{ route('admin.reports.export.finansal', [$project->id, 'format' => 'pdf']) }}" class="btn btn-outline-danger">PDF indir</a>
    <a href="{{ route('admin.reports.export.finansal', [$project->id, 'format' => 'xlsx']) }}" class="btn btn-outline-success">Excel (.xlsx) indir</a>
@endsection

@section('content')
@php
    $sembol = \App\Models\Project::CURRENCIES[$project->currency] ?? $project->currency;
    $para = fn ($v) => number_format((float) $v, 2, ',', '.') . ' ' . $sembol;
    $butce = (float) $project->budget;
    $oran = $planli > 0 ? (int) round($harcanan / $planli * 100) : null;
    $partnerToplam = (float) $partnerler->sum('budget_share');
@endphp

<h1>Finansal Rapor</h1>
<div class="fs-3">{{ $project->title }}</div>
<div class="text-muted">Program: {{ $project->program }} · Aşama: {{ $project->stage }} · Para birimi: {{ $project->currency }}</div>

<div class="ozet">
    <div><div class="sayi">{{ $para($butce) }}</div><div class="text-muted small">Proje bütçesi</div></div>
    <div><div class="sayi">{{ $para($planli) }}</div><div class="text-muted small">Planlanan (faaliyetler)</div></div>
    <div><div class="sayi">{{ $para($harcanan) }}</div><div class="text-muted small">Harcanan</div></div>
    <div><div class="sayi">{{ $oran !== null ? '%' . $oran : '-' }}</div><div class="text-muted small">Bütçe gerçekleşmesi</div></div>
    <div><div class="sayi">{{ $para($planli - $harcanan) }}</div><div class="text-muted small">Kalan (planlanan - harcanan)</div></div>
</div>

<h2>1. Bütçe gerçekleşmesi (faaliyet bazında)</h2>
@if($tasks->isEmpty())
    <p class="text-muted">Bu projeye henüz faaliyet ve bütçe girilmemiş.</p>
@else
    <table class="table table-sm table-bordered">
        <thead><tr><th>Faaliyet</th><th>Durum</th><th class="text-end">Planlanan</th><th class="text-end">Harcanan</th><th class="text-end">Sapma</th><th class="text-end">Gerçekleşme</th></tr></thead>
        <tbody>
            @foreach($tasks as $t)
                @php $p = (float) $t->planned_budget; $h = (float) $t->actual_spent; @endphp
                <tr>
                    <td>{{ $t->title }}</td>
                    <td>{{ $t->status }}</td>
                    <td class="text-end">{{ $para($p) }}</td>
                    <td class="text-end">{{ $para($h) }}</td>
                    <td class="text-end {{ $h > $p && $p > 0 ? 'text-danger' : '' }}">{{ $para($h - $p) }}</td>
                    <td class="text-end">{{ $p > 0 ? '%' . round($h / $p * 100) : '-' }}</td>
                </tr>
            @endforeach
            <tr class="fw-bold">
                <td colspan="2">TOPLAM</td>
                <td class="text-end">{{ $para($planli) }}</td>
                <td class="text-end">{{ $para($harcanan) }}</td>
                <td class="text-end">{{ $para($harcanan - $planli) }}</td>
                <td class="text-end">{{ $oran !== null ? '%' . $oran : '-' }}</td>
            </tr>
        </tbody>
    </table>
    @if($butce > 0 && $planli > $butce)
        <div class="alert alert-warning">Dikkat: faaliyet bütçeleri toplamı ({{ $para($planli) }}) proje bütçesini ({{ $para($butce) }}) aşıyor.</div>
    @endif
@endif

<h2>2. Partner bütçe payları</h2>
@if($partnerler->isEmpty())
    <p class="text-muted">Bu projede kayıtlı partner yok.</p>
@else
    <table class="table table-sm table-bordered">
        <thead><tr><th>Partner</th><th>Rol</th><th>Durum</th><th class="text-end">Bütçe payı</th></tr></thead>
        <tbody>
            @foreach($partnerler as $pp)
                <tr>
                    <td>{{ optional($pp->partner)->name }}</td>
                    <td>{{ $pp->role }}</td>
                    <td>{{ $pp->status }}</td>
                    <td class="text-end">{{ $pp->budget_share !== null ? $para($pp->budget_share) : '-' }}</td>
                </tr>
            @endforeach
            <tr class="fw-bold"><td colspan="3">TOPLAM</td><td class="text-end">{{ $para($partnerToplam) }}</td></tr>
        </tbody>
    </table>
@endif

<h2>3. Faturalar ve ödemeler</h2>
@if($odemeler->isEmpty())
    <p class="text-muted">Bu projede henüz fatura / ödeme kaydı yok.</p>
@else
    @php
        $odenen = (float) $odemeler->where('status', 'Ödendi')->sum('amount');
        $bekleyen = (float) $odemeler->where('status', '!=', 'Ödendi')->sum('amount');
        $gruplar = $odemeler->where('status', 'Ödendi')->groupBy(
            fn ($o) => optional(optional(optional($o->item)->projectPartner)->partner)->name ?: 'TSO (proje sahibi)'
        );
    @endphp
    <table class="table table-sm table-bordered">
        <thead>
            <tr><th>Fatura tarihi</th><th>Satıcı</th><th>Fatura no</th><th>Bütçe kalemi</th><th>Harcayan</th><th>Durum</th><th class="text-end">Tutar</th></tr>
        </thead>
        <tbody>
            @foreach($odemeler as $o)
                <tr>
                    <td>{{ $o->invoice_date ? $o->invoice_date->format('d.m.Y') : '-' }}</td>
                    <td>{{ $o->vendor }}</td>
                    <td>{{ $o->invoice_no ?: '-' }}</td>
                    <td>{{ optional($o->item)->description }}</td>
                    <td>{{ optional(optional(optional($o->item)->projectPartner)->partner)->name ?: 'TSO' }}</td>
                    <td>{{ $o->status }}</td>
                    <td class="text-end">{{ $para($o->amount) }}</td>
                </tr>
            @endforeach
            <tr class="fw-bold"><td colspan="6">Ödenen toplam</td><td class="text-end">{{ $para($odenen) }}</td></tr>
            <tr class="fw-bold"><td colspan="6">Bekleyen toplam</td><td class="text-end">{{ $para($bekleyen) }}</td></tr>
        </tbody>
    </table>

    <h2>4. Partner bazlı gerçekleşen harcamalar</h2>
    <table class="table table-sm table-bordered">
        <thead><tr><th>Harcayan</th><th class="text-end">Ödenen tutar</th></tr></thead>
        <tbody>
            @foreach($gruplar as $ad => $liste)
                <tr><td>{{ $ad }}</td><td class="text-end">{{ $para($liste->sum('amount')) }}</td></tr>
            @endforeach
        </tbody>
    </table>
@endif
@endsection