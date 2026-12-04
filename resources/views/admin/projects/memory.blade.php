@extends('layouts.admin')

@section('title', 'Proje Hafıza Kartı - UTSO')
@section('header', 'Proje Hafıza Kartı')

@section('content')
@if($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

<div class="card mb-3">
    <div class="card-body">
        <h3 class="mb-1">{{ $project->title }}</h3>
        <div class="text-muted small">{{ $project->program }} · Yönetici: {{ $project->manager }} · Aşama: {{ $project->stage }}</div>
        <div class="mt-2 d-flex gap-2">
            <a href="{{ route('admin.projects.gates', $project->id) }}" class="btn btn-sm btn-outline-primary">Karar kapıları</a>
            <a href="{{ route('admin.projects.index') }}" class="btn btn-sm btn-outline-secondary">Projeler</a>
        </div>
    </div>
</div>

<form method="POST" action="{{ route('admin.projects.memory.update', $project->id) }}">
    @csrf
    @method('PUT')

    <div class="card mb-3">
        <div class="card-header"><h3 class="card-title">Kurumsal hafıza</h3></div>
        <div class="card-body">
            @foreach([
                'achievements'       => 'Başarılar',
                'problems'           => 'Karşılaşılan sorunlar',
                'lessons'            => 'Öğrenilen dersler',
                'experts'            => 'Kullanılan uzmanlar',
                'training_materials' => 'Eğitim materyalleri',
                'new_ideas'          => 'Yeni proje fikirleri',
                'sample_documents'   => 'Örnek dokümanlar',
            ] as $alan => $ad)
                <div class="mb-3">
                    <label class="form-label">{{ $ad }}</label>
                    <textarea name="{{ $alan }}" rows="3" class="form-control" @disabled(!$duzenlenebilir)>{{ old($alan, $kayit->$alan) }}</textarea>
                </div>
            @endforeach
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header"><h3 class="card-title">Kurumsal hizmete dönüşüm takibi</h3></div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label">Durum</label>
                    <select name="service_status" class="form-select" @disabled(!$duzenlenebilir)>
                        @foreach($durumlar as $d)
                            <option value="{{ $d }}" @selected(old('service_status', $kayit->service_status ?: 'Planlanmadı') === $d)>{{ $d }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-5 mb-3">
                    <label class="form-label">Hizmet adı</label>
                    <input type="text" name="service_name" class="form-control" value="{{ old('service_name', $kayit->service_name) }}" @disabled(!$duzenlenebilir)>
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">Başlangıç tarihi</label>
                    <input type="date" name="service_start" class="form-control" value="{{ old('service_start', optional($kayit->service_start)->format('Y-m-d')) }}" @disabled(!$duzenlenebilir)>
                </div>
            </div>
            <div class="mb-0">
                <label class="form-label">Not</label>
                <textarea name="service_note" rows="2" class="form-control" @disabled(!$duzenlenebilir)>{{ old('service_note', $kayit->service_note) }}</textarea>
            </div>
        </div>
    </div>

    @if($duzenlenebilir)
        <button type="submit" class="btn btn-primary">Kaydet</button>
    @endif
</form>
@endsection