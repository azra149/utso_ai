@extends('layouts.admin')

@section('title', 'Yönetim Kontrol Merkezi - UTSO')
@section('header', 'Yönetim Kontrol Merkezi: Proje Departmanı Takip Paneli')

@section('content')
@php
    $rozet = function ($kalan) {
        if ($kalan < 0) {
            return '<span class="badge bg-red-lt">' . abs($kalan) . ' gün gecikti</span>';
        }
        if ($kalan <= 3) {
            return '<span class="badge bg-orange-lt">' . ($kalan === 0 ? 'Bugün' : $kalan . ' gün kaldı') . '</span>';
        }

        return '<span class="badge bg-secondary-lt">' . $kalan . ' gün kaldı</span>';
    };
    $para = fn ($n) => number_format((float) $n, 0, ',', '.');
    $sembol = \App\Models\Project::CURRENCIES;
@endphp

{{-- Özet kartları --}}
<div class="row row-cards mb-3">
    <div class="col-sm-6 col-lg-3">
        <div class="card card-sm"><div class="card-body">
            <div class="h1 mb-0 {{ $gecikenSayisi ? 'text-red' : '' }}">{{ $gecikenSayisi }}</div>
            <div class="text-muted">Geciken faaliyet</div>
        </div></div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="card card-sm"><div class="card-body">
            <div class="h1 mb-0">{{ $yaklasanSayisi }}</div>
            <div class="text-muted">14 gün içinde biten faaliyet</div>
        </div></div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="card card-sm"><div class="card-body">
            <div class="h1 mb-0 {{ $riskSayisi ? 'text-orange' : '' }}">{{ $riskSayisi }}</div>
            <div class="text-muted">Yüksek/kritik açık risk</div>
        </div></div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="card card-sm"><div class="card-body">
            <div class="h1 mb-0 {{ $kararlar->count() ? 'text-yellow' : '' }}">{{ $kararlar->count() }}</div>
            <div class="text-muted">Yönetim kararı bekleyen</div>
        </div></div>
    </div>
</div>

<div class="row row-cards mb-3">
    {{-- Yönetim kararı bekleyenler --}}
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><h3 class="card-title">Yönetim kararı bekleyenler</h3></div>
            <div class="table-responsive">
                <table class="table table-vcenter card-table">
                    <thead><tr><th>Tür</th><th>Kayıt</th><th>Bekleme</th><th></th></tr></thead>
                    <tbody>
                    @forelse($kararlar as $k)
                        <tr>
                            <td class="small">{{ $k['tur'] }}</td>
                            <td>{{ \Illuminate\Support\Str::limit($k['ad'], 45) }}</td>
                            <td class="small">{{ $k['bekleme'] }} gün</td>
                            <td class="text-end"><a href="{{ $k['link'] }}" class="btn btn-sm btn-outline-primary">Aç</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-muted">Onay bekleyen kayıt yok.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Yaklaşan çağrılar --}}
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><h3 class="card-title">Önümüzdeki 30 günde kapanan çağrılar</h3></div>
            <div class="table-responsive">
                <table class="table table-vcenter card-table">
                        <thead><tr><th>Çağrı</th><th>Son başvuru</th><th>Durum</th></tr></thead>                    <tbody>
                    @forelse($cagrilar as $c)
                        <tr>
                            <td>{{ \Illuminate\Support\Str::limit($c['baslik'], 45) }}<div class="text-muted small">{{ $c['kurum'] }}</div></td>
                            <td class="small">{{ $c['bitis'] }}<div>{!! $rozet($c['kalan']) !!}</div></td>
                                                        <td>
                                @if($c['durum'] === 'radar')
                                    <a href="{{ $c['link'] }}" target="_blank" rel="noopener" class="badge bg-blue-lt">Radar’da · aç</a>
                                @elseif($c['durum'] === 'degerlendirildi')
                                    <span class="badge bg-green-lt">Değerlendirildi</span>
                                @else
                                    <span class="badge bg-orange-lt">Havuzda, değerlendirme yok</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-muted">Yaklaşan çağrı yok.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-footer"><a href="{{ route('admin.funding_calls.index') }}" class="btn btn-sm btn-outline-secondary">Fon & Çağrı Yönetimi</a></div>
        </div>
    </div>
</div>

{{-- Faaliyetler --}}
<div class="card mb-3">
    <div class="card-header"><h3 class="card-title">Geciken ve yaklaşan faaliyetler</h3></div>
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead><tr><th>Faaliyet</th><th>Proje</th><th>Sorumlu</th><th>Bitiş</th><th>Durum</th><th></th></tr></thead>
            <tbody>
            @forelse($faaliyetler as $f)
                <tr>
                    <td>{{ \Illuminate\Support\Str::limit($f['baslik'], 50) }}</td>
                    <td class="small">{{ \Illuminate\Support\Str::limit($f['proje'] ?? '-', 40) }}</td>
                    <td class="small">{{ $f['sorumlu'] ?: '—' }}</td>
                    <td class="small">{{ $f['bitis'] }}<div>{!! $rozet($f['kalan']) !!}</div></td>
                    <td class="small">{{ $f['durum'] }}</td>
                    <td class="text-end"><a href="{{ route('admin.tasks.edit', $f['id']) }}" class="btn btn-sm btn-outline-primary">Aç</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-muted">Geciken veya 14 gün içinde biten faaliyet yok.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Bütçe --}}
<div class="card mb-3">
    <div class="card-header"><h3 class="card-title">Bütçe durumu (Kabul, Sözleşme ve Uygulama aşamasındaki projeler)</h3></div>
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead>
                <tr><th>Proje</th><th class="text-end">Proje bütçesi</th><th class="text-end">Planlanan (faaliyet)</th><th class="text-end">Harcanan</th><th class="text-end">Kalan</th><th>Harcama</th><th>Uyarı</th></tr>
            </thead>
            <tbody>
            @forelse($butceler as $b)
                @php $s = $sembol[$b['para']] ?? $b['para']; @endphp
                <tr>
                    <td><a href="{{ route('admin.projects.edit', $b['id']) }}">{{ \Illuminate\Support\Str::limit($b['baslik'], 45) }}</a></td>
                    <td class="text-end">{{ $para($b['butce']) }} {{ $s }}</td>
                    <td class="text-end">{{ $para($b['planlanan']) }} {{ $s }}</td>
                    <td class="text-end">{{ $para($b['harcanan']) }} {{ $s }}</td>
                    <td class="text-end {{ $b['kalan'] < 0 ? 'text-red' : '' }}">{{ $para($b['kalan']) }} {{ $s }}</td>
                    <td class="small">{{ is_null($b['oran']) ? '—' : '%' . $b['oran'] }}</td>
                    <td>
                        @if($b['uyari'])
                            <span class="badge bg-{{ $b['uyari'][1] }}-lt">{{ $b['uyari'][0] }}</span>
                        @else
                            <span class="text-muted small">—</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-muted">Kabul edilmiş veya uygulamada proje yok.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="row row-cards">
    {{-- Riskler --}}
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><h3 class="card-title">Yüksek ve kritik riskler</h3></div>
            <div class="table-responsive">
                <table class="table table-vcenter card-table">
                    <thead><tr><th>Risk</th><th>Proje</th><th>Seviye</th><th>Durum</th></tr></thead>
                    <tbody>
                    @forelse($riskler as $r)
                        @php $seviye = \App\Models\Risk::levelFor($r->score); @endphp
                        <tr>
                            <td>{{ \Illuminate\Support\Str::limit($r->title, 40) }}<div class="text-muted small">{{ $r->kind }}</div></td>
                            <td class="small">{{ \Illuminate\Support\Str::limit($r->project?->title ?? '-', 30) }}</td>
                            <td><span class="badge {{ $seviye === 'Kritik' ? 'bg-red-lt' : 'bg-orange-lt' }}">{{ $seviye }} ({{ $r->score }})</span></td>
                            <td class="small">{{ $r->status }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-muted">Yüksek veya kritik açık risk yok.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-footer"><a href="{{ route('admin.risks.index') }}" class="btn btn-sm btn-outline-secondary">Risk & Sorun Kaydı</a></div>
        </div>
    </div>

    {{-- Proje takvimi --}}
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><h3 class="card-title">Süresi yaklaşan veya geçen projeler (60 gün)</h3></div>
            <div class="table-responsive">
                <table class="table table-vcenter card-table">
                    <thead><tr><th>Proje</th><th>Aşama</th><th>Bitiş</th></tr></thead>
                    <tbody>
                    @forelse($projeTakvimi as $p)
                        <tr>
                            <td><a href="{{ route('admin.projects.gates', $p['id']) }}">{{ \Illuminate\Support\Str::limit($p['baslik'], 40) }}</a></td>
                            <td class="small">{{ $p['asama'] }}</td>
                            <td class="small">{{ $p['bitis'] }}<div>{!! $rozet($p['kalan']) !!}</div></td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-muted">Bitişi yaklaşan proje yok.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="row row-cards mt-3">
    {{-- Çıktılar --}}
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><h3 class="card-title">Teslim bekleyen çıktılar</h3></div>
            <div class="table-responsive">
                <table class="table table-vcenter card-table">
                    <thead><tr><th>Çıktı</th><th>Proje</th><th>Durum</th><th>Bitiş</th></tr></thead>
                    <tbody>
                    @forelse($ciktilar as $c)
                        <tr>
                            <td>
                                <a href="{{ route('admin.tasks.edit', $c['id']) }}">{{ \Illuminate\Support\Str::limit($c['cikti'], 40) }}</a>
                                <div class="text-muted small">{{ \Illuminate\Support\Str::limit($c['faaliyet'], 40) }}</div>
                            </td>
                            <td class="small">{{ \Illuminate\Support\Str::limit($c['proje'] ?? '-', 30) }}</td>
                            <td class="small">{{ $c['durum'] }}</td>
                            <td class="small">{{ $c['bitis'] }}@if(!is_null($c['kalan']))<div>{!! $rozet($c['kalan']) !!}</div>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-muted">Teslim bekleyen çıktı yok.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Göstergeler --}}
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><h3 class="card-title">Gösterge gerçekleşmesi (en geride kalanlar)</h3></div>
            <div class="table-responsive">
                <table class="table table-vcenter card-table">
                    <thead><tr><th>Gösterge</th><th>Proje</th><th class="text-end">Hedef / Gerçekleşen</th><th>Oran</th></tr></thead>
                    <tbody>
                    @forelse($gostergeler as $g)
                        <tr>
                            <td>{{ \Illuminate\Support\Str::limit($g['gosterge'], 40) }}</td>
                            <td class="small">{{ \Illuminate\Support\Str::limit($g['proje'] ?? '-', 30) }}</td>
                            <td class="text-end small">{{ $para($g['hedef']) }} / {{ $para($g['gercek']) }}</td>
                            <td>
                                @if($g['bitti'] && $g['oran'] < 100)
                                    <span class="badge bg-red-lt">%{{ $g['oran'] }} (faaliyet bitti, hedef tutmadı)</span>
                                @elseif($g['oran'] < 50)
                                    <span class="badge bg-orange-lt">%{{ $g['oran'] }}</span>
                                @else
                                    <span class="badge bg-green-lt">%{{ $g['oran'] }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-muted">Hedefi girilmiş gösterge yok.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="row row-cards mt-3">
    {{-- Partnerler --}}
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><h3 class="card-title">Partnerler: eksik belge veya teyit bekleyen</h3></div>
            <div class="table-responsive">
                <table class="table table-vcenter card-table">
                    <thead><tr><th>Partner</th><th>Proje</th><th>Durum</th><th>Belgeler</th></tr></thead>
                    <tbody>
                    @forelse($partnerler as $pp)
                        <tr>
                            <td>{{ \Illuminate\Support\Str::limit(optional($pp->partner)->name ?? '-', 35) }}<div class="text-muted small">{{ $pp->role }}</div></td>
                            <td class="small"><a href="{{ route('admin.projects.edit', $pp->project_id) }}">{{ \Illuminate\Support\Str::limit(optional($pp->project)->title ?? '-', 30) }}</a></td>
                            <td class="small">{{ $pp->status }}</td>
                            <td>
                                <span class="badge {{ $pp->documents_status === 'Kısmen' ? 'bg-orange-lt' : 'bg-red-lt' }}">{{ $pp->documents_status ?: 'Eksik' }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-muted">Eksik belgesi veya teyit bekleyen partner yok.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Raporlama takvimi --}}
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><h3 class="card-title">Yaklaşan raporlama tarihleri (45 gün)</h3></div>
            <div class="table-responsive">
                <table class="table table-vcenter card-table">
                    <thead><tr><th>Proje</th><th>Sıklık</th><th>Sonraki rapor</th></tr></thead>
                    <tbody>
                    @forelse($raporlar as $r)
                        <tr>
                            <td><a href="{{ route('admin.projects.edit', $r['id']) }}">{{ \Illuminate\Support\Str::limit($r['baslik'], 40) }}</a>@if($r['not'])<div class="text-muted small">{{ \Illuminate\Support\Str::limit($r['not'], 40) }}</div>@endif</td>
                            <td class="small">{{ $r['sikli'] ?: '—' }}</td>
                            <td class="small">{{ $r['tarih'] }}<div>{!! $rozet($r['kalan']) !!}</div></td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-muted">45 gün içinde rapor tarihi yok. Tarihleri proje düzenleme sayfasındaki "Raporlama Takvimi" bölümüne gir.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="row row-cards mt-3">
    <div class="col-12">
        <div class="card">
            <div class="card-header"><h3 class="card-title">Başvuru takibi (sonuç bekleyen projeler)</h3></div>
            <div class="table-responsive">
                <table class="table table-vcenter card-table">
                    <thead>
                        <tr><th>Proje</th><th>Aşama</th><th>Başvuru</th><th>Tahmini sonuç</th><th>Ek bilgi talebi</th><th>Sonraki işlem</th><th>Sorumlu</th></tr>
                    </thead>
                    <tbody>
                    @forelse($basvurular as $b)
                        <tr>
                            <td><a href="{{ route('admin.projects.edit', $b['id']) }}">{{ \Illuminate\Support\Str::limit($b['baslik'], 45) }}</a></td>
                            <td class="small">{{ $b['asama'] }}</td>
                            <td class="small">{{ $b['no'] ?: '—' }}<div class="text-muted">{{ $b['tarih'] ?: '' }}</div></td>
                            <td class="small">{{ $b['sonuc'] ?: '—' }}@if(!is_null($b['kalan']))<div>{!! $rozet($b['kalan']) !!}</div>@endif</td>
                            <td class="small">{{ \Illuminate\Support\Str::limit($b['talep'] ?: '—', 50) }}</td>
                            <td class="small">{{ \Illuminate\Support\Str::limit($b['sonraki'] ?: '—', 50) }}</td>
                            <td class="small">{{ $b['sorumlu'] ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-muted">Sonuç bekleyen başvuru yok. Bir projenin durumunu "Başvuruldu" yapıp Başvuru Takibi alanlarını doldurursan burada görünür.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection