@extends('layouts.admin')

@section('title', $t['baslik'] . ' - UTSO')
@section('header', 'Kapı ' . $t['no'] . ': ' . $t['baslik'])

@section('content')
@php
    $renk = [
        'Taslak'           => 'bg-secondary text-secondary-fg',
        'Onay Bekliyor'    => 'bg-yellow text-yellow-fg',
        'Onaylandı'        => 'bg-green text-green-fg',
        'Düzeltme Gerekli' => 'bg-red text-red-fg',
    ][$durum] ?? 'bg-secondary text-secondary-fg';

    $bitti = collect($t['maddeler'])->keys()->filter(function ($m) use ($t, $items) {
        return $t['tip'] === 'liste'
            ? ! empty($items[$m]['tamam'])
            : filled(trim((string) ($items[$m]['not'] ?? '')));
    })->count();
    $toplam = count($t['maddeler']);
@endphp

@if($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

<div class="card mb-3">
    <div class="card-body d-flex justify-content-between flex-wrap gap-2 align-items-center">
        <div>
            <h3 class="mb-1">{{ $project->title }}</h3>
            <div class="text-muted">{{ $t['soru'] }}</div>
            <div class="mt-2 d-flex gap-2">
                <a href="{{ route('admin.projects.gates', $project->id) }}" class="btn btn-sm btn-outline-primary">Tüm kapılar</a>
                <a href="{{ route('admin.projects.index') }}" class="btn btn-sm btn-outline-secondary">Projeler</a>
            </div>
        </div>
        <div class="text-end">
            <span class="badge {{ $renk }} fs-4">{{ $durum }}</span>
            <div class="text-muted small mt-1">Tamamlanan madde: {{ $bitti }}/{{ $toplam }}</div>
            @if($kayit && $kayit->approved_by && $kayit->approved_at)
                <div class="text-muted small">Onaylayan: {{ $kayit->approved_by }} · {{ $kayit->approved_at->format('d.m.Y H:i') }}</div>
            @endif
        </div>
    </div>
    @if($kayit && $kayit->note)
        <div class="card-footer"><strong>Yönetim notu:</strong> {{ $kayit->note }}</div>
    @endif
</div>

@if($onKosul)
    <div class="alert alert-warning">⚠ {{ $onKosul }} Listeyi doldurabilirsiniz, ancak onaya gönderemezsiniz.</div>
@endif
@if($gate === 'kapanis')
    @php($kUyari = \App\Support\Gates::kapanisUyarilari($project))
    @if(count($kUyari))
        <div class="alert alert-warning">
            <strong>Kapanış öncesi sistem kontrolü: {{ count($kUyari) }} uyarı</strong>
            <ul class="mb-0 mt-1">
                @foreach($kUyari as $u)
                    <li>{{ $u }}</li>
                @endforeach
            </ul>
        </div>
    @else
        <div class="alert alert-success">Kapanış öncesi sistem kontrolü: açık kalan bir yükümlülük görünmüyor.</div>
    @endif
@endif
<form method="POST" action="{{ route('admin.projects.gate.update', [$project->id, $gate]) }}">
    @csrf
    @method('PUT')
    <div class="card mb-3">
        <div class="card-header"><h3 class="card-title">Kontrol listesi</h3></div>

        @if(!$duzenlenebilir)
            <div class="card-body pb-0">
                <div class="alert alert-info mb-0">Bu kapı şu an düzenlemeye kapalı (onay bekliyor, onaylandı veya düzenleme yetkiniz yok).</div>
            </div>
        @endif

        <div class="list-group list-group-flush">
            @foreach($t['maddeler'] as $anahtar => $ad)
                <div class="list-group-item">
                    @if($t['tip'] === 'liste')
                        <label class="d-flex gap-2 align-items-start mb-1">
                            <input type="checkbox" class="form-check-input mt-1" name="items[{{ $anahtar }}][tamam]" value="1"
                                {{ !empty($items[$anahtar]['tamam']) ? 'checked' : '' }} {{ $duzenlenebilir ? '' : 'disabled' }}>
                            <span><strong>{{ $loop->iteration }}.</strong> {{ $ad }}</span>
                        </label>
                        @if(!empty($ipuclari[$anahtar]))
                            <div class="text-muted small ms-4 mb-1">Sistem: {{ $ipuclari[$anahtar] }}</div>
                        @endif
                        <input type="text" class="form-control form-control-sm ms-4" style="max-width:95%;" placeholder="Not (isteğe bağlı)"
                            name="items[{{ $anahtar }}][not]" value="{{ $items[$anahtar]['not'] ?? '' }}" {{ $duzenlenebilir ? '' : 'disabled' }}>
                    @else
                        <label class="form-label"><strong>{{ $loop->iteration }}.</strong> {{ $ad }} <span class="text-danger">*</span></label>
                        <textarea class="form-control" rows="2" name="items[{{ $anahtar }}][not]" {{ $duzenlenebilir ? '' : 'disabled' }}>{{ $items[$anahtar]['not'] ?? '' }}</textarea>
                    @endif
                </div>
            @endforeach
        </div>

        @if($duzenlenebilir)
            <div class="card-footer text-end">
                <button type="submit" name="aksiyon" value="kaydet" class="btn btn-outline-primary">Kaydet</button>
                <button type="submit" name="aksiyon" value="gonder" class="btn btn-primary">Kaydet ve onaya gönder</button>
            </div>
        @endif
    </div>
</form>

@hasanyrole('super-admin|yonetici')
    @if($kayit && in_array($kayit->status, ['Onay Bekliyor', 'Onaylandı'], true))
        <div class="card mb-3">
            <div class="card-header"><h3 class="card-title">Yönetim kararı (Kapı {{ $t['no'] }})</h3></div>
            <form method="POST" action="{{ route('admin.projects.gate.decide', [$project->id, $gate]) }}">
                @csrf
                <div class="card-body">
                    <label class="form-label">Not (düzeltme isteğinde zorunlu)</label>
                    <textarea name="note" rows="2" class="form-control"></textarea>
                </div>
                <div class="card-footer text-end">
                    <button type="submit" name="karar" value="duzeltme" class="btn btn-outline-danger">Düzeltme iste</button>
                    @if($kayit->status === 'Onay Bekliyor')
                        <button type="submit" name="karar" value="onayla" class="btn btn-success">{{ $t['onay'] }}: Onayla</button>
                    @endif
                </div>
            </form>
        </div>
    @endif
@endhasanyrole
@endsection