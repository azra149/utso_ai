@extends('layouts.admin')

@section('title', 'Fon & Çağrı Yönetimi - UTSO')
@section('header', 'Fon & Çağrı Yönetimi')

@section('content')

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

<!-- Yeni Çağrı Formu (açılır kapanır) -->
<details class="card mb-3" {{ $errors->any() ? 'open' : '' }}>
    <summary class="card-header" style="cursor:pointer;">
        <h3 class="card-title">+ Yeni Fon / Çağrı Bilgi Kartı Ekle</h3>
    </summary>
    <form action="{{ route('admin.funding_calls.store') }}" method="POST">
        @csrf
        <div class="card-body">
            @if($errors->any())
                <div class="alert alert-danger">{{ $errors->first() }}</div>
            @endif
            @include('admin.funding_calls._form')
        </div>
        <div class="card-footer text-end">
            <button type="submit" class="btn btn-primary">Çağrıyı Kaydet</button>
        </div>
    </form>
</details>

<!-- Çağrı Listesi -->
<div class="card">
    <div class="card-header">
        <h3 class="card-title">Fon ve Proje Fırsatları ({{ $calls->count() }})</h3>
    </div>
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead>
                <tr>
                    <th>Çağrı</th>
                    <th>Kurum</th>
                    <th>Proje Başına Destek</th>
                    <th>Son Başvuru</th>
                    <th>Uygunluk</th>
                    <th>Durum</th>
                    <th class="w-1">İşlemler</th>
                </tr>
            </thead>
            <tbody>
                @forelse($calls as $call)
                    @php
                        $tarih = \Carbon\Carbon::parse($call->deadline)->startOfDay();
                        $kalan = (int) now()->startOfDay()->diffInDays($tarih, false);
                        $kart = [
                            'Program'               => $call->program,
                            'Toplam Bütçe'          => $call->budget,
                            'Destek Oranı'          => $call->support_rate,
                            'Eş Finansman Oranı'    => $call->cofinancing_rate,
                            'Proje Süresi'          => $call->duration,
                            'Uygun Başvuru Sahipleri' => $call->eligible_applicants,
                            'Ortaklık Şartları'     => $call->partnership_requirements,
                            'Öncelikler'            => $call->priorities,
                            'Uygun Faaliyetler'     => $call->eligible_activities,
                            'Uygun Maliyetler'      => $call->eligible_costs,
                            'Üyelere Fayda Potansiyeli' => $call->member_benefit,
                            'Notlar'                => $call->description,
                        ];
                        $puan = $call->suitability_score;
                    @endphp
                    <tr>
                        <td style="max-width:340px;">
                            <div class="font-weight-medium">{{ $call->title }}</div>
                            <details>
                                <summary class="small text-primary" style="cursor:pointer;">Bilgi kartını göster</summary>
                                <div class="mt-2">
                                    @foreach($kart as $etiket => $deger)
                                        @if(filled($deger))
                                            <div class="small mb-1"><strong>{{ $etiket }}:</strong> {!! nl2br(e($deger)) !!}</div>
                                        @endif
                                    @endforeach
                                </div>
                            </details>
                        </td>
                        <td>{{ $call->institution }}</td>
                        <td>{{ $call->support_per_project ?: '-' }}</td>
                        <td>
                            {{ $tarih->format('d.m.Y') }}
                                                        @if($call->start_date)
                                <div class="small text-muted">Başlangıç: {{ \Carbon\Carbon::parse($call->start_date)->format('d.m.Y') }}</div>
                            @endif
                            @if(! in_array($call->status, ['Kapalı']))
                                <div class="small">{!! \App\Support\KalanGun::rozet($call->deadline) !!}</div>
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
                        <td>
                            @if(in_array($call->status, ['Açık', 'Yakında', 'Değerlendirmede']) && $kalan < 0 || $call->status == 'Süresi Doldu')
                                <span class="badge bg-secondary text-white">Süresi doldu</span>
                            @elseif($call->status == 'Açık')
                                <span class="badge bg-green text-green-fg">Açık</span>
                            @elseif($call->status == 'Yakında')
                                <span class="badge bg-blue text-blue-fg">Yakında</span>
                            @elseif($call->status == 'Değerlendirmede')
                                <span class="badge bg-yellow text-yellow-fg">Değerlendirmede</span>
                            @else
                                <span class="badge bg-secondary text-white">Kapandı</span>
                            @endif
                        </td>
                        <td>
                            <div class="btn-list flex-nowrap">
                                <a href="{{ route('admin.funding_calls.edit', $call->id) }}" class="btn btn-sm btn-outline-secondary">Düzenle</a>
                                <form action="{{ route('admin.funding_calls.destroy', $call->id) }}" method="POST" onsubmit="return confirm('Silmek istediğinize emin misiniz?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Sil</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Henüz kayıtlı fon veya çağrı yok.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection