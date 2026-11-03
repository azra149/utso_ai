@extends('layouts.admin')

@section('title', 'Ana Dashboard - UTSO Proje Yönetim Sistemi')
@section('header', 'UTSO Proje ve Talep Yönetim Kontrol Merkezi')

@section('content')
<!-- Özet İstatistik Kartları -->
<div class="row row-cards mb-4">
    <div class="col-sm-6 col-lg-3">
        <div class="card card-sm">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-auto">
                        <span class="bg-blue text-white avatar">
                            <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 3l8 4.5l0 9l-8 4.5l-8 -4.5l0 -9l8 -4.5" /></svg>
                        </span>
                    </div>
                    <div class="col">
                        <div class="font-weight-medium">İhtiyaç & Talep Havuzu</div>
                        <div class="text-muted">{{ $totalDemands }} Kayıtlı Talep</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-lg-3">
        <div class="card card-sm">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-auto">
                        <span class="bg-yellow text-white avatar">
                            <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M9 5h-2a2 2 0 0 0 -2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2 -2v-12a2 2 0 0 0 -2 -2h-2" /></svg>
                        </span>
                    </div>
                    <div class="col">
                        <div class="font-weight-medium">Fon & Ön Değerlendirme</div>
                        <div class="text-muted">{{ $totalFundingCalls }} Fon / {{ $totalEvaluations }} Değerlendirme</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-lg-3">
        <div class="card card-sm">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-auto">
                        <span class="bg-green text-white avatar">
                            <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M17 8v-3a1 1 0 0 0 -1 -1h-10a1 1 0 0 0 -1 1v12a1 1 0 0 0 1 1h3" /><path d="M19 12v6a1 1 0 0 1 -1 1h-6a1 1 0 0 1 -1 -1v-6a1 1 0 0 1 1 -1h6a1 1 0 0 1 1 1z" /></svg>
                        </span>
                    </div>
                    <div class="col">
                        <div class="font-weight-medium">Proje Portföy Bütçesi</div>
                        <div class="text-muted">{{ number_format($totalBudget, 0, ',', '.') }} TL (yalnızca TL bütçeliler · {{ $totalProjects }} Proje)</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-lg-3">
        <div class="card card-sm">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-auto">
                        <span class="bg-purple text-white avatar">
                            <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M5 12l5 5l10 -10" /></svg>
                        </span>
                    </div>
                    <div class="col">
                        <div class="font-weight-medium">Görevler & Hafıza</div>
                        <div class="text-muted">{{ $completedTasks }}/{{ $totalTasks }} Görev - {{ $totalKnowledge }} Doküman</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- GÖRSEL GRAFİKLER ALANI -->
<div class="row row-cards mb-4">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Proje Aşama Dağılımı</h3>
            </div>
            <div class="card-body">
                <div id="chart-project-stages" style="min-height: 250px;"></div>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Görev İlerleme & Durum Dağılımı</h3>
            </div>
            <div class="card-body">
                <div id="chart-task-status" style="min-height: 250px;"></div>
            </div>
        </div>
    </div>
</div>

<!-- Alt Tablolar ve Özetler -->
<div class="row row-cards">
    <!-- Son Projeler -->
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header justify-content-between">
                <h3 class="card-title">Son Eklenen Projeler</h3>
                <a href="{{ route('admin.projects.index') }}" class="btn btn-sm btn-link">Tümünü Gör &rarr;</a>
            </div>
            <div class="table-responsive">
                <table class="table table-vcenter card-table">
                    <thead>
                        <tr>
                            <th>Proje Adı</th>
                            <th>Yönetici</th>
                            <th>Aşama</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentProjects as $project)
                            <tr>
                                <td>{{ $project->title }}</td>
                                <td class="text-muted">{{ $project->manager }}</td>
                                <td><span class="badge bg-blue text-blue-fg">{{ $project->stage }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center text-muted py-3">Henüz proje kaydı yok.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Son Görevler -->
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header justify-content-between">
                <h3 class="card-title">Son İlerlemeler & Görevler</h3>
                <a href="{{ route('admin.tasks.index') }}" class="btn btn-sm btn-link">Tümünü Gör &rarr;</a>
            </div>
            <div class="table-responsive">
                <table class="table table-vcenter card-table">
                    <thead>
                        <tr>
                            <th>Görev / Proje</th>
                            <th>Sorumlu</th>
                            <th>Durum</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentTasks as $task)
                            <tr>
                                <td>
                                    <div>{{ $task->title }}</div>
                                    <small class="text-muted">{{ $task->project->title ?? 'Genel' }}</small>
                                </td>
                                <td class="text-muted">{{ $task->assigned_to }}</td>
                                <td><span class="badge bg-green text-green-fg">{{ $task->status }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center text-muted py-3">Henüz görev kaydı yok.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<!-- ApexCharts Script Entegrasyonu -->
<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
<script>
document.addEventListener("DOMContentLoaded", function () {
    // Proje Aşamaları Dinamik Veri (Donut Chart)
    var stageLabels = JSON.parse('{!! json_encode($stageData->keys()) !!}');
    var stageValues = JSON.parse('{!! json_encode($stageData->values()) !!}');

    var chartProjectStages = new ApexCharts(document.querySelector("#chart-project-stages"), {
        chart: { type: 'donut', height: 260 },
        series: stageValues.length > 0 ? stageValues : [0],
        labels: stageLabels.length > 0 ? stageLabels : ['Veri Yok'],
        colors: ['#206bc4', '#4299e1', '#2fb344', '#f59f00', '#d63939'],
        legend: { position: 'bottom' }
    });
    chartProjectStages.render();

    // Görev Durumu Dinamik Veri (Bar Chart)
    var taskLabels = JSON.parse('{!! json_encode($taskStatusData->keys()) !!}');
    var taskValues = JSON.parse('{!! json_encode($taskStatusData->values()) !!}');

    var chartTaskStatus = new ApexCharts(document.querySelector("#chart-task-status"), {
        chart: { type: 'bar', height: 260, toolbar: { show: false } },
        series: [{ name: 'Görev Sayısı', data: taskValues.length > 0 ? taskValues : [0] }],
        xaxis: { categories: taskLabels.length > 0 ? taskLabels : ['Veri Yok'] },
        colors: ['#206bc4'],
        plotOptions: { bar: { borderRadius: 4, horizontal: false } }
    });
    chartTaskStatus.render();
});
</script>
@endpush