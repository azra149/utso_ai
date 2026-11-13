@extends('layouts.admin')

@section('title', 'Proje Bütçesi - UTSO')
@section('header', 'Detaylı Bütçe Yönetimi')

@section('content')
@php
    $p = fn ($n) => number_format((float) $n, 2, ',', '.');
    $rozet = ['uyari' => 'bg-orange-lt', 'bilgi' => 'bg-blue-lt', 'tamam' => 'bg-green-lt'];
    $isaret = ['uyari' => '⚠', 'bilgi' => 'ℹ', 'tamam' => '✔'];
@endphp

@if($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

<div class="card mb-3">
    <div class="card-body d-flex justify-content-between flex-wrap gap-2 align-items-center">
        <div>
            <h3 class="mb-1">{{ $project->title }}</h3>
            <div class="text-muted small">{{ $project->program }} · Yönetici: {{ $project->manager }} · Aşama: {{ $project->stage }}</div>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.projects.edit', $project->id) }}" class="btn btn-sm btn-outline-primary">Proje bilgileri</a>
            <a href="{{ route('admin.projects.gates', $project->id) }}" class="btn btn-sm btn-outline-info">Kapılar</a>
            <a href="{{ route('admin.projects.index') }}" class="btn btn-sm btn-outline-secondary">Projeler</a>
        </div>
    </div>
</div>

<div class="row row-cards mb-3">
    <div class="col-sm-6 col-lg-3"><div class="card card-sm"><div class="card-body">
        <div class="h2 mb-0">{{ $p($project->budget) }} {{ $sembol }}</div><div class="text-muted">Proje bütçesi</div>
    </div></div></div>
    <div class="col-sm-6 col-lg-3"><div class="card card-sm"><div class="card-body">
        <div class="h2 mb-0">{{ $p($toplam) }} {{ $sembol }}</div><div class="text-muted">Kalemler toplamı</div>
    </div></div></div>
    <div class="col-sm-6 col-lg-3"><div class="card card-sm"><div class="card-body">
        <div class="h2 mb-0">{{ $p($uygunToplam) }} {{ $sembol }}</div><div class="text-muted">Uygun maliyet toplamı</div>
    </div></div></div>
    <div class="col-sm-6 col-lg-3"><div class="card card-sm"><div class="card-body">
        <div class="h2 mb-0">{{ is_null($esOrani) ? '—' : '%' . $esOrani }}</div><div class="text-muted">Eş finansman oranı</div>
    </div></div></div>
</div>

<div class="card mb-3">
    <div class="card-header"><h3 class="card-title">Bütçe kontrolleri</h3></div>
    <div class="list-group list-group-flush">
        @forelse($kontroller as [$tur, $baslik, $metin])
            <div class="list-group-item d-flex gap-2 align-items-start">
                <span class="badge {{ $rozet[$tur] }}">{{ $isaret[$tur] }} {{ $baslik }}</span>
                <span class="small">{{ $metin }}</span>
            </div>
        @empty
            <div class="list-group-item text-muted">Kontrol edilecek veri yok.</div>
        @endforelse
    </div>
</div>

<div class="row row-cards mb-3">
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header"><h3 class="card-title">Kategoriye göre</h3></div>
            <div class="table-responsive"><table class="table table-vcenter card-table">
                <tbody>
                @forelse($kategoriler as $ad => $k)
                    <tr><td>{{ $ad }} <span class="text-muted small">({{ $k['adet'] }})</span></td>
                        <td class="text-end">{{ $p($k['toplam']) }}</td>
                        <td class="text-end small text-muted">{{ $toplam > 0 ? '%' . round($k['toplam'] / $toplam * 100) : '' }}</td></tr>
                @empty
                    <tr><td class="text-muted">Henüz kalem yok.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header"><h3 class="card-title">Finansman kaynağına göre</h3></div>
            <div class="table-responsive"><table class="table table-vcenter card-table">
                <tbody>
                @forelse($kaynaklar as $ad => $t)
                    <tr><td>{{ $ad }}</td><td class="text-end">{{ $p($t) }}</td>
                        <td class="text-end small text-muted">{{ $toplam > 0 ? '%' . round($t / $toplam * 100) : '' }}</td></tr>
                @empty
                    <tr><td class="text-muted">Henüz kalem yok.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header"><h3 class="card-title">Partner bazlı bütçe</h3></div>
            <div class="table-responsive"><table class="table table-vcenter card-table">
                <thead><tr><th>Kurum</th><th class="text-end">Kalemler</th><th class="text-end">Pay</th></tr></thead>
                <tbody>
                    <tr><td>TSO / doğrudan</td><td class="text-end">{{ $p($tsoToplam) }}</td><td class="text-end">—</td></tr>
                @foreach($ortakSatirlari as $o)
                    <tr class="{{ !is_null($o['pay']) && $o['toplam'] > $o['pay'] ? 'table-warning' : '' }}">
                        <td>{{ $o['ad'] }}<div class="text-muted small">{{ $o['rol'] }}</div></td>
                        <td class="text-end">{{ $p($o['toplam']) }}</td>
                        <td class="text-end">{{ is_null($o['pay']) ? '—' : $p($o['pay']) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
        </div>
    </div>
</div>

<div class="card mb-3">
        <div class="card-header d-flex justify-content-between">
        <h3 class="card-title">Faaliyet ve bütçe uyumu</h3>
        @hasanyrole('super-admin|yonetici|uzman|mali-idari')
            <form action="{{ route('admin.projects.budget.sync', $project->id) }}" method="POST" onsubmit="return confirm('Kalemlere bağlı faaliyetlerin planlanan bütçesi, uygun maliyet kalemlerinin toplamıyla değiştirilsin mi?');">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-primary">Faaliyet tutarlarını kalemlerden güncelle</button>
            </form>
        @endhasanyrole
    </div>
    <div class="table-responsive"><table class="table table-vcenter card-table">
        <thead><tr><th>Faaliyet</th><th class="text-end">Faaliyet sayfasındaki bütçe</th><th class="text-end">Bütçe kalemlerinden</th><th class="text-end">Kalem sayısı</th><th></th></tr></thead>
        <tbody>
        @forelse($faaliyetSatirlari as $f)
            <tr>
                <td>{{ \Illuminate\Support\Str::limit($f['ad'], 60) }}</td>
                <td class="text-end">{{ $p($f['faaliyet']) }}</td>
                <td class="text-end">{{ $p($f['kalem']) }}</td>
                <td class="text-end">{{ $f['adet'] }}</td>
                <td>
                    @if($f['adet'] === 0)
                        <span class="badge bg-orange-lt">Kalem yok</span>
                    @elseif(abs($f['faaliyet'] - $f['kalem']) > 0.01)
                        <span class="badge bg-yellow-lt">Tutarlar farklı</span>
                    @else
                        <span class="badge bg-green-lt">Uyumlu</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="text-muted">Projeye bağlı faaliyet yok.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>

<div class="card mb-3">
    <div class="card-header"><h3 class="card-title">Bütçe kalemleri</h3></div>
    <div class="table-responsive"><table class="table table-vcenter card-table">
                <thead><tr><th>Kategori</th><th>Gider</th><th>Faaliyet</th><th>Kurum</th><th class="text-end">Miktar × birim maliyet</th><th class="text-end">Toplam</th><th class="text-end">Ödenen</th><th>Kaynak</th><th></th></tr></thead>
        <tbody>
        @forelse($items as $i)
            <tr class="{{ $i->eligible ? '' : 'table-secondary' }}">
                <td class="small">{{ $i->category }}</td>
                <td>{{ \Illuminate\Support\Str::limit($i->description, 55) }}
                    @unless($i->eligible)<div class="text-danger small">Uygun değil: {{ $i->ineligible_reason }}</div>@endunless
                    @if($i->other_funding)<div class="text-orange small">Çifte finansman notu: {{ $i->other_funding }}</div>@endif
                </td>
                <td class="small">{{ $i->task ? \Illuminate\Support\Str::limit($i->task->title, 30) : '—' }}</td>
                <td class="small">{{ $i->projectPartner ? ($i->projectPartner->partner->name ?? 'Ortak') : 'TSO' }}</td>
                <td class="text-end small">{{ rtrim(rtrim(number_format((float) $i->quantity, 2, ',', '.'), '0'), ',') }} {{ $i->unit }} × {{ $p($i->unit_cost) }}</td>
                                <td class="text-end"><strong>{{ $p($i->total_cost) }}</strong></td>
                <td class="text-end small">{{ $p($i->payments->where('status', 'Ödendi')->sum('amount')) }}</td>
                <td class="small">{{ $i->funding_source }}</td>
                <td class="text-end">
                    @hasanyrole('super-admin|yonetici|uzman|mali-idari')
                        <div class="btn-list flex-nowrap">
                            <a href="{{ route('admin.budget.edit', $i->id) }}" class="btn btn-sm btn-outline-primary">Düzenle</a>
                            <form action="{{ route('admin.budget.destroy', $i->id) }}" method="POST" onsubmit="return confirm('Bu bütçe kalemi silinsin mi?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">Sil</button>
                            </form>
                        </div>
                    @endhasanyrole
                </td>
            </tr>
        @empty
            <tr><td colspan="9" class="text-muted">Henüz bütçe kalemi eklenmemiş.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>

@hasanyrole('super-admin|yonetici|uzman|mali-idari')
<div class="card mb-3">
    <div class="card-header"><h3 class="card-title">Yeni bütçe kalemi</h3></div>
    <form method="POST" action="{{ route('admin.projects.budget.store', $project->id) }}">
        @csrf
        <div class="card-body">
            @include('admin.projects._budget_item_form', ['item' => null])
        </div>
        <div class="card-footer text-end"><button type="submit" class="btn btn-primary">Kalemi ekle</button></div>
    </form>
</div>
@endhasanyrole
@endsection