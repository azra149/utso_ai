@extends('layouts.admin')

@section('title', 'Portal İçerikleri')
@section('header', 'Portal İçerikleri')

@section('content')
@php($d = $duzenle)
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

<form method="POST" enctype="multipart/form-data" class="card card-body mb-3" action="{{ $d ? route('admin.portal.update', $d) : route('admin.portal.store') }}">
    @csrf @if($d) @method('PUT') @endif
    <h3>{{ $d ? 'İçeriği düzenle' : 'Yeni içerik' }}</h3>
    <div class="row g-2">
        <div class="col-md-3"><label class="form-label">Tür</label><select name="type" class="form-select">
            @foreach(\App\Models\PortalContent::TURLER as $k => $ad)<option value="{{ $k }}" @selected(old('type', $d?->type ?? $tur) === $k)>{{ $ad }}</option>@endforeach
        </select></div>
        <div class="col-md-6"><label class="form-label">Başlık / Kurum adı</label><input name="title" class="form-control" required value="{{ old('title', $d?->title) }}"></div>
        <div class="col-md-3"><label class="form-label">Durum</label><select name="status" class="form-select">
            @foreach(\App\Models\PortalContent::DURUMLAR as $k => $ad)<option value="{{ $k }}" @selected(old('status', $d?->status ?? 'taslak') === $k)>{{ $ad }}</option>@endforeach
        </select></div>
        <div class="col-12"><label class="form-label">Kısa özet</label><input name="summary" class="form-control" value="{{ old('summary', $d?->summary) }}"></div>
        <div class="col-12"><label class="form-label">Ayrıntı</label><textarea name="content" rows="4" class="form-control">{{ old('content', $d?->content) }}</textarea></div>
        <div class="col-md-4"><label class="form-label">Partner türü (yalnız partner)</label><select name="partner_type" class="form-select"><option value="">-</option>
            @foreach(\App\Models\PortalContent::PARTNER_TURLERI as $p)<option @selected(old('partner_type', $d?->partner_type) === $p)>{{ $p }}</option>@endforeach
        </select></div>
        <div class="col-md-4"><label class="form-label">Proje ortakları</label><input name="partners" class="form-control" value="{{ old('partners', $d?->partners) }}"></div>
        <div class="col-md-4"><label class="form-label">Yer (etkinlik)</label><input name="location" class="form-control" value="{{ old('location', $d?->location) }}"></div>
        <div class="col-md-3"><label class="form-label">Başlangıç</label><input type="date" name="start_date" class="form-control" value="{{ old('start_date', $d?->start_date?->format('Y-m-d')) }}"></div>
        <div class="col-md-3"><label class="form-label">Bitiş</label><input type="date" name="end_date" class="form-control" value="{{ old('end_date', $d?->end_date?->format('Y-m-d')) }}"></div>
        <div class="col-md-6"><label class="form-label">Kaynak / web adresi</label><input name="source_url" class="form-control" placeholder="https://" value="{{ old('source_url', $d?->source_url) }}"></div>
        <div class="col-md-9"><label class="form-label">Görsel / logo (kullanım hakkı size ait olmalı)</label><input type="file" name="image" accept=".jpg,.jpeg,.png,.webp" class="form-control"></div>
        <div class="col-md-3"><label class="form-label">Sıra</label><input type="number" name="sort_order" class="form-control" value="{{ old('sort_order', $d?->sort_order ?? 0) }}"></div>
    </div>
    <div class="mt-3"><button class="btn btn-primary">Kaydet</button> @if($d)<a href="{{ route('admin.portal.index') }}" class="btn btn-link">Vazgeç</a>@endif</div>
</form>

<div class="mb-2 d-flex gap-1 flex-wrap">
    <a href="{{ route('admin.portal.index') }}" class="btn btn-sm {{ $tur ? '' : 'btn-primary' }}">Tümü</a>
    @foreach(\App\Models\PortalContent::TURLER as $k => $ad)<a href="{{ route('admin.portal.index', ['tur' => $k]) }}" class="btn btn-sm {{ $tur === $k ? 'btn-primary' : '' }}">{{ $ad }}</a>@endforeach
</div>
<div class="card"><div class="table-responsive"><table class="table table-vcenter card-table">
    <thead><tr><th>Başlık</th><th>Tür</th><th>Durum</th><th>Son kontrol</th><th></th></tr></thead>
    <tbody>
    @forelse($kayitlar as $k)
        <tr>
            <td>{{ $k->title }}</td><td>{{ \App\Models\PortalContent::TURLER[$k->type] ?? $k->type }}</td>
            <td>{{ \App\Models\PortalContent::DURUMLAR[$k->status] ?? $k->status }}</td><td>{{ $k->checked_at?->format('d.m.Y') }}</td>
            <td class="text-nowrap text-end">
                <a href="{{ route('admin.portal.index', ['duzenle' => $k->id]) }}" class="btn btn-sm">Düzenle</a>
                <form method="POST" action="{{ route('admin.portal.destroy', $k) }}" class="d-inline" onsubmit="return confirm('Silinsin mi?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Sil</button></form>
            </td>
        </tr>
    @empty
        <tr><td colspan="5" class="text-muted">Henüz içerik yok.</td></tr>
    @endforelse
    </tbody>
</table></div></div>
<div class="mt-2">{{ $kayitlar->links('pagination::bootstrap-5') }}</div>
@endsection
