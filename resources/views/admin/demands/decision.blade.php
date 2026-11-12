@extends('layouts.admin')

@section('title', 'Gate 0: İhtiyaç Kabulü - UTSO')
@section('header', 'Gate 0: İhtiyaç Kabulü')

@section('content')
@php
    $renk = [
        'Beklemede' => 'bg-secondary text-secondary-fg',
        'Kabul'     => 'bg-green text-green-fg',
        'Ret'       => 'bg-red text-red-fg',
        'Revizyon'  => 'bg-yellow text-yellow-fg',
    ][$demand->status] ?? 'bg-secondary text-secondary-fg';
@endphp

@if($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

<div class="card mb-3">
    <div class="card-body">
        <div class="d-flex justify-content-between flex-wrap gap-2">
            <div>
                <h3 class="mb-1">{{ $demand->title }}</h3>
                <div class="text-muted small">Kaynak: {{ $demand->source }} · Sektör: {{ $demand->sector }} · Hedef grup: {{ $demand->target_group }}</div>
            </div>
            <div class="text-end">
                <span class="badge {{ $renk }} fs-4">{{ $demand->status }}</span>
                @if(!is_null($demand->priority_score))
                    <div class="small mt-1">Öncelik puanı: <strong>{{ $demand->priority_score }}/100</strong></div>
                @endif
                @if($demand->decided_by && $demand->decided_at)
                    <div class="text-muted small">{{ $demand->decided_by }} · {{ $demand->decided_at->format('d.m.Y H:i') }}</div>
                @endif
            </div>
        </div>
        <hr>
        <div class="row">
            <div class="col-md-3"><div class="text-muted small">Öncelik</div>{{ $demand->priority }}</div>
            <div class="col-md-3"><div class="text-muted small">Proje potansiyeli</div>{{ is_null($demand->project_potential) ? '—' : $demand->project_potential . '/100' }}</div>
            <div class="col-md-3"><div class="text-muted small">Muhtemel fon</div>{{ $demand->potential_funding_source ?: '—' }}</div>
        </div>
        @if($demand->expected_impact)
            <div class="mt-3"><div class="text-muted small">Beklenen etki</div>{{ $demand->expected_impact }}</div>
        @endif
        @if($demand->description)
            <div class="mt-3"><div class="text-muted small">Açıklama</div>{{ $demand->description }}</div>
        @endif
    </div>
    @if($demand->decision_note)
        <div class="card-footer"><strong>Yönetim notu:</strong> {{ $demand->decision_note }}</div>
    @endif
</div>

<div class="card mb-3">
    <div class="card-header"><h3 class="card-title">Sistemin önerdiği öncelik puanı: {{ $oneri['toplam'] }}/100</h3></div>
    <div class="card-body small text-muted">
        Öncelik seviyesi {{ $oneri['oncelik'] }} + proje potansiyeli {{ $oneri['potansiyel'] }}
        + beklenen etki yazılmış {{ $oneri['etki'] }} + muhtemel fon yazılmış {{ $oneri['fon'] }}.
        Bu yalnızca öneridir, karar yönetimindir.
    </div>
</div>

@hasanyrole('super-admin|yonetici')
<div class="card mb-3">
    <div class="card-header"><h3 class="card-title">Yönetim kararı</h3></div>
    <form method="POST" action="{{ route('admin.demands.decide', $demand->id) }}">
        @csrf
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Karar</label>
                    <select name="karar" class="form-select" required>
                        @foreach(['Kabul', 'Ret', 'Revizyon'] as $k)
                            <option value="{{ $k }}" {{ old('karar', $demand->status) === $k ? 'selected' : '' }}>{{ $k }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Öncelik puanı (0-100)</label>
                    <input type="number" name="priority_score" min="0" max="100" class="form-control" required
                           value="{{ old('priority_score', $demand->priority_score ?? $oneri['toplam']) }}">
                </div>
                <div class="col-12">
                    <label class="form-label">Gerekçe / not (ret ve revizyonda zorunlu)</label>
                    <textarea name="decision_note" rows="2" class="form-control">{{ old('decision_note') }}</textarea>
                </div>
            </div>
        </div>
        <div class="card-footer text-end"><button type="submit" class="btn btn-primary">Kararı kaydet</button></div>
    </form>
</div>
@endhasanyrole

@if($demand->status === 'Kabul')
<div class="card mb-3">
    <div class="card-header"><h3 class="card-title">Proje fikrine geçiş</h3></div>
    <div class="card-body">
        @foreach($degerlendirmeler as $d)
            <div class="mb-2">
                <a href="{{ route('admin.evaluations.edit', $d->id) }}">{{ $d->project_title }}</a>
                <span class="text-muted small">· Karar: {{ $d->decision }} · Puan: {{ $d->score }}</span>
            </div>
        @endforeach
        @hasanyrole('super-admin|yonetici|uzman')
            <a href="{{ route('admin.evaluations.index', ['ihtiyac' => $demand->id]) }}" class="btn btn-success">Ön değerlendirmeye aktar</a>
        @endhasanyrole
    </div>
</div>
@endif

<a href="{{ route('admin.demands.index') }}" class="btn btn-outline-secondary">← İhtiyaç havuzuna dön</a>
@endsection