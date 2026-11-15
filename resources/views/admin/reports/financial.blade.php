@extends('layouts.report')

@section('title', 'Finansal Rapor')

@section('actions')
    <a href="{{ route('admin.reports.financial', [$project->id, 'indir' => 'excel']) }}" class="btn btn-outline-success">Excel olarak indir</a>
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

<h2>3. Faturalar, ödemeler ve partner harcamaları</h2>
<p class="text-muted">
    Fatura, ödeme ve partner bazlı gerçek harcama kayıtları sistemde henüz tutulmuyor; bu bölüm Finans kayıtları modülü eklenince dolacaktır.
    Şu an yalnızca faaliyet bazlı planlanan ve harcanan tutarlar ile partner bütçe payları raporlanabilmektedir.
</p>
@endsection