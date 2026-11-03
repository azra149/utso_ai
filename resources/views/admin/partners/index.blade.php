@extends('layouts.admin')

@section('title', 'Proje Ortakları - UTSO')
@section('header', 'Proje Ortakları')

@section('content')

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif
@if($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

<!-- Özet -->
<div class="row row-cards mb-3">
    <div class="col-6 col-lg-3">
        <div class="card"><div class="card-body">
            <div class="subheader">Ortak Kuruluş</div>
            <div class="h1 mb-0">{{ $stats['ortak'] }}</div>
        </div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card"><div class="card-body">
            <div class="subheader">Ülke</div>
            <div class="h1 mb-0">{{ $stats['ulke'] }}</div>
        </div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card"><div class="card-body">
            <div class="subheader">Teyit Bekleyen</div>
            <div class="h1 mb-0 text-primary">{{ $stats['bekleyen'] }}</div>
        </div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card"><div class="card-body">
            <div class="subheader">Belgesi Eksik</div>
            <div class="h1 mb-0 text-danger">{{ $stats['eksik'] }}</div>
        </div></div>
    </div>
</div>

<!-- Yeni ortak kuruluş -->
<details class="card mb-3" {{ old('name') ? 'open' : '' }}>
    <summary class="card-header" style="cursor:pointer;">
        <h3 class="card-title">+ Yeni Ortak Kuruluş Ekle</h3>
    </summary>
    <form action="{{ route('admin.partners.store') }}" method="POST">
        @csrf
        <div class="card-body">
            @include('admin.partners._form', ['partner' => null])
        </div>
        <div class="card-footer text-end">
            <button type="submit" class="btn btn-primary">Kuruluşu Kaydet</button>
        </div>
    </form>
</details>

<!-- Ortak havuzu -->
<div class="card mb-4">
    <div class="card-header">
        <h3 class="card-title">Ortak Kuruluş Havuzu ({{ $partners->count() }})</h3>
    </div>
    <div class="card-body border-bottom py-3">
        <form method="GET" action="{{ route('admin.partners.index') }}" class="row g-2">
            <input type="hidden" name="project_id" value="{{ $projectId }}">
            <div class="col-lg-4">
                <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Kuruluş, sektör veya uzmanlık ara...">
            </div>
            <div class="col-lg-3">
                <select name="country" class="form-select">
                    <option value="">Tüm ülkeler</option>
                    <option value="__none" {{ $country === '__none' ? 'selected' : '' }}>Ülkesi girilmemiş</option>
                    @foreach($countries as $u)
                        <option value="{{ $u }}" {{ $country == $u ? 'selected' : '' }}>{{ $u }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-lg-3">
                <select name="type" class="form-select">
                    <option value="">Tüm türler</option>
                    @foreach(\App\Models\Partner::TYPES as $tur)
                        <option value="{{ $tur }}" {{ $type == $tur ? 'selected' : '' }}>{{ $tur }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-lg-2">
                <button type="submit" class="btn btn-primary">Süz</button>
                <a href="{{ route('admin.partners.index') }}" class="btn btn-link">Temizle</a>
            </div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead>
                <tr>
                    <th>Kuruluş</th>
                    <th>Ülke</th>
                    <th>Kapasite</th>
                    <th>Projeler</th>
                    <th class="w-1">İşlemler</th>
                </tr>
            </thead>
            <tbody>
                @forelse($partners as $ortak)
                    @php $skor = $ortak->score; @endphp
                    <tr>
                        <td style="max-width:380px;">
                            <div class="font-weight-medium">{{ $ortak->name }}</div>
                            <div class="text-muted small">{{ $ortak->org_type ?: 'Tür girilmemiş' }}{{ $ortak->sector ? ' · ' . $ortak->sector : '' }}</div>
                            @if($ortak->expertise || $ortak->previous_projects || $ortak->contact_person || $ortak->email)
                                <details>
                                    <summary class="small text-primary" style="cursor:pointer;">Ayrıntılar</summary>
                                    @if($ortak->expertise)<div class="small mt-1"><strong>Uzmanlık:</strong> {{ $ortak->expertise }}</div>@endif
                                    @if($ortak->target_group)<div class="small"><strong>Hedef grup:</strong> {{ $ortak->target_group }}</div>@endif
                                    @if($ortak->previous_projects)<div class="small"><strong>Önceki projeler:</strong> {{ $ortak->previous_projects }}</div>@endif
                                    @if($ortak->contact_person || $ortak->email || $ortak->phone)
                                        <div class="small"><strong>İletişim:</strong> {{ collect([$ortak->contact_person, $ortak->email, $ortak->phone])->filter()->implode(' · ') }}</div>
                                    @endif
                                </details>
                            @endif
                        </td>
                        <td>{{ $ortak->country ?: '-' }}</td>
                        <td>
                            @if(is_null($skor))
                                <span class="text-muted small">Değerlendirilmedi</span>
                            @elseif($skor >= 70)
                                <span class="badge bg-green text-green-fg">{{ $skor }}</span>
                            @elseif($skor >= 40)
                                <span class="badge bg-yellow text-yellow-fg">{{ $skor }}</span>
                            @else
                                <span class="badge bg-red text-red-fg">{{ $skor }}</span>
                            @endif
                        </td>
                        <td style="max-width:300px;">
                            @if($ortak->assignments_count)
                                <details>
                                    <summary class="small" style="cursor:pointer;">{{ $ortak->assignments_count }} proje</summary>
                                    @foreach($ortak->assignments as $atama)
                                        <div class="small text-muted">· {{ \Illuminate\Support\Str::limit($atama->project?->title, 70) }}</div>
                                    @endforeach
                                </details>
                            @else
                                <span class="text-muted small">-</span>
                            @endif
                        </td>
                        <td>
                            <div class="btn-list flex-nowrap">
                                <a href="{{ route('admin.partners.edit', $ortak->id) }}" class="btn btn-sm btn-outline-primary">Düzenle</a>
                                <form action="{{ route('admin.partners.destroy', $ortak->id) }}" method="POST" onsubmit="return confirm('Bu kuruluş ve projelerdeki ortaklık kayıtları silinecek. Emin misiniz?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Sil</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">Kayıtlı ortak kuruluş bulunamadı.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Proje - Ortak Görev Matrisi -->
<div id="matris"></div>

<details class="card mb-3" {{ old('partner_id') ? 'open' : '' }}>
    <summary class="card-header" style="cursor:pointer;">
        <h3 class="card-title">+ Projeye Ortak Ekle (Görev Matrisi)</h3>
    </summary>
    <form action="{{ route('admin.project_partners.store') }}" method="POST">
        @csrf
        <div class="card-body">
            @include('admin.project_partners._form', ['projectPartner' => null])
        </div>
        <div class="card-footer text-end">
            <button type="submit" class="btn btn-primary">Ortaklığı Kaydet</button>
        </div>
    </form>
</details>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Proje – Ortak Görev Matrisi ({{ $assignments->count() }})</h3>
    </div>
    <div class="card-body border-bottom py-3">
        <form method="GET" action="{{ route('admin.partners.index') }}#matris" class="row g-2">
            <input type="hidden" name="q" value="{{ $q }}">
            <input type="hidden" name="country" value="{{ $country }}">
            <input type="hidden" name="type" value="{{ $type }}">
            <div class="col-lg-8">
                <select name="project_id" class="form-select">
                    <option value="">Tüm projeler (eksik işi olanlar önce)</option>
                    @foreach($projects as $pr)
                        <option value="{{ $pr->id }}" {{ $projectId == $pr->id ? 'selected' : '' }}>{{ \Illuminate\Support\Str::limit($pr->title, 90) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-lg-4">
                <button type="submit" class="btn btn-primary">Göster</button>
                <a href="{{ route('admin.partners.index') }}#matris" class="btn btn-link">Temizle</a>
            </div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead>
                <tr>
                    <th>Proje</th>
                    <th>Ortak</th>
                    <th>Rol / İş Paketleri</th>
                    <th>Bütçe Payı</th>
                    <th>Aşama</th>
                    <th>Belgeler</th>
                    <th class="w-1">İşlemler</th>
                </tr>
            </thead>
            <tbody>
                @forelse($assignments as $a)
                    @php
                        $sim = \App\Models\Project::CURRENCIES[$a->project?->currency] ?? '';
                        $asama = match($a->status) {
                            'Teyit edildi' => 'bg-green text-green-fg',
                            'Ayrıldı'      => 'bg-red text-red-fg',
                            'Aday'         => 'bg-secondary text-white',
                            'Değerlendirildi' => 'bg-blue text-blue-fg',
                            default        => 'bg-yellow text-yellow-fg',
                        };
                        $belge = match($a->documents_status) {
                            'Tamam'  => 'bg-green text-green-fg',
                            'Kısmen' => 'bg-yellow text-yellow-fg',
                            default  => 'bg-red text-red-fg',
                        };
                    @endphp
                    <tr>
                        <td style="max-width:280px;">
                            <div class="small">{{ \Illuminate\Support\Str::limit($a->project?->title, 75) }}</div>
                        </td>
                        <td>
                            <div class="font-weight-medium">{{ $a->partner?->name }}</div>
                            <div class="text-muted small">{{ $a->partner?->country ?: '' }}</div>
                        </td>
                        <td style="max-width:260px;">
                            <div class="small fw-bold">{{ $a->role }}</div>
                            @if($a->work_packages)<div class="text-muted small">{{ \Illuminate\Support\Str::limit($a->work_packages, 80) }}</div>@endif
                        </td>
                        <td>{{ $a->budget_share !== null ? number_format((float) $a->budget_share, 0, ',', '.') . ' ' . $sim : '-' }}</td>
                        <td><span class="badge {{ $asama }}">{{ $a->status }}</span></td>
                        <td><span class="badge {{ $belge }}">{{ $a->documents_status }}</span></td>
                        <td>
                            <div class="btn-list flex-nowrap">
                                <a href="{{ route('admin.project_partners.edit', $a->id) }}" class="btn btn-sm btn-outline-primary">Düzenle</a>
                                <form action="{{ route('admin.project_partners.destroy', $a->id) }}" method="POST" onsubmit="return confirm('Bu ortaklık kaydı silinsin mi?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Sil</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">Henüz ortaklık kaydı yok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection