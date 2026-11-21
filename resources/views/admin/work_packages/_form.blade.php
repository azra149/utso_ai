@php
    $r = $wp ?? null;
    $v = fn ($alan) => old($alan, $r->$alan ?? '');
@endphp

<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label required">Proje</label>
        <select name="project_id" class="form-select" required>
            <option value="">Seçiniz</option>
            @foreach($projects as $proje)
                <option value="{{ $proje->id }}" {{ $v('project_id') == $proje->id ? 'selected' : '' }}>{{ \Illuminate\Support\Str::limit($proje->title, 90) }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2 mb-3">
        <label class="form-label required">İP Kodu</label>
        <input type="text" class="form-control" name="code" value="{{ $v('code') }}" placeholder="İP1" required>
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">Sorumlu</label>
        <input type="text" class="form-control" name="lead" value="{{ $v('lead') }}">
    </div>
    <div class="col-12 mb-3">
        <label class="form-label required">İş Paketi Adı</label>
        <input type="text" class="form-control" name="title" value="{{ $v('title') }}" required>
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">Başlangıç</label>
        <input type="date" class="form-control" name="start_date" value="{{ $v('start_date') }}">
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">Bitiş</label>
        <input type="date" class="form-control" name="end_date" value="{{ $v('end_date') }}">
    </div>
    <div class="col-12 mb-3">
        <label class="form-label">Açıklama</label>
        <textarea class="form-control" name="description" rows="2">{{ $v('description') }}</textarea>
    </div>
</div>