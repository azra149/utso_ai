@extends('layouts.report')

@section('title', 'Teknik Rapor')

@section('actions')
    <a href="{{ route('admin.reports.technical', [$project->id, 'indir' => 'excel']) }}" class="btn btn-outline-success">Excel olarak indir</a>
    <a href="{{ route('admin.reports.export.teknik', [$project->id, 'format' => 'pdf']) }}" class="btn btn-outline-danger">PDF indir</a>
    <a href="{{ route('admin.reports.export.teknik', [$project->id, 'format' => 'xlsx']) }}" class="btn btn-outline-success">Excel (.xlsx) indir</a>
@endsection

@section('content')
@php
    $tarih = fn ($v) => $v ? \Illuminate\Support\Carbon::parse($v)->format('d.m.Y') : '-';
    $dolu = collect(array_keys($klasorler))->filter(fn ($kod) => ($belgeSayilari[$kod] ?? 0) > 0)->count();
@endphp

<h1>Teknik Rapor</h1>
<div class="fs-3">{{ $project->title }}</div>
<div class="text-muted">
    Program: {{ $project->program }} · Aşama: {{ $project->stage }} · Yönetici: {{ $project->manager }}
    @if($project->start_date) · {{ $tarih($project->start_date) }} - {{ $tarih($project->end_date) }} @endif
</div>

<div class="ozet">
    <div><div class="sayi">{{ $ilerleme !== null ? '%' . $ilerleme : '-' }}</div><div class="text-muted small">Genel ilerleme</div></div>
    <div><div class="sayi">{{ $tasks->count() }}</div><div class="text-muted small">Faaliyet</div></div>
    <div><div class="sayi">{{ $tasks->where('status', 'Tamamlandı')->count() }}</div><div class="text-muted small">Tamamlanan</div></div>
    <div><div class="sayi">{{ $ciktilar->count() }}</div><div class="text-muted small">Çıktı (deliverable)</div></div>
    <div><div class="sayi">{{ $gostergeOrt !== null ? '%' . $gostergeOrt : '-' }}</div><div class="text-muted small">Gösterge gerçekleşmesi</div></div>
</div>

<h2>1. Faaliyetler</h2>
@if($tasks->isEmpty())
    <p class="text-muted">Bu projeye henüz faaliyet girilmemiş.</p>
@else
    <table class="table table-sm table-bordered">
        <thead><tr><th>Faaliyet</th><th>Sorumlu</th><th>Başlangıç</th><th>Bitiş</th><th>Durum</th><th>İlerleme</th></tr></thead>
        <tbody>
            @foreach($tasks as $t)
                <tr>
                    <td>{{ $t->title }}</td>
                    <td>{{ $t->assigned_to }}</td>
                    <td>{{ $tarih($t->start_date) }}</td>
                    <td>{{ $tarih($t->due_date) }}@if($t->isOverdue()) <span class="text-danger">(gecikmiş)</span>@endif</td>
                    <td>{{ $t->status }}</td>
                    <td>%{{ $t->progress }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif

<h2>2. Çıktılar (Deliverables)</h2>
@if($ciktilar->isEmpty())
    <p class="text-muted">Faaliyetlere bağlı çıktı girilmemiş.</p>
@else
    <table class="table table-sm table-bordered">
        <thead><tr><th>Çıktı</th><th>Faaliyet</th><th>Durum</th></tr></thead>
        <tbody>
            @foreach($ciktilar as $t)
                <tr><td>{{ $t->deliverable }}</td><td>{{ $t->title }}</td><td>{{ $t->deliverable_status }}</td></tr>
            @endforeach
        </tbody>
    </table>
@endif

<h2>3. Göstergeler</h2>
@if($gostergeler->isEmpty())
    <p class="text-muted">Gösterge girilmemiş.</p>
@else
    <table class="table table-sm table-bordered">
        <thead><tr><th>Gösterge</th><th>Faaliyet</th><th>Hedef</th><th>Gerçekleşen</th><th>Gerçekleşme</th></tr></thead>
        <tbody>
            @foreach($gostergeler as $t)
                <tr>
                    <td>{{ $t->indicator }}</td>
                    <td>{{ $t->title }}</td>
                    <td>{{ $t->indicator_target }}</td>
                    <td>{{ $t->indicator_actual }}</td>
                    <td>{{ $t->indicator_percent !== null ? '%' . $t->indicator_percent : '-' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif

<h2>4. Sonuçlar</h2>
<p><strong>Karar kapıları</strong></p>
<table class="table table-sm table-bordered">
    <thead><tr><th>Kapı</th><th>Durum</th><th>Onaylayan</th><th>Tarih</th></tr></thead>
    <tbody>
        <tr>
            <td>Gate 2 – Proje tasarımı</td>
            <td>{{ $project->design_status ?: 'Başlamadı' }}</td>
            <td>{{ $project->design_approved_by ?: '-' }}</td>
            <td>{{ $tarih($project->design_approved_at) }}</td>
        </tr>
        @foreach(\App\Support\Gates::TANIM as $anahtar => $tanim)
            @php $g = $gates->get($anahtar); @endphp
            <tr>
                <td>Gate {{ $tanim['no'] }} – {{ $tanim['baslik'] }}</td>
                <td>{{ $g ? $g->status : 'Başlamadı' }}</td>
                <td>{{ $g && $g->approved_by ? $g->approved_by : '-' }}</td>
                <td>{{ $g && $g->approved_at ? $g->approved_at->format('d.m.Y') : '-' }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
<p><strong>Standart proje dosyası:</strong> {{ $dolu }} / {{ count($klasorler) }} klasörde belge var.</p>
@endsection