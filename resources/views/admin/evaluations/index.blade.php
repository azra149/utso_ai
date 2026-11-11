@extends('layouts.admin')

@section('title', 'Ön Değerlendirme (GO / NO-GO) - UTSO')
@section('header', 'Proje Ön Değerlendirme (GO / NO-GO)')

@section('content')

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

<details class="card mb-3" {{ $errors->any() ? 'open' : '' }}>
    <summary class="card-header" style="cursor:pointer;">
        <h3 class="card-title">+ Yeni Ön Değerlendirme Formu</h3>
    </summary>
    <form action="{{ route('admin.evaluations.store') }}" method="POST">
        @csrf
        <div class="card-body">
            @if($errors->any())
                <div class="alert alert-danger">{{ $errors->first() }}</div>
            @endif
            @include('admin.evaluations._form')
        </div>
        <div class="card-footer text-end">
            <button type="submit" class="btn btn-primary">Değerlendirmeyi Kaydet</button>
        </div>
    </form>
</details>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Değerlendirme Kayıtları ({{ $evaluations->count() }})</h3>
    </div>
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead>
                <tr>
                    <th>Proje / Fikir</th>
                    <th>Değerlendiren</th>
                    <th>Puan</th>
                    <th>Sistem Önerisi</th>
                    <th>Karar</th>
                    <th>Yönetim Onayı</th>
                    <th class="w-1">İşlemler</th>
                </tr>
            </thead>
            <tbody>
                @forelse($evaluations as $eval)
                    <tr>
                        <td style="max-width:300px;">
                            <div class="font-weight-medium">{{ $eval->project_title }}</div>
                            @if($eval->fundingCall)
                                <div class="text-muted small">Çağrı: {{ $eval->fundingCall->title }}</div>
                            @endif
                            @if($eval->decision_reason)
                                <div class="text-muted small">Gerekçe: {{ \Illuminate\Support\Str::limit($eval->decision_reason, 80) }}</div>
                            @endif
                        </td>
                        <td>{{ $eval->evaluator }}</td>
                        <td>
                            @if(is_null($eval->score))
                                -
                            @elseif($eval->score >= 75)
                                <span class="badge bg-green text-green-fg">{{ $eval->score }}</span>
                            @elseif($eval->score >= 50)
                                <span class="badge bg-yellow text-yellow-fg">{{ $eval->score }}</span>
                            @else
                                <span class="badge bg-red text-red-fg">{{ $eval->score }}</span>
                            @endif
                        </td>
                        <td class="text-muted small">{{ $eval->suggestion ?? '-' }}</td>
                        <td>
                            @if($eval->decision == 'GO')
                                <span class="badge bg-green text-green-fg">GO</span>
                            @elseif($eval->decision == 'NO-GO')
                                <span class="badge bg-red text-red-fg">NO-GO</span>
                            @else
                                <span class="badge bg-yellow text-yellow-fg">{{ $eval->decision }}</span>
                            @endif
                        </td>
                        <td>
                            @if($eval->approval_status == 'Onaylandı')
                                <span class="badge bg-green text-green-fg">Onaylandı</span>
                            @elseif($eval->approval_status == 'Reddedildi')
                                <span class="badge bg-red text-red-fg">Reddedildi</span>
                            @else
                                <span class="badge bg-secondary text-white">Onay Bekliyor</span>
                            @endif
                        </td>
                        <td>
                            <div class="btn-list flex-nowrap">
                                                                @hasanyrole('super-admin|yonetici|uzman')
                                    @if($eval->project)
                                        <a href="{{ route('admin.projects.edit', $eval->project->id) }}" class="btn btn-sm btn-outline-success">Projeye git</a>
                                    @elseif($eval->decision === 'GO' && $eval->approval_status === 'Onaylandı')
                                        <form action="{{ route('admin.evaluations.project', $eval->id) }}" method="POST" onsubmit="return confirm('Bu değerlendirmeden yeni bir proje oluşturulsun mu?');">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-success">Proje oluştur</button>
                                        </form>
                                    @endif
                                @endhasanyrole
                                <a href="{{ route('admin.evaluations.edit', $eval->id) }}" class="btn btn-sm btn-outline-primary">Düzenle</a>
                                <form action="{{ route('admin.evaluations.destroy', $eval->id) }}" method="POST" onsubmit="return confirm('Bu kaydı silmek istediğinize emin misiniz?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Sil</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Henüz değerlendirme kaydı yok.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection