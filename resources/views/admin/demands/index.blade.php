@extends('layouts.admin')

@section('title', 'İhtiyaç & Talep Havuzu - UTSO')
@section('header', 'İhtiyaç & Talep Havuzu')

@section('content')

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

<details class="card mb-3" {{ $errors->any() ? 'open' : '' }}>
    <summary class="card-header" style="cursor:pointer;">
        <h3 class="card-title">+ Yeni İhtiyaç / Talep Ekle</h3>
    </summary>
    <form action="{{ route('admin.demands.store') }}" method="POST">
        @csrf
        <div class="card-body">
            @if($errors->any())
                <div class="alert alert-danger">{{ $errors->first() }}</div>
            @endif
            @include('admin.demands._form')
        </div>
        <div class="card-footer text-end">
            <button type="submit" class="btn btn-primary">Havuza Ekle</button>
        </div>
    </form>
</details>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">TSO Problem ve İhtiyaç Havuzu ({{ $demands->count() }})</h3>
    </div>
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead>
                <tr>
                    <th>Problem / İhtiyaç</th>
                    <th>Kaynak</th>
                    <th>Sektör / Hedef Grup</th>
                    <th>Öncelik</th>
                    <th>Potansiyel</th>
                    <th>Muhtemel Fon</th>
                    <th>Kapı 0</th>
                    <th class="w-1">İşlemler</th>
                </tr>
            </thead>
            <tbody>
                @forelse($demands as $demand)
                    @php $puan = $demand->project_potential; @endphp
                    <tr>
                        <td style="max-width:300px;">
                            <div class="font-weight-medium">{{ $demand->title }}</div>
                            @if($demand->expected_impact)
                                <div class="text-muted small">Etki: {{ \Illuminate\Support\Str::limit($demand->expected_impact, 70) }}</div>
                            @endif
                        </td>
                        <td>{{ $demand->source }}</td>
                        <td>
                            {{ $demand->sector }}
                            <div class="text-muted small">{{ $demand->target_group }}</div>
                        </td>
                        <td>
                            @if($demand->priority == 'Kritik')
                                <span class="badge bg-red text-red-fg">Kritik</span>
                            @elseif($demand->priority == 'Yüksek')
                                <span class="badge bg-orange text-orange-fg">Yüksek</span>
                            @elseif($demand->priority == 'Orta')
                                <span class="badge bg-yellow text-yellow-fg">Orta</span>
                            @else
                                <span class="badge bg-blue text-blue-fg">Düşük</span>
                            @endif
                        </td>
                        <td>
                            @if(is_null($puan))
                                -
                            @elseif($puan >= 70)
                                <span class="badge bg-green text-green-fg">{{ $puan }}</span>
                            @elseif($puan >= 40)
                                <span class="badge bg-yellow text-yellow-fg">{{ $puan }}</span>
                            @else
                                <span class="badge bg-red text-red-fg">{{ $puan }}</span>
                            @endif
                        </td>
                                                <td>{{ $demand->potential_funding_source ?: '-' }}</td>
                        <td>
                            @php $durumRenk = ['Beklemede' => 'bg-secondary text-secondary-fg', 'Kabul' => 'bg-green text-green-fg', 'Ret' => 'bg-red text-red-fg', 'Revizyon' => 'bg-yellow text-yellow-fg'][$demand->status] ?? 'bg-secondary text-secondary-fg'; @endphp
                            <span class="badge {{ $durumRenk }}">{{ $demand->status }}</span>
                            @if(!is_null($demand->priority_score))
                                <div class="small text-muted">Puan: {{ $demand->priority_score }}</div>
                            @endif
                        </td>
                        <td>
                            <div class="btn-list flex-nowrap">
                                <a href="{{ route('admin.demands.decision', $demand->id) }}" class="btn btn-sm btn-outline-info">Kapı 0</a>
                                <a href="{{ route('admin.demands.edit', $demand->id) }}" class="btn btn-sm btn-outline-primary">Düzenle</a>
                                <form action="{{ route('admin.demands.destroy', $demand->id) }}" method="POST" onsubmit="return confirm('Bu kaydı silmek istediğinize emin misiniz?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Sil</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">Henüz havuza kaydedilmiş bir ihtiyaç bulunmuyor.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection