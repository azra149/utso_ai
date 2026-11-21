@extends('layouts.admin')

@section('title', 'İş Paketleri - UTSO')
@section('header', 'İş Paketleri')

@section('content')

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

@hasanyrole('super-admin|yonetici|uzman')
<details class="card mb-3" {{ $errors->any() ? 'open' : '' }}>
    <summary class="card-header" style="cursor:pointer;"><h3 class="card-title">+ Yeni İş Paketi Ekle</h3></summary>
    <form action="{{ route('admin.work_packages.store') }}" method="POST">
        @csrf
        <div class="card-body">
            @if($errors->any())
                <div class="alert alert-danger">{{ $errors->first() }}</div>
            @endif
            @include('admin.work_packages._form', ['wp' => null])
        </div>
        <div class="card-footer text-end"><button type="submit" class="btn btn-primary">Kaydı Ekle</button></div>
    </form>
</details>
@endhasanyrole

<div class="card">
    <div class="card-header"><h3 class="card-title">İş Paketleri ({{ $packages->count() }})</h3></div>

    <div class="card-body border-bottom py-3">
        <form method="GET" action="{{ route('admin.work_packages.index') }}" class="row g-2">
            <div class="col-md-8">
                <select name="project_id" class="form-select">
                    <option value="">Tüm projeler</option>
                    @foreach($projects as $proje)
                        <option value="{{ $proje->id }}" {{ request('project_id') == $proje->id ? 'selected' : '' }}>{{ \Illuminate\Support\Str::limit($proje->title, 80) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-primary">Süz</button>
                <a href="{{ route('admin.work_packages.index') }}" class="btn btn-link">Temizle</a>
            </div>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead>
                <tr>
                    <th>Kod</th>
                    <th>İş Paketi</th>
                    <th>Sorumlu / Tarih</th>
                    <th>Faaliyet</th>
                    <th style="min-width:140px;">İlerleme</th>
                    <th class="w-1">İşlemler</th>
                </tr>
            </thead>
            <tbody>
                @forelse($packages as $p)
                    @php $ilerleme = $p->tasks->count() ? (int) round($p->tasks->avg('progress')) : 0; @endphp
                    <tr>
                        <td><span class="badge bg-azure-lt">{{ $p->code }}</span></td>
                        <td style="max-width:360px;">
                            <div class="font-weight-medium">{{ $p->title }}</div>
                            <div class="text-muted small">{{ $p->project ? \Illuminate\Support\Str::limit($p->project->title, 60) : '' }}</div>
                        </td>
                        <td>
                            {{ $p->lead ?: '-' }}
                            @if($p->start_date || $p->end_date)
                                <div class="small text-muted">
                                    {{ $p->start_date ? \Carbon\Carbon::parse($p->start_date)->format('d.m.Y') : '?' }}
                                    –
                                    {{ $p->end_date ? \Carbon\Carbon::parse($p->end_date)->format('d.m.Y') : '?' }}
                                </div>
                            @endif
                        </td>
                        <td>{{ $p->tasks->count() }}</td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="progress flex-fill"><div class="progress-bar" style="width: {{ $ilerleme }}%"></div></div>
                                <span class="small">%{{ $ilerleme }}</span>
                            </div>
                        </td>
                        <td>
                            @hasanyrole('super-admin|yonetici|uzman')
                            <div class="btn-list flex-nowrap">
                                <a href="{{ route('admin.work_packages.edit', $p->id) }}" class="btn btn-sm btn-outline-primary">Düzenle</a>
                                <form action="{{ route('admin.work_packages.destroy', $p->id) }}" method="POST" onsubmit="return confirm('Bu iş paketini silmek istediğinize emin misiniz?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Sil</button>
                                </form>
                            </div>
                            @endhasanyrole
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">Henüz iş paketi yok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection