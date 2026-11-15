@extends('layouts.admin')

@section('title', 'Raporlar - UTSO')
@section('header', 'Raporlar')

@section('content')
<div class="row row-cards">
    <div class="col-12">
        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        <div class="card">
            <div class="card-body">
                <h3 class="card-title">C. Yönetim Raporu (tüm portföy)</h3>
                <p class="text-muted">
                    Genel ilerleme, kritik riskler, gecikmeler, bütçe sapmaları, partner sorunları ve karar bekleyen konular.
                </p>
                <a href="{{ route('admin.reports.management') }}" class="btn btn-primary">Yönetim raporunu aç</a>
            </div>
        </div>
    </div>

    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Proje raporları (A. Teknik ve B. Finansal)</h3>
                <div class="card-actions">
                    <form method="GET" class="d-flex gap-2">
                        <select name="asama" class="form-select form-select-sm">
                            <option value="">Tüm aşamalar</option>
                            @foreach(\App\Models\Project::STAGES as $a)
                                <option value="{{ $a }}" {{ $asama === $a ? 'selected' : '' }}>{{ $a }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn btn-sm btn-outline-primary">Filtrele</button>
                    </form>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-vcenter card-table">
                    <thead>
                        <tr><th>Proje</th><th>Aşama</th><th>Yönetici</th><th class="w-1"></th></tr>
                    </thead>
                    <tbody>
                        @forelse($projeler as $p)
                            <tr>
                                <td>{{ $p->title }}</td>
                                <td><span class="badge bg-blue-lt">{{ $p->stage }}</span></td>
                                <td>{{ $p->manager }}</td>
                                <td class="text-nowrap">
                                    <a href="{{ route('admin.reports.technical', $p->id) }}" class="btn btn-sm btn-outline-primary">Teknik</a>
                                    <a href="{{ route('admin.reports.financial', $p->id) }}" class="btn btn-sm btn-outline-success">Finansal</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-muted">Proje bulunamadı.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection