@extends('layouts.admin')

@section('title', 'Satın Alma Takibi - UTSO')
@section('header', 'Satın Alma Takibi')

@section('content')

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

<div class="row row-cards mb-3">
    <div class="col-6 col-lg-3"><div class="card"><div class="card-body"><div class="subheader">Toplam</div><div class="h1 mb-0">{{ $toplam }}</div></div></div></div>
    <div class="col-6 col-lg-3"><div class="card"><div class="card-body"><div class="subheader">Devam Eden</div><div class="h1 mb-0">{{ $devam }}</div></div></div></div>
    <div class="col-6 col-lg-3"><div class="card"><div class="card-body"><div class="subheader">Tarihi Geçen</div><div class="h1 mb-0 text-danger">{{ $geciken }}</div></div></div></div>
    <div class="col-6 col-lg-3"><div class="card"><div class="card-body"><div class="subheader">Teslim / Ödenen</div><div class="h1 mb-0">{{ $tamam }}</div></div></div></div>
</div>

@hasanyrole('super-admin|yonetici|uzman|mali-idari')
<details class="card mb-3" {{ $errors->any() ? 'open' : '' }}>
    <summary class="card-header" style="cursor:pointer;"><h3 class="card-title">+ Yeni Satın Alma Ekle</h3></summary>
    <form action="{{ route('admin.procurements.store') }}" method="POST">
        @csrf
        <div class="card-body">
            @if($errors->any())
                <div class="alert alert-danger">{{ $errors->first() }}</div>
            @endif
            @include('admin.procurements._form')
        </div>
        <div class="card-footer text-end"><button type="submit" class="btn btn-primary">Kaydı Ekle</button></div>
    </form>
</details>
@endhasanyrole

<div class="card">
    <div class="card-header"><h3 class="card-title">Kayıtlar ({{ $procurements->count() }})</h3></div>

    <div class="card-body border-bottom py-3">
        <form method="GET" action="{{ route('admin.procurements.index') }}" class="row g-2">
            <div class="col-md-5">
                <select name="project_id" class="form-select">
                    <option value="">Tüm projeler</option>
                    @foreach($projects as $proje)
                        <option value="{{ $proje->id }}" {{ request('project_id') == $proje->id ? 'selected' : '' }}>{{ \Illuminate\Support\Str::limit($proje->title, 70) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <select name="status" class="form-select">
                    <option value="">Tüm durumlar</option>
                    @foreach(\App\Models\Procurement::STATUSES as $d)
                        <option value="{{ $d }}" {{ request('status') == $d ? 'selected' : '' }}>{{ $d }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary">Süz</button>
                <a href="{{ route('admin.procurements.index') }}" class="btn btn-link">Temizle</a>
            </div>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead>
                <tr>
                    <th>Mal / Hizmet</th>
                    <th>Yöntem</th>
                    <th>Tutar</th>
                    <th>Firma</th>
                    <th>Tarih</th>
                    <th>Durum</th>
                    <th class="w-1">İşlemler</th>
                </tr>
            </thead>
            <tbody>
                @forelse($procurements as $s)
                    @php
                        $sembol = \App\Models\Project::CURRENCIES[optional($s->project)->currency] ?? '';
                        $kapali = in_array($s->status, ['Teslim edildi', 'Ödendi', 'İptal'], true);
                        $gecikti = ! $kapali && $s->planned_date && \Carbon\Carbon::parse($s->planned_date)->endOfDay()->isPast();
                        $renk = match($s->status) {
                            'Teslim edildi', 'Ödendi' => 'bg-green text-green-fg',
                            'Sözleşme / sipariş'      => 'bg-blue text-blue-fg',
                            'Teklif toplanıyor'       => 'bg-yellow text-yellow-fg',
                            'İptal'                   => 'bg-secondary text-white',
                            default                   => 'bg-azure-lt',
                        };
                    @endphp
                    <tr>
                        <td style="max-width:320px;">
                            <div class="font-weight-medium">{{ $s->title }}</div>
                            <div class="text-muted small">{{ $s->project ? \Illuminate\Support\Str::limit($s->project->title, 60) : '' }}</div>
                        </td>
                        <td>{{ $s->method }}<div class="small text-muted">Teklif: {{ $s->offer_count }}</div></td>
                        <td>
                            {{ number_format((float) $s->estimated_cost, 2, ',', '.') }} {{ $sembol }}
                            @if($s->contract_amount !== null)
                                <div class="small text-muted">Sözleşme: {{ number_format((float) $s->contract_amount, 2, ',', '.') }} {{ $sembol }}</div>
                            @endif
                        </td>
                        <td>{{ $s->vendor ?: '-' }}</td>
                        <td>
                            @if($s->planned_date)
                                <div class="small {{ $gecikti ? 'text-danger fw-bold' : '' }}">Plan: {{ \Carbon\Carbon::parse($s->planned_date)->format('d.m.Y') }}{{ $gecikti ? ' (geçti)' : '' }}</div>
                            @endif
                            @if($s->delivery_date)
                                <div class="small text-muted">Teslim: {{ \Carbon\Carbon::parse($s->delivery_date)->format('d.m.Y') }}</div>
                            @endif
                        </td>
                        <td><span class="badge {{ $renk }}">{{ $s->status }}</span></td>
                        <td>
                            @hasanyrole('super-admin|yonetici|uzman|mali-idari')
                            <div class="btn-list flex-nowrap">
                                <a href="{{ route('admin.procurements.edit', $s->id) }}" class="btn btn-sm btn-outline-primary">Düzenle</a>
                                <form action="{{ route('admin.procurements.destroy', $s->id) }}" method="POST" onsubmit="return confirm('Bu kaydı silmek istediğinize emin misiniz?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Sil</button>
                                </form>
                            </div>
                            @endhasanyrole
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">Henüz satın alma kaydı yok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection