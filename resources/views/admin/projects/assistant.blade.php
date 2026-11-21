@extends('layouts.admin')

@section('title', 'Proje Yapay Zekâ Asistanı - UTSO')
@section('header', 'Proje Yapay Zekâ Asistanı')

@section('content')

<div class="card mb-3">
    <div class="card-body">
        <h3 class="mb-1">{{ $project->title }}</h3>
        <div class="text-muted small mb-2">{{ $project->program }} · Aşama: {{ $project->stage }}</div>
        <a href="{{ route('admin.projects.edit', $project->id) }}" class="btn btn-sm btn-outline-primary">Proje bilgileri</a>
        <a href="{{ route('admin.projects.design', $project->id) }}" class="btn btn-sm btn-outline-primary">Proje tasarımı</a>
    </div>
</div>

<div class="alert alert-info">
    Asistan sadece öneri verir, hiçbir bilgiyi kaydetmez. Karar ve kayıt sizindir. Her çalıştırma birkaç saniye sürebilir.
</div>

@if(session('ai_hata'))
    <div class="alert alert-warning">{{ session('ai_hata') }}</div>
@endif

@if(session('ai_proje'))
    @php($ai = session('ai_proje'))
    <div class="card mb-3">
        <div class="card-header"><h3 class="card-title">{{ $turler[$ai['tur']][0] ?? 'Sonuç' }}</h3></div>
        <div class="card-body">
            @if($ai['ozet'])<p class="text-muted">{{ $ai['ozet'] }}</p>@endif
            <ul class="list-group">
                @foreach($ai['maddeler'] as $m)
                    <li class="list-group-item"><strong>{{ $m['baslik'] }}</strong><br>{{ $m['metin'] }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif

<div class="row row-cards">
    @foreach($turler as $kod => $t)
        <div class="col-md-6 col-lg-4">
            <div class="card h-100">
                <div class="card-body d-flex flex-column">
                    <h4>{{ $t[0] }}</h4>
                    <p class="text-muted small flex-fill">{{ $t[1] }}</p>
                    <form method="POST" action="{{ route('admin.projects.design.ai', [$project->id, $kod]) }}">
                        @csrf
                        <button type="submit" class="btn btn-primary w-100">Çalıştır</button>
                    </form>
                </div>
            </div>
        </div>
    @endforeach
</div>
@endsection