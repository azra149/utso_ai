@extends('layouts.admin')

@section('title', 'Görev & Faaliyet Takibi - UTSO')
@section('header', 'Görev & Faaliyet Takibi')

@section('content')

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

<!-- Özet kutuları -->
<div class="row row-cards mb-3">
    <div class="col-6 col-lg">
        <div class="card"><div class="card-body">
            <div class="subheader">Toplam Görev</div>
            <div class="h1 mb-0">{{ $stats['toplam'] }}</div>
        </div></div>
    </div>
    <div class="col-6 col-lg">
        <div class="card"><div class="card-body">
            <div class="subheader">Devam Eden</div>
            <div class="h1 mb-0 text-primary">{{ $stats['devam'] }}</div>
        </div></div>
    </div>
    <div class="col-6 col-lg">
        <div class="card"><div class="card-body">
            <div class="subheader">Geciken</div>
            <div class="h1 mb-0 text-danger">{{ $stats['geciken'] }}</div>
        </div></div>
    </div>
    <div class="col-6 col-lg">
        <div class="card"><div class="card-body">
            <div class="subheader">Tamamlanan</div>
            <div class="h1 mb-0 text-success">{{ $stats['tamam'] }}</div>
        </div></div>
    </div>
    <div class="col-6 col-lg">
        <div class="card"><div class="card-body">
            <div class="subheader">Belgesi Eksik</div>
            <div class="h1 mb-0 text-danger">{{ $stats['kanit'] }}</div>
            <div class="text-muted small">tamamlanmış ama kanıtsız</div>
        </div></div>
    </div>
</div>

@if($butce)
    <div class="row row-cards mb-3">
        <div class="col-md-4">
            <div class="card"><div class="card-body">
                <div class="subheader">Planlanan Bütçe</div>
                <div class="h2 mb-0">{{ number_format($butce['planned'], 0, ',', '.') }} {{ $butce['symbol'] }}</div>
            </div></div>
        </div>
        <div class="col-md-4">
            <div class="card"><div class="card-body">
                <div class="subheader">Gerçekleşen</div>
                <div class="h2 mb-0">{{ number_format($butce['actual'], 0, ',', '.') }} {{ $butce['symbol'] }}</div>
            </div></div>
        </div>
        <div class="col-md-4">
            <div class="card"><div class="card-body">
                <div class="subheader">Kalan</div>
                <div class="h2 mb-0 {{ $butce['left'] < 0 ? 'text-danger' : 'text-success' }}">
                    {{ number_format($butce['left'], 0, ',', '.') }} {{ $butce['symbol'] }}
                </div>
            </div></div>
        </div>
    </div>
@else
    <div class="text-muted small mb-3">Planlanan, gerçekleşen ve kalan bütçeyi görmek için aşağıdan bir proje seçin.</div>
@endif

<!-- Yeni görev formu -->
<details class="card mb-3" {{ $errors->any() ? 'open' : '' }}>
    <summary class="card-header" style="cursor:pointer;">
        <h3 class="card-title">+ Yeni Görev / Faaliyet Ekle</h3>
    </summary>
    <form action="{{ route('admin.tasks.store') }}" method="POST">
        @csrf
        <div class="card-body">
            @if($errors->any())
                <div class="alert alert-danger">{{ $errors->first() }}</div>
            @endif
            @include('admin.tasks._form')
        </div>
        <div class="card-footer text-end">
            <button type="submit" class="btn btn-primary">Görevi Kaydet</button>
        </div>
    </form>
</details>

<!-- Liste -->
<div class="card">
    <div class="card-header">
        <h3 class="card-title">Görevler ({{ $tasks->count() }})</h3>
    </div>

    <div class="card-body border-bottom py-3">
        <form method="GET" action="{{ route('admin.tasks.index') }}" class="row g-2 align-items-center">
            <div class="col-lg-5">
                <select name="project_id" class="form-select">
                    <option value="">Tüm projeler</option>
                    @foreach($projects as $p)
                        <option value="{{ $p->id }}" {{ $projectId == $p->id ? 'selected' : '' }}>{{ \Illuminate\Support\Str::limit($p->title, 80) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-lg-3">
                <select name="status" class="form-select">
                    <option value="">Tüm durumlar</option>
                    @foreach(\App\Models\Task::STATUSES as $durum)
                        <option value="{{ $durum }}" {{ $status == $durum ? 'selected' : '' }}>{{ $durum }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-lg-4 d-flex gap-3 align-items-center">
                <label class="form-check mb-0">
                    <input type="checkbox" class="form-check-input" name="late" value="1" {{ $onlyLate ? 'checked' : '' }}>
                    <span class="form-check-label">Sadece gecikenler</span>
                </label>
                <button type="submit" class="btn btn-primary">Süz</button>
                <a href="{{ route('admin.tasks.index') }}" class="btn btn-link">Temizle</a>
            </div>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead>
                <tr>
                    <th>Görev / Proje</th>
                    <th>Sorumlu</th>
                    <th>İlerleme</th>
                    <th>Bütçe</th>
                    <th>Çıktı / Gösterge</th>
                    <th>Kanıt</th>
                    <th>Durum</th>
                    <th class="w-1">İşlemler</th>
                </tr>
            </thead>
            <tbody>
                @forelse($tasks as $task)
                    @php
                        $sim = \App\Models\Project::CURRENCIES[$task->project?->currency] ?? '';
                        $pl = (float) $task->planned_budget;
                        $ac = (float) $task->actual_spent;
                        $cikti = match($task->deliverable_status) {
                            'Onaylandı'     => 'bg-green text-green-fg',
                            'Teslim edildi' => 'bg-blue text-blue-fg',
                            'Hazırlanıyor'  => 'bg-yellow text-yellow-fg',
                            default         => 'bg-secondary text-white',
                        };
                    @endphp
                    <tr>
                        <td style="max-width:300px;">
                            <div class="font-weight-medium">{{ $task->title }}</div>
                            <div class="text-muted small">{{ \Illuminate\Support\Str::limit($task->project?->title ?? 'Proje bulunamadı', 60) }}</div>
                            <div class="small {{ $task->isOverdue() ? 'text-danger fw-bold' : 'text-muted' }}">
                                @if($task->start_date) {{ \Carbon\Carbon::parse($task->start_date)->format('d.m.Y') }} @endif
                                @if($task->start_date || $task->due_date) → @endif
                                @if($task->due_date) {{ \Carbon\Carbon::parse($task->due_date)->format('d.m.Y') }} @endif
                                @if($task->isOverdue()) (gecikti) @endif
                            </div>
                        </td>
                        <td>{{ $task->assigned_to }}</td>
                        <td style="min-width:110px;">
                            <strong>%{{ $task->progress }}</strong>
                            <div class="progress progress-xs">
                                <div class="progress-bar bg-primary" style="width: {{ $task->progress }} %"></div>
                            </div>
                        </td>
                        <td>
                            @if($pl > 0 || $ac > 0)
                                <div class="small">{{ number_format($ac, 0, ',', '.') }} / {{ number_format($pl, 0, ',', '.') }} {{ $sim }}</div>
                                @if($pl > 0)
                                    <div class="small {{ $ac > $pl ? 'text-danger fw-bold' : 'text-muted' }}">%{{ round($ac / $pl * 100) }} harcandı</div>
                                @endif
                            @else
                                -
                            @endif
                        </td>
                        <td style="max-width:240px;">
                            @if($task->deliverable)
                                <div class="small">{{ \Illuminate\Support\Str::limit($task->deliverable, 60) }}</div>
                            @endif
                            <span class="badge {{ $cikti }}">{{ $task->deliverable_status }}</span>
                            @if($task->indicator)
                                <div class="text-muted small mt-1">
                                    {{ \Illuminate\Support\Str::limit($task->indicator, 45) }}:
                                    {{ rtrim(rtrim(number_format((float) $task->indicator_actual, 2, ',', '.'), '0'), ',') }}
                                    / {{ rtrim(rtrim(number_format((float) $task->indicator_target, 2, ',', '.'), '0'), ',') }}
                                    @if(! is_null($task->indicator_percent)) (%{{ $task->indicator_percent }}) @endif
                                </div>
                            @endif
                        </td>
                        <td>
                            @if($task->evidence_collected)
                                <span class="badge bg-green text-green-fg">Toplandı</span>
                            @elseif($task->status == 'Tamamlandı')
                                <span class="badge bg-red text-red-fg">Eksik</span>
                            @else
                                <span class="badge bg-secondary text-white">Bekliyor</span>
                            @endif
                        </td>
                        <td>
                            @if($task->status == 'Tamamlandı')
                                <span class="badge bg-green text-green-fg">Tamamlandı</span>
                            @elseif($task->status == 'Devam Ediyor')
                                <span class="badge bg-blue text-blue-fg">Devam Ediyor</span>
                            @elseif($task->status == 'Ertelendi')
                                <span class="badge bg-yellow text-yellow-fg">Ertelendi</span>
                            @else
                                <span class="badge bg-secondary text-white">Yapılacak</span>
                            @endif
                        </td>
                        <td>
                            <div class="btn-list flex-nowrap">
                                <a href="{{ route('admin.tasks.edit', $task->id) }}" class="btn btn-sm btn-outline-primary">Düzenle</a>
                                <form action="{{ route('admin.tasks.destroy', $task->id) }}" method="POST" onsubmit="return confirm('Bu görevi silmek istediğinize emin misiniz?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Sil</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">Kayıtlı görev bulunamadı.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection