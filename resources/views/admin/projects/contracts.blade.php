@extends('layouts.admin')

@section('title', 'Sözleşme Takibi - UTSO')
@section('header', 'Sözleşme ve Hibe Takibi')

@section('content')
@if($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

<div class="card mb-3">
    <div class="card-body">
        <h3 class="mb-1">{{ $project->title }}</h3>
        <div class="text-muted small">{{ $project->program }} · Yönetici: {{ $project->manager }}</div>
        <div class="mt-2 d-flex gap-2">
            <a href="{{ route('admin.projects.file', $project->id) }}" class="btn btn-sm btn-outline-primary">Proje dosyası</a>
            <a href="{{ route('admin.projects.index') }}" class="btn btn-sm btn-outline-secondary">Projeler</a>
        </div>
    </div>
</div>

<div class="card mb-3">
    <div class="card-header"><h3 class="card-title">Kayıtlı sözleşmeler ve değişiklikler ({{ $kayitlar->count() }})</h3></div>
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead>
                <tr>
                    <th>Tür</th><th>Referans no</th><th>İmza</th><th>Süre</th><th>Tutar</th><th>Durum</th><th></th>
                </tr>
            </thead>
            <tbody>
            @forelse($kayitlar as $k)
                @php
                    $aktif = in_array($k->status, ['İmzalandı', 'Yürürlükte'], true);
                    $kalan = $k->end_date ? (int) now()->startOfDay()->diffInDays($k->end_date->startOfDay(), false) : null;
                @endphp
                <tr>
                    <td class="fw-bold">{{ $k->kind }}@if($k->note)<div class="text-muted small fw-normal">{{ $k->note }}</div>@endif</td>
                    <td>{{ $k->reference_no ?: '-' }}</td>
                    <td>{{ $k->signed_date ? $k->signed_date->format('d.m.Y') : '-' }}</td>
                    <td>
                        {{ $k->start_date ? $k->start_date->format('d.m.Y') : '?' }} - {{ $k->end_date ? $k->end_date->format('d.m.Y') : '?' }}
                        @if($aktif && $kalan !== null)
                            @if($kalan < 0)
                                <span class="badge bg-red-lt">Süresi doldu</span>
                            @elseif($kalan <= 30)
                                <span class="badge bg-orange-lt">{{ $kalan }} gün kaldı</span>
                            @endif
                        @endif
                    </td>
                    <td>{{ $k->amount !== null ? number_format((float) $k->amount, 2, ',', '.') . ' ' . $project->currency : '-' }}</td>
                    <td>
                        @if($duzenlenebilir)
                            <form method="POST" action="{{ route('admin.contracts.update', $k->id) }}" class="d-flex gap-1">
                                @csrf
                                @method('PUT')
                                <select name="status" class="form-select form-select-sm">
                                    @foreach($durumlar as $d)
                                        <option value="{{ $d }}" @selected($k->status === $d)>{{ $d }}</option>
                                    @endforeach
                                </select>
                                <button class="btn btn-sm btn-outline-primary">Kaydet</button>
                            </form>
                        @else
                            {{ $k->status }}
                        @endif
                    </td>
                    <td>
                        @if($duzenlenebilir)
                            <form method="POST" action="{{ route('admin.contracts.destroy', $k->id) }}" onsubmit="return confirm('Bu kayıt silinsin mi?')">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger">Sil</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-muted text-center py-4">Henüz sözleşme kaydı yok.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

@if($duzenlenebilir)
<div class="card">
    <div class="card-header"><h3 class="card-title">Yeni kayıt ekle</h3></div>
    <div class="card-body">
        <form method="POST" action="{{ route('admin.projects.contracts.store', $project->id) }}">
            @csrf
            <div class="row">
                <div class="col-md-3 mb-3">
                    <label class="form-label">Tür</label>
                    <select name="kind" class="form-select">
                        @foreach($turler as $t)
                            <option value="{{ $t }}" @selected(old('kind') === $t)>{{ $t }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">Referans / sözleşme no</label>
                    <input type="text" name="reference_no" class="form-control" value="{{ old('reference_no') }}">
                </div>
                <div class="col-md-2 mb-3">
                    <label class="form-label">İmza tarihi</label>
                    <input type="date" name="signed_date" class="form-control" value="{{ old('signed_date') }}">
                </div>
                <div class="col-md-2 mb-3">
                    <label class="form-label">Başlangıç</label>
                    <input type="date" name="start_date" class="form-control" value="{{ old('start_date') }}">
                </div>
                <div class="col-md-2 mb-3">
                    <label class="form-label">Bitiş</label>
                    <input type="date" name="end_date" class="form-control" value="{{ old('end_date') }}">
                </div>
            </div>
            <div class="row">
                <div class="col-md-3 mb-3">
                    <label class="form-label">Tutar ({{ $project->currency }})</label>
                    <input type="number" step="0.01" min="0" name="amount" class="form-control" value="{{ old('amount') }}">
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">Durum</label>
                    <select name="status" class="form-select">
                        @foreach($durumlar as $d)
                            <option value="{{ $d }}" @selected(old('status', 'Taslak') === $d)>{{ $d }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Not</label>
                    <input type="text" name="note" class="form-control" value="{{ old('note') }}">
                </div>
            </div>
            <button type="submit" class="btn btn-primary">Ekle</button>
        </form>
    </div>
</div>
@endif
@endsection