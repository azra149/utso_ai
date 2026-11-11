@extends('layouts.admin')

@section('title', 'Karar Kapıları - UTSO')
@section('header', 'Karar Kapıları')

@section('content')
@php
    $renkler = [
        'Başlanmadı'       => 'bg-secondary text-secondary-fg',
        'Taslak'           => 'bg-secondary text-secondary-fg',
        'Onay Bekliyor'    => 'bg-yellow text-yellow-fg',
        'Onaylandı'        => 'bg-green text-green-fg',
        'Düzeltme Gerekli' => 'bg-red text-red-fg',
    ];
@endphp

<div class="card mb-3">
    <div class="card-body d-flex justify-content-between flex-wrap gap-2 align-items-center">
        <div>
            <h3 class="mb-1">{{ $project->title }}</h3>
            <div class="text-muted small">{{ $project->program }} · Yönetici: {{ $project->manager }} · Aşama: {{ $project->stage }}</div>
        </div>
        <a href="{{ route('admin.projects.index') }}" class="btn btn-outline-secondary">← Projelere dön</a>
    </div>
</div>

<div class="row row-cards">
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <h4>Gate 2: Proje Tasarım Onayı</h4>
                    <span class="badge {{ $renkler[$project->design_status] ?? 'bg-secondary text-secondary-fg' }}">{{ $project->design_status }}</span>
                </div>
                <p class="text-muted small mb-3">Projenin kapsamı, ortakları ve bütçesi uygun mu?</p>
                <a href="{{ route('admin.projects.design', $project->id) }}" class="btn btn-outline-primary btn-sm">Aç</a>
            </div>
        </div>
    </div>

    @foreach($kartlar as $anahtar => $k)
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <h4>Gate {{ $k['tanim']['no'] }}: {{ $k['tanim']['baslik'] }}</h4>
                        <span class="badge {{ $renkler[$k['durum']] ?? 'bg-secondary text-secondary-fg' }}">{{ $k['durum'] }}</span>
                    </div>
                    <p class="text-muted small mb-2">{{ $k['tanim']['soru'] }}</p>
                    <div class="small mb-3">Tamamlanan madde: {{ $k['ilerleme'][0] }}/{{ $k['ilerleme'][1] }}</div>
                    @if($k['onKosul'])
                        <div class="text-orange small mb-2">⚠ {{ $k['onKosul'] }}</div>
                    @endif
                    <a href="{{ route('admin.projects.gate', [$project->id, $anahtar]) }}" class="btn btn-outline-primary btn-sm">Aç</a>
                </div>
            </div>
        </div>
    @endforeach
</div>
@endsection