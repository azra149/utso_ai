@extends('layouts.admin')

@section('title', 'Proje Portföyü - UTSO')
@section('header', 'Proje Portföyü')

@section('content')

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

<details class="card mb-3" {{ $errors->any() ? 'open' : '' }}>
    <summary class="card-header" style="cursor:pointer;">
        <h3 class="card-title">+ Yeni Proje Ekle</h3>
    </summary>
    <form action="{{ route('admin.projects.store') }}" method="POST">
        @csrf
        <div class="card-body">
            @if($errors->any())
                <div class="alert alert-danger">{{ $errors->first() }}</div>
            @endif
            @include('admin.projects._form')
        </div>
        <div class="card-footer text-end">
            <button type="submit" class="btn btn-primary">Projeyi Ekle</button>
        </div>
    </form>
</details>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Proje Portföyü ({{ $projects->count() }})</h3>
        <div class="ms-auto">
            <a href="{{ route('admin.projects.export.csv') }}" class="btn btn-sm btn-outline-primary">Excel / CSV İndir</a>
        </div>
    </div>

    <div class="card-body border-bottom py-3">
        <form method="GET" action="{{ route('admin.projects.index') }}" class="row g-2">
            <div class="col-md-5">
                <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Proje adı, kod, kurum veya sahip ara...">
            </div>
            <div class="col-md-4">
                <select name="stage" class="form-select">
                    <option value="">Tüm durumlar</option>
                    @foreach(\App\Models\Project::STAGES as $durum)
                        <option value="{{ $durum }}" {{ request('stage') == $durum ? 'selected' : '' }}>{{ $durum }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary">Süz</button>
                <a href="{{ route('admin.projects.index') }}" class="btn btn-link">Temizle</a>
            </div>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead>
                <tr>
                    <th>Proje</th>
                    <th>Program</th>
                    <th>Proje Sahibi</th>
                    <th>Bütçe</th>
                    <th>Durum</th>
                    <th class="w-1">İşlemler</th>
                </tr>
            </thead>
            <tbody>
                @forelse($projects as $project)
                    @php
                        $renk = match($project->stage) {
                            'Fikir', 'Ön değerlendirme'              => 'bg-secondary text-white',
                            'Hazırlanıyor', 'Revizyon / Açıklama Talebi' => 'bg-yellow text-yellow-fg',
                            'Başvuruldu', 'Değerlendirmede'          => 'bg-blue text-blue-fg',
                            'Kabul', 'Sözleşme', 'Uygulama'          => 'bg-green text-green-fg',
                            'Red'                                    => 'bg-red text-red-fg',
                            default                                  => 'bg-dark text-white',
                        };
                        $simge = \App\Models\Project::CURRENCIES[$project->currency] ?? $project->currency;
                    @endphp
                    <tr>
                        <td style="max-width:360px;">
                            <div class="font-weight-medium">{{ $project->title }}</div>
                            <div class="text-muted small">
                                {{ $project->code ?: 'Kodsuz' }}
                                @if($project->role) · <span class="badge bg-azure-lt">{{ $project->role }}</span> @endif
                            </div>
                                                        @if($project->strategicGoal)
                                <div class="small"><span class="badge bg-purple-lt">Hedef {{ $project->strategicGoal->code }}</span></div>
                            @endif
                            @if($project->start_date)
                                <div class="text-muted small">
                                    {{ \Carbon\Carbon::parse($project->start_date)->format('d.m.Y') }}
                                    @if($project->end_date) – {{ \Carbon\Carbon::parse($project->end_date)->format('d.m.Y') }} @endif
                                </div>
                            @endif
                                                        @if($project->application_no || $project->expected_result_date)
                                <div class="small text-muted">
                                    @if($project->application_no) Başvuru no: <strong>{{ $project->application_no }}</strong> @endif
                                    @if($project->expected_result_date) · Tahmini sonuç: {{ \Carbon\Carbon::parse($project->expected_result_date)->format('d.m.Y') }} @endif
                                </div>
                            @endif
                            @if($project->partners || $project->description)
                                <details>
                                    <summary class="small text-primary" style="cursor:pointer;">Ayrıntılar</summary>
                                    @if($project->partners)<div class="small mt-1"><strong>Ortaklar:</strong> {{ $project->partners }}</div>@endif
                                    @if($project->contract_date)<div class="small"><strong>Sözleşme:</strong> {{ \Carbon\Carbon::parse($project->contract_date)->format('d.m.Y') }}</div>@endif
                                    @if($project->description)<div class="small text-muted">{{ $project->description }}</div>@endif
                                </details>
                            @endif
                        </td>
                        <td>{{ $project->program }}</td>
                        <td>{{ $project->manager }}</td>
                        <td>{{ $project->budget > 0 ? number_format($project->budget, 0, ',', '.') . ' ' . $simge : '-' }}</td>
                        <td><span class="badge {{ $renk }}">{{ $project->stage }}</span></td>
                        <td>
                            <div class="btn-list flex-nowrap">
                                <a href="{{ route('admin.projects.design', $project->id) }}" class="btn btn-sm btn-outline-secondary">Tasarım</a>
                                <a href="{{ route('admin.projects.memory', $project->id) }}" class="btn btn-sm btn-outline-secondary">Hafıza</a>
                                                                <a href="{{ route('admin.projects.contracts', $project->id) }}" class="btn btn-sm btn-outline-secondary">Sözleşme</a>
                                        @hasanyrole('super-admin|yonetici|uzman')
                                <a href="{{ route('admin.projects.assistant', $project->id) }}" class="btn btn-sm btn-outline-primary">🤖 Asistan</a>
                                @endhasanyrole
                                <a href="{{ route('admin.projects.gates', $project->id) }}" class="btn btn-sm btn-outline-info">Kapılar</a>
                                <a href="{{ route('admin.projects.file', $project->id) }}" class="btn btn-sm btn-outline-success">Dosya</a>
                                <a href="{{ route('admin.projects.budget', $project->id) }}" class="btn btn-sm btn-outline-success">Bütçe</a>    
                                <a href="{{ route('admin.projects.edit', $project->id) }}" class="btn btn-sm btn-outline-primary">Düzenle</a>
                                <form action="{{ route('admin.projects.destroy', $project->id) }}" method="POST" onsubmit="return confirm('Bu projeyi silmek istediğinize emin misiniz?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Sil</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">Kayıtlı proje bulunamadı.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection