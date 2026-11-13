@extends('layouts.admin')

@section('title', 'Bütçe Kalemi - UTSO')
@section('header', 'Bütçe Kalemini Düzenle')

@section('content')
@php
    $p = fn ($n) => number_format((float) $n, 2, ',', '.');
    $odenen = (float) $item->payments->where('status', 'Ödendi')->sum('amount');
@endphp

@if($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

<div class="card mb-3">
    <div class="card-header"><h3 class="card-title">{{ $project->title }}</h3></div>
    <form method="POST" action="{{ route('admin.budget.update', $item->id) }}">
        @csrf
        @method('PUT')
        <div class="card-body">
            @include('admin.projects._budget_item_form', ['item' => $item])
        </div>
        <div class="card-footer text-end">
            <a href="{{ route('admin.projects.budget', $project->id) }}" class="btn btn-link">Bütçe sayfasına dön</a>
            <button type="submit" class="btn btn-primary">Kaydet</button>
        </div>
    </form>
</div>

<div class="card mb-3">
    <div class="card-header d-flex justify-content-between">
        <h3 class="card-title">Fatura ve ödeme kayıtları</h3>
        <div class="small text-muted">Ödenen: <strong>{{ $p($odenen) }}</strong> / Kalem toplamı: <strong>{{ $p($item->total_cost) }}</strong></div>
    </div>
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead><tr><th>Fatura no</th><th>Fatura tarihi</th><th>Satıcı</th><th class="text-end">Tutar</th><th>Ödeme</th><th>Durum</th><th>Belge notu</th><th></th></tr></thead>
            <tbody>
            @forelse($item->payments as $o)
                @php $benzer = \App\Support\BudgetSync::benzerler($o); @endphp
                <tr>
                    <td>{{ $o->invoice_no ?: '—' }}
                        @if($benzer->isNotEmpty())
                            <div><span class="badge bg-red-lt">⚠ {{ $benzer->count() }} kayıtta daha var</span></div>
                        @endif
                    </td>
                    <td class="small">{{ $o->invoice_date ? $o->invoice_date->format('d.m.Y') : '—' }}</td>
                    <td>{{ $o->vendor }}</td>
                    <td class="text-end">{{ $p($o->amount) }}</td>
                    <td class="small">{{ $o->payment_date ? $o->payment_date->format('d.m.Y') : '—' }}</td>
                    <td><span class="badge {{ $o->status === 'Ödendi' ? 'bg-green-lt' : 'bg-yellow-lt' }}">{{ $o->status }}</span></td>
                    <td class="small text-muted">{{ $o->document_note }}</td>
                    <td class="text-end">
                        @hasanyrole('super-admin|yonetici|uzman|mali-idari')
                            <form action="{{ route('admin.budget.payment.destroy', $o->id) }}" method="POST" onsubmit="return confirm('Bu ödeme kaydı silinsin mi?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">Sil</button>
                            </form>
                        @endhasanyrole
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-muted">Bu kaleme ait fatura veya ödeme kaydı yok.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    @hasanyrole('super-admin|yonetici|uzman|mali-idari')
    <form method="POST" action="{{ route('admin.budget.payment.store', $item->id) }}">
        @csrf
        <div class="card-body border-top">
            <h4 class="mb-3">Yeni ödeme kaydı</h4>
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label required">Satıcı / tedarikçi</label>
                    <input type="text" name="vendor" class="form-control" value="{{ old('vendor') }}" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Fatura no</label>
                    <input type="text" name="invoice_no" class="form-control" value="{{ old('invoice_no') }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Fatura tarihi</label>
                    <input type="date" name="invoice_date" class="form-control" value="{{ old('invoice_date') }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label required">Tutar</label>
                    <input type="number" step="0.01" min="0.01" name="amount" class="form-control" value="{{ old('amount') }}" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label required">Durum</label>
                    <select name="status" class="form-select">
                        @foreach(\App\Models\BudgetPayment::STATUSES as $s)
                            <option value="{{ $s }}" {{ old('status', 'Ödendi') === $s ? 'selected' : '' }}>{{ $s }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Ödeme tarihi (ödendiyse zorunlu)</label>
                    <input type="date" name="payment_date" class="form-control" value="{{ old('payment_date') }}">
                </div>
                <div class="col-md-9">
                    <label class="form-label">Belge notu (fatura, dekont, ekstre no vb.)</label>
                    <input type="text" name="document_note" class="form-control" value="{{ old('document_note') }}">
                </div>
            </div>
        </div>
        <div class="card-footer text-end"><button type="submit" class="btn btn-primary">Ödeme kaydını ekle</button></div>
    </form>
    @endhasanyrole
</div>
@endsection