@extends('layouts.admin')

@section('title', 'İşlem Geçmişi - UTSO')
@section('header', 'İşlem Geçmişi: Kim, neyi, ne zaman değiştirdi?')

@section('content')
@php
    $turAdlari = [
        'Project' => 'Proje', 'Task' => 'Faaliyet', 'Risk' => 'Risk / Sorun', 'Demand' => 'İhtiyaç / Talep',
        'Evaluation' => 'Ön değerlendirme', 'ProjectGate' => 'Karar kapısı', 'ProjectPartner' => 'Proje ortağı',
        'Partner' => 'Ortak', 'BudgetPayment' => 'Ödeme / Fatura', 'BudgetItem' => 'Bütçe kalemi',
        'FundingCall' => 'Fon çağrısı', 'WorkPackage' => 'İş paketi', 'Procurement' => 'Satın alma',
        'KnowledgeBase' => 'Bilgi bankası', 'KpiEntry' => 'Performans göstergesi',
    ];
    $islemAdlari = [
        'olusturuldu' => ['Oluşturuldu', 'bg-green-lt'],
        'guncellendi' => ['Güncellendi', 'bg-blue-lt'],
        'silindi'     => ['Silindi', 'bg-red-lt'],
    ];
@endphp

<div class="card mb-3">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.islem-gecmisi') }}" class="row g-2 align-items-center">
            <div class="col-md-3">
                <select name="tur" class="form-select">
                    <option value="">Tüm kayıt türleri</option>
                    @foreach($turler as $t)
                        <option value="{{ $t }}" {{ $tur === $t ? 'selected' : '' }}>{{ $turAdlari[$t] ?? $t }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <select name="islem" class="form-select">
                    <option value="">Tüm işlemler</option>
                    @foreach($islemAdlari as $kod => $ad)
                        <option value="{{ $kod }}" {{ $islem === $kod ? 'selected' : '' }}>{{ $ad[0] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <input type="text" name="kullanici" value="{{ $kullanici }}" class="form-control" placeholder="Kullanıcı adı">
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary">Filtrele</button>
                <a href="{{ route('admin.islem-gecmisi') }}" class="btn btn-link">Temizle</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead>
                <tr>
                    <th>Tarih</th>
                    <th>Kullanıcı</th>
                    <th>İşlem</th>
                    <th>Kayıt</th>
                    <th>Değişiklik</th>
                </tr>
            </thead>
            <tbody>
                @forelse($kayitlar as $k)
                    @php $ia = $islemAdlari[$k->action] ?? [$k->action, 'bg-secondary-lt']; @endphp
                    <tr>
                        <td class="text-nowrap">{{ $k->created_at->format('d.m.Y H:i') }}</td>
                        <td>{{ $k->user_name ?? 'Sistem' }}</td>
                        <td><span class="badge {{ $ia[1] }}">{{ $ia[0] }}</span></td>
                        <td>
                            <div class="text-muted small">{{ $turAdlari[$k->model_type] ?? $k->model_type }} #{{ $k->model_id }}</div>
                            <div>{{ $k->label }}</div>
                        </td>
                        <td>
                            @if(! empty($k->detay))
                                <details>
                                    <summary class="text-muted small">{{ count($k->detay) }} alan değişti</summary>
                                    @foreach($k->detay as $alan => $d)
                                        <div class="small">
                                            <strong>{{ $alan }}:</strong>
                                            {{ is_array($d['onceki'] ?? null) ? json_encode($d['onceki'], JSON_UNESCAPED_UNICODE) : ($d['onceki'] ?? '-') }}
                                            &rarr;
                                            {{ is_array($d['sonraki'] ?? null) ? json_encode($d['sonraki'], JSON_UNESCAPED_UNICODE) : ($d['sonraki'] ?? '-') }}
                                        </div>
                                    @endforeach
                                </details>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">
                            Henüz kayıt yok. Sistemde bir proje, faaliyet, risk vb. eklendiğinde ya da değiştirildiğinde burada görünür.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $kayitlar->links('pagination::bootstrap-5') }}</div>
@endsection
