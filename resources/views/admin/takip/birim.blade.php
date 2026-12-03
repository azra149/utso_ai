@extends('layouts.admin')

@section('title', 'Takip Süreci - UTSO')
@section('header', 'Takip Süreci · Birim / Bölüm Görünümü')

@section('content')
@php
    $durumRozet = [
        'Tamamlandı'   => 'bg-green text-white',
        'Devam Ediyor' => 'bg-blue text-white',
        'Yapılacak'    => 'bg-secondary text-white',
        'Ertelendi'    => 'bg-yellow text-dark',
    ];
@endphp
@include('admin.takip._sekmeler')

<form method="GET" action="{{ route('admin.takip.birim') }}" class="d-flex gap-2 mb-3">
    <select name="proje" class="form-select" onchange="this.form.submit()">
        @foreach($projeler as $p)
            <option value="{{ $p->id }}" @selected($secili && $secili->id === $p->id)>{{ $p->title }}</option>
        @endforeach
    </select>
    <noscript><button class="btn btn-primary">Göster</button></noscript>
</form>

@if(!$secili)
    <div class="alert alert-info">Takip edilecek proje yok.</div>
@else
    <div class="card mb-3">
        <div class="card-body">
            <div class="d-flex justify-content-between flex-wrap gap-2">
                <h3 class="mb-0">{{ $secili->title }}</h3>
                <span class="badge {{ $durum['sinif'] }}">{{ $durum['etiket'] }}</span>
            </div>
            <div class="row mt-3 small">
                <div class="col-md-3"><div class="text-muted">Aşama</div>{{ $secili->stage }}</div>
                <div class="col-md-3"><div class="text-muted">Sorumlu birim</div>{{ $secili->unit ?: '-' }}</div>
                <div class="col-md-3"><div class="text-muted">Sorumlu personel</div>{{ $secili->responsible ?: '-' }}</div>
                <div class="col-md-3"><div class="text-muted">Sonraki rapor</div>{!! \App\Support\KalanGun::rozet($secili->raporTarihi()) ?: '-' !!}</div>
            </div>
            @hasanyrole('super-admin|yonetici|uzman|mali-idari|birim')
                <form method="POST" action="{{ route('admin.takip.proje', $secili->id) }}" class="row g-2 mt-3 align-items-end">
                    @csrf
                    @method('PUT')
                    <div class="col-md-4"><label class="form-label small mb-0">Bir sonraki adım</label><input type="text" name="next_action" class="form-control form-control-sm" value="{{ old('next_action', $secili->next_action) }}"></div>
                    <div class="col-md-3"><label class="form-label small mb-0">Sorumlu birim</label><input type="text" name="unit" class="form-control form-control-sm" value="{{ old('unit', $secili->unit) }}"></div>
                    <div class="col-md-3"><label class="form-label small mb-0">Sonraki rapor tarihi</label><input type="date" name="next_report_date" class="form-control form-control-sm" value="{{ old('next_report_date', $secili->next_report_date ? \Carbon\Carbon::parse($secili->next_report_date)->format('Y-m-d') : '') }}"></div>
                    <div class="col-md-3"><label class="form-label small mb-0">Ara rapor tarihi</label><input type="date" name="interim_report_date" class="form-control form-control-sm" value="{{ old('interim_report_date', $secili->interim_report_date ? \Carbon\Carbon::parse($secili->interim_report_date)->format('Y-m-d') : '') }}"></div>
                    <div class="col-md-3"><label class="form-label small mb-0">Nihai rapor tarihi</label><input type="date" name="final_report_date" class="form-control form-control-sm" value="{{ old('final_report_date', $secili->final_report_date ? \Carbon\Carbon::parse($secili->final_report_date)->format('Y-m-d') : '') }}"></div>
                    <div class="col-md-2"><button class="btn btn-sm btn-primary w-100">Kaydet</button></div>
                </form>
            @else
                <div class="mt-3"><span class="text-muted small">Bir sonraki adım:</span> {{ $secili->next_action ?: '-' }}</div>
            @endhasanyrole
            @if($errors->any())<div class="alert alert-danger mt-3 mb-0 small">{{ $errors->first() }}</div>@endif
            @if(count($durum['nedenler']))
                <div class="alert alert-warning mt-3 mb-0 small">
                    @foreach($durum['nedenler'] as $n)<div>{{ $n }}</div>@endforeach
                </div>
            @endif
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h3 class="card-title">Görev listesi ({{ $gorevler->count() }})</h3></div>
        <div class="table-responsive">
            <table class="table table-vcenter card-table">
                <thead>
                    <tr><th>Görev</th><th>Sorumlu</th><th>Teslim tarihi</th><th>Durum</th><th>Belge</th><th></th></tr>
                </thead>
                <tbody>
                @forelse($gorevler as $g)
                    <tr>
                        <td class="fw-bold">{{ $g->title }}</td>
                        <td>{{ $g->assigned_to }}</td>
                        @hasanyrole('super-admin|yonetici|uzman|mali-idari|birim')
                            <td>
                                <form id="g{{ $g->id }}" method="POST" action="{{ route('admin.takip.gorev', $g->id) }}">@csrf @method('PUT')</form>
                                <input form="g{{ $g->id }}" type="date" name="due_date" class="form-control form-control-sm" value="{{ $g->due_date ? \Carbon\Carbon::parse($g->due_date)->format('Y-m-d') : '' }}">
                                @if($g->due_date && $g->status !== 'Tamamlandı')
                                    <div>{!! \App\Support\KalanGun::rozet($g->due_date) !!}</div>
                                @endif
                            </td>
                            <td>
                                <select form="g{{ $g->id }}" name="status" class="form-select form-select-sm">
                                    @foreach(\App\Models\Task::STATUSES as $st)
                                        <option value="{{ $st }}" @selected($g->status === $st)>{{ $st }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td>
                                <label class="form-check mb-0">
                                    <input form="g{{ $g->id }}" type="checkbox" name="evidence_collected" value="1" class="form-check-input" @checked($g->evidence_collected)>
                                    <span class="form-check-label">{{ $g->evidence_collected ? 'Hazır' : 'Eksik' }}</span>
                                </label>
                            </td>
                            <td><button form="g{{ $g->id }}" class="btn btn-sm btn-primary">Kaydet</button></td>
                        @else
                            <td>
                                {{ $g->due_date ? \Carbon\Carbon::parse($g->due_date)->format('d.m.Y') : '-' }}
                                @if($g->due_date && $g->status !== 'Tamamlandı')
                                    <div>{!! \App\Support\KalanGun::rozet($g->due_date) !!}</div>
                                @endif
                            </td>
                            <td><span class="badge {{ $durumRozet[$g->status] ?? 'bg-secondary text-white' }}">{{ $g->status }}</span></td>
                            <td>
                                @if($g->evidence_collected)
                                    <span class="badge bg-green text-white">Hazır</span>
                                @else
                                    <span class="badge bg-red text-white">Eksik</span>
                                @endif
                            </td>
                            <td></td>
                        @endhasanyrole
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">Bu projede henüz görev yok.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer small text-muted">Burada yapılan güncelleme (görev durumu, teslim tarihi, kanıt) Genel Sekreterlik görünümüne anında yansır. İki ekran aynı kayıtlardan hesaplanır.</div>
    </div>
@endif
@endsection