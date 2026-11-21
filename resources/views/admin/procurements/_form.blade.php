@php
    $r = $procurement ?? null;
    $v = fn ($alan) => old($alan, $r->$alan ?? '');
@endphp

<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label required">Proje</label>
        <select name="project_id" class="form-select" required>
            <option value="">Seçiniz</option>
            @foreach($projects as $proje)
                <option value="{{ $proje->id }}" {{ $v('project_id') == $proje->id ? 'selected' : '' }}>{{ \Illuminate\Support\Str::limit($proje->title, 90) }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label required">Alınacak Mal / Hizmet</label>
        <input type="text" class="form-control" name="title" value="{{ $v('title') }}" required>
    </div>

    <div class="col-md-4 mb-3">
        <label class="form-label required">Satın Alma Yöntemi</label>
        <select name="method" class="form-select">
            @foreach(\App\Models\Procurement::METHODS as $y)
                <option value="{{ $y }}" {{ old('method', $r->method ?? 'Doğrudan temin') == $y ? 'selected' : '' }}>{{ $y }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">Tahmini Tutar</label>
        <input type="number" step="0.01" min="0" class="form-control" name="estimated_cost" value="{{ $v('estimated_cost') }}">
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">Toplanan Teklif Sayısı</label>
        <input type="number" min="0" max="50" class="form-control" name="offer_count" value="{{ $v('offer_count') }}">
    </div>

    <div class="col-md-4 mb-3">
        <label class="form-label">Seçilen Firma</label>
        <input type="text" class="form-control" name="vendor" value="{{ $v('vendor') }}">
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">Sözleşme / Sipariş Tutarı</label>
        <input type="number" step="0.01" min="0" class="form-control" name="contract_amount" value="{{ $v('contract_amount') }}">
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label required">Durum</label>
        <select name="status" class="form-select">
            @foreach(\App\Models\Procurement::STATUSES as $d)
                <option value="{{ $d }}" {{ old('status', $r->status ?? 'Planlandı') == $d ? 'selected' : '' }}>{{ $d }}</option>
            @endforeach
        </select>
    </div>

    <div class="col-md-6 mb-3">
        <label class="form-label">Planlanan Tarih</label>
        <input type="date" class="form-control" name="planned_date" value="{{ $v('planned_date') }}">
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">Teslim Tarihi</label>
        <input type="date" class="form-control" name="delivery_date" value="{{ $v('delivery_date') }}">
    </div>
    <div class="col-12 mb-3">
        <label class="form-label">Not</label>
        <textarea class="form-control" name="note" rows="2">{{ $v('note') }}</textarea>
    </div>
</div>