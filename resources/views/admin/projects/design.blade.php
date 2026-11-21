@extends('layouts.admin')

@section('title', 'Proje Tasarımı - UTSO')
@section('header', 'Proje Tasarımı (Kapı 2)')

@section('content')
@php
    $renk = [
        'Taslak'           => 'bg-secondary text-secondary-fg',
        'Onay Bekliyor'    => 'bg-yellow text-yellow-fg',
        'Onaylandı'        => 'bg-green text-green-fg',
        'Düzeltme Gerekli' => 'bg-red text-red-fg',
    ][$project->design_status] ?? 'bg-secondary text-secondary-fg';

    $zorunluEksik = collect($kontroller)->where('zorunlu', true)->where('tamam', false)->count();

    $ipucu = [
        'problem'             => 'Çözülmesi gereken sorun nedir? Mevcut durum ve kanıtlar.',
        'need'                => 'Bu sorun nedeniyle neye ihtiyaç var?',
        'general_objective'   => 'Projenin uzun vadeli, tek cümlelik genel amacı.',
        'specific_objectives' => 'Ölçülebilir özel amaçlar (madde madde).',
        'target_group'        => 'Kimler yararlanacak? Sayı ve özellikleri.',
        'expected_outputs'    => 'Somut çıktılar (rapor, eğitim, platform vb.).',
        'expected_results'    => 'Çıktılardan beklenen kısa/orta vadeli sonuçlar.',
        'indicators'          => 'Hedef ve ölçüm yöntemiyle göstergeler.',
        'expected_impact'     => 'Uzun vadeli etki: üyelere ve TSO\'ya katkı.',
    ];
@endphp

@if($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

<div class="card mb-3">
    <div class="card-body d-flex justify-content-between flex-wrap gap-2 align-items-center">
        <div>
            <h3 class="mb-1">{{ $project->title }}</h3>
            <div class="text-muted small">
                {{ $project->program }} · Yönetici: {{ $project->manager }} · Aşama: {{ $project->stage }}
            </div>
            <div class="mt-2 d-flex gap-2">
                <a href="{{ route('admin.projects.edit', $project->id) }}" class="btn btn-sm btn-outline-primary">Proje bilgileri</a>
                <a href="{{ route('admin.tasks.index') }}" class="btn btn-sm btn-outline-primary">Faaliyetler</a>
                                <a href="{{ route('admin.projects.assistant', $project->id) }}" class="btn btn-sm btn-outline-primary">🤖 AI Asistan</a>
            </div>
        </div>
        <div class="text-end">
            <span class="badge {{ $renk }} fs-4">{{ $project->design_status }}</span>
            @if($project->design_approved_by && $project->design_approved_at)
                <div class="text-muted small mt-1">
                    Onaylayan: {{ $project->design_approved_by }} · {{ $project->design_approved_at->format('d.m.Y H:i') }}
                </div>
            @endif
        </div>
    </div>
    @if($project->design_note)
        <div class="card-footer"><strong>Yönetim notu:</strong> {{ $project->design_note }}</div>
    @endif
</div>

<div class="card mb-3">
    <div class="card-header"><h3 class="card-title">Kapı 2 ön kontrolü</h3></div>
    <div class="list-group list-group-flush">
        @foreach($kontroller as $k)
            <div class="list-group-item d-flex justify-content-between align-items-center">
                <span>{{ $k['ad'] }}</span>
                @if($k['tamam'])
                    <span class="badge bg-green-lt">✔ Tamam</span>
                @elseif($k['zorunlu'])
                    <span class="badge bg-red-lt">✗ Eksik (zorunlu)</span>
                @else
                    <span class="badge bg-orange-lt">⚠ Önerilir</span>
                @endif
            </div>
        @endforeach
    </div>
</div>
@hasanyrole('super-admin|yonetici|uzman')
<div class="card mb-3">
    <div class="card-header"><h3 class="card-title">🤖 Yapay zekâ yardımcısı (sadece öneri, karar sizindir)</h3></div>
    <div class="card-body">
        <div class="d-flex gap-2 mb-3">
            <form method="POST" action="{{ route('admin.projects.design.ai', [$project->id, 'gelistirme']) }}">
                @csrf
                <button type="submit" class="btn btn-outline-primary">Taslak önerisi al</button>
            </form>
            <form method="POST" action="{{ route('admin.projects.design.ai', [$project->id, 'kalite']) }}">
                @csrf
                <button type="submit" class="btn btn-outline-primary">Tutarlılık kontrolü yap</button>
            </form>
        </div>

        @if(session('ai_hata'))
            <div class="alert alert-warning">{{ session('ai_hata') }}</div>
        @endif

        @if(session('ai_proje'))
            @php($ai = session('ai_proje'))
            <h4>{{ $ai['tur'] === 'kalite' ? 'Tutarlılık kontrolü' : 'Taslak önerileri' }}</h4>
            @if($ai['ozet'])<p class="text-muted">{{ $ai['ozet'] }}</p>@endif
            <ul class="list-group">
                @foreach($ai['maddeler'] as $m)
                    <li class="list-group-item"><strong>{{ $m['baslik'] }}</strong><br>{{ $m['metin'] }}</li>
                @endforeach
            </ul>
        @endif
    </div>
</div>
@endhasanyrole
<form method="POST" action="{{ route('admin.projects.design.update', $project->id) }}">
    @csrf
    @method('PUT')
    <div class="card mb-3">
        <div class="card-header"><h3 class="card-title">Proje Konsept Dosyası</h3></div>
        <div class="card-body">
            @if(!$duzenlenebilir)
                <div class="alert alert-info">
                    Tasarım şu an düzenlemeye kapalı (onay bekliyor, onaylandı veya düzenleme yetkiniz yok).
                </div>
            @endif

            @foreach($zorunlu as $alan => $ad)
                <div class="mb-3">
                    <label class="form-label">{{ $loop->iteration }}. {{ $ad }} <span class="text-danger">*</span></label>
                    <textarea name="{{ $alan }}" rows="3" class="form-control" placeholder="{{ $ipucu[$alan] ?? '' }}" {{ $duzenlenebilir ? '' : 'disabled' }}>{{ old($alan, $project->{$alan}) }}</textarea>
                </div>
            @endforeach

            <hr>
            <h4 class="mb-3">Ek analizler ve başvuru bölümleri (önerilir)</h4>
            @foreach($istegeBagli as $alan => $ad)
                <div class="mb-3">
                    <label class="form-label">{{ $ad }}</label>
                    <textarea name="{{ $alan }}" rows="2" class="form-control" {{ $duzenlenebilir ? '' : 'disabled' }}>{{ old($alan, $project->{$alan}) }}</textarea>
                </div>
            @endforeach
        </div>
        @if($duzenlenebilir)
            <div class="card-footer text-end">
                <a href="{{ route('admin.projects.index') }}" class="btn btn-link">Projelere dön</a>
                <button type="submit" name="aksiyon" value="kaydet" class="btn btn-outline-primary">Kaydet</button>
                <button type="submit" name="aksiyon" value="gonder" class="btn btn-primary">Kaydet ve onaya gönder</button>
            </div>
        @endif
    </div>
</form>

@hasanyrole('super-admin|yonetici')
    @if(in_array($project->design_status, ['Onay Bekliyor', 'Onaylandı'], true))
        <div class="card mb-3">
            <div class="card-header"><h3 class="card-title">Yönetim kararı (Kapı 2)</h3></div>
            <form method="POST" action="{{ route('admin.projects.design.decide', $project->id) }}">
                @csrf
                <div class="card-body">
                    <label class="form-label">Not (düzeltme isteğinde zorunlu)</label>
                    <textarea name="note" rows="2" class="form-control"></textarea>
                </div>
                <div class="card-footer text-end">
                    <button type="submit" name="karar" value="duzeltme" class="btn btn-outline-danger">Düzeltme iste</button>
                    @if($project->design_status === 'Onay Bekliyor')
                        <button type="submit" name="karar" value="onayla" class="btn btn-success" {{ $zorunluEksik ? 'disabled' : '' }}>Onayla</button>
                    @endif
                </div>
            </form>
        </div>
    @endif
@endhasanyrole
@endsection