@extends('layouts.admin')

@section('title', 'Risk & Sorun Kaydı - UTSO')
@section('header', 'Risk & Sorun Kaydı')

@section('content')

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

<div class="row row-cards mb-3">
    <div class="col-6 col-lg-3">
        <div class="card"><div class="card-body">
            <div class="subheader">Açık Risk</div>
            <div class="h1 mb-0">{{ $acikRisk }}</div>
        </div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card"><div class="card-body">
            <div class="subheader">Kritik / Yüksek Risk</div>
            <div class="h1 mb-0 text-danger">{{ $kritikRisk }}</div>
        </div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card"><div class="card-body">
            <div class="subheader">Açık Sorun</div>
            <div class="h1 mb-0">{{ $acikSorun }}</div>
        </div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card"><div class="card-body">
            <div class="subheader">Süresi Geçen</div>
            <div class="h1 mb-0 text-danger">{{ $geciken }}</div>
        </div></div>
    </div>
</div>

<details class="card mb-3" {{ $errors->any() ? 'open' : '' }}>
    <summary class="card-header" style="cursor:pointer;">
        <h3 class="card-title">+ Yeni Risk / Sorun Ekle</h3>
    </summary>
    <form action="{{ route('admin.risks.store') }}" method="POST">
        @csrf
        <div class="card-body">
            @if($errors->any())
                <div class="alert alert-danger">{{ $errors->first() }}</div>
            @endif
            @include('admin.risks._form')
        </div>
        <div class="card-footer text-end">
            <button type="submit" class="btn btn-primary">Kaydı Ekle</button>
        </div>
    </form>
</details>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Kayıtlar ({{ $risks->count() }})</h3>
    </div>

    <div class="card-body border-bottom py-3">
        <form method="GET" action="{{ route('admin.risks.index') }}" class="row g-2">
            <div class="col-md-4">
                <select name="kind" class="form-select">
                    <option value="">Risk ve Sorun</option>
                    @foreach(\App\Models\Risk::KINDS as $tur)
                        <option value="{{ $tur }}" {{ request('kind') == $tur ? 'selected' : '' }}>{{ $tur }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <select name="status" class="form-select">
                    <option value="">Tüm durumlar</option>
                    @foreach(\App\Models\Risk::STATUSES as $durum)
                        <option value="{{ $durum }}" {{ request('status') == $durum ? 'selected' : '' }}>{{ $durum }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-primary">Süz</button>
                <a href="{{ route('admin.risks.index') }}" class="btn btn-link">Temizle</a>
            </div>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead>
                <tr>
                    <th>Tür</th>
                    <th>Kayıt</th>
                    <th>Seviye</th>
                    <th>Sorumlu / Son Tarih</th>
                    <th>Durum</th>
                    <th class="w-1">İşlemler</th>
                </tr>
            </thead>
            <tbody>
                @forelse($risks as $risk)
                    @php
                        $seviyeRenk = match($risk->level) {
                            'Kritik' => 'bg-red text-red-fg',
                            'Yüksek' => 'bg-orange text-orange-fg',
                            'Orta'   => 'bg-yellow text-yellow-fg',
                            'Düşük'  => 'bg-green text-green-fg',
                            default  => 'bg-secondary text-white',
                        };
                        $gecikti = $risk->due_date && $risk->status != 'Kapandı'
                                   && \Carbon\Carbon::parse($risk->due_date)->endOfDay()->isPast();
                    @endphp
                    <tr>
                        <td>
                            <span class="badge {{ $risk->kind == 'Sorun' ? 'bg-red-lt' : 'bg-azure-lt' }}">{{ $risk->kind }}</span>
                        </td>
                        <td style="max-width:380px;">
                            <div class="font-weight-medium">{{ $risk->title }}</div>
                            <div class="text-muted small">
                                {{ $risk->project ? \Illuminate\Support\Str::limit($risk->project->title, 70) : 'Genel' }}
                            </div>
                            @if($risk->description || $risk->preventive_action || $risk->corrective_action)
                                <details>
                                    <summary class="small text-primary" style="cursor:pointer;">Ayrıntılar</summary>
                                    @if($risk->description)<div class="small mt-1">{{ $risk->description }}</div>@endif
                                    @if($risk->preventive_action)<div class="small"><strong>Önleyici:</strong> {{ $risk->preventive_action }}</div>@endif
                                    @if($risk->corrective_action)<div class="small"><strong>Düzeltici:</strong> {{ $risk->corrective_action }}</div>@endif
                                </details>
                            @endif
                        </td>
                        <td>
                            @if($risk->kind == 'Risk' && $risk->level)
                                <span class="badge {{ $seviyeRenk }}">{{ $risk->level }} ({{ $risk->score }})</span>
                            @else
                                -
                            @endif
                        </td>
                        <td>
                            {{ $risk->responsible ?: '-' }}
                            @if($risk->due_date)
                                <div class="small {{ $gecikti ? 'text-danger fw-bold' : 'text-muted' }}">
                                    {{ \Carbon\Carbon::parse($risk->due_date)->format('d.m.Y') }}{{ $gecikti ? ' (süresi geçti)' : '' }}
                                </div>
                            @endif
                        </td>
                        <td>
                            @if($risk->status == 'Kapandı')
                                <span class="badge bg-secondary text-white">Kapandı</span>
                            @elseif($risk->status == 'Çözüm Sürecinde')
                                <span class="badge bg-blue text-blue-fg">Çözüm Sürecinde</span>
                            @elseif($risk->status == 'İzleniyor')
                                <span class="badge bg-yellow text-yellow-fg">İzleniyor</span>
                            @else
                                <span class="badge bg-red text-red-fg">Açık</span>
                            @endif
                        </td>
                        <td>
                            <div class="btn-list flex-nowrap">
                                <a href="{{ route('admin.risks.edit', $risk->id) }}" class="btn btn-sm btn-outline-primary">Düzenle</a>
                                <form action="{{ route('admin.risks.destroy', $risk->id) }}" method="POST" onsubmit="return confirm('Bu kaydı silmek istediğinize emin misiniz?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Sil</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">Henüz risk veya sorun kaydı yok.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection