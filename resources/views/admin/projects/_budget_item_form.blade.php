@php
    $i = $item ?? null;
    $v = fn ($alan, $varsayilan = '') => old($alan, $i->$alan ?? $varsayilan);
@endphp

<div class="row g-3">
    <div class="col-md-4">
        <label class="form-label required">Kategori</label>
        <select name="category" class="form-select" required>
            @foreach(\App\Models\BudgetItem::CATEGORIES as $c)
                <option value="{{ $c }}" {{ $v('category') === $c ? 'selected' : '' }}>{{ $c }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-8">
        <label class="form-label required">Gider (kalem açıklaması)</label>
        <input type="text" name="description" class="form-control" value="{{ $v('description') }}" required>
    </div>
    <div class="col-md-6">
        <label class="form-label">Bağlı faaliyet</label>
        <select name="task_id" class="form-select">
            <option value="">— Seçiniz —</option>
            @foreach($tasks as $t)
                <option value="{{ $t->id }}" {{ (string) $v('task_id') === (string) $t->id ? 'selected' : '' }}>{{ \Illuminate\Support\Str::limit($t->title, 70) }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-6">
        <label class="form-label">Partner bazlı bütçe (hangi ortağın gideri?)</label>
        <select name="project_partner_id" class="form-select">
            <option value="">— TSO / doğrudan —</option>
            @foreach($ortaklar as $op)
                <option value="{{ $op->id }}" {{ (string) $v('project_partner_id') === (string) $op->id ? 'selected' : '' }}>{{ $op->partner->name ?? ('Ortak #' . $op->id) }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-12">
        <label class="form-label">Gerekçe</label>
        <textarea name="justification" rows="2" class="form-control">{{ $v('justification') }}</textarea>
    </div>
    <div class="col-md-3">
        <label class="form-label required">Miktar</label>
        <input type="number" step="0.01" min="0" name="quantity" class="form-control" value="{{ $v('quantity', 1) }}" required>
    </div>
    <div class="col-md-3">
        <label class="form-label">Birim</label>
        <input type="text" name="unit" list="birimler" class="form-control" value="{{ $v('unit') }}" placeholder="ay, adet, kişi-gün">
        <datalist id="birimler">
            @foreach(['ay', 'gün', 'kişi-gün', 'adet', 'paket', 'kişi', 'etkinlik', 'saat'] as $b)
                <option value="{{ $b }}">
            @endforeach
        </datalist>
    </div>
    <div class="col-md-3">
        <label class="form-label required">Birim maliyet</label>
        <input type="number" step="0.01" min="0" name="unit_cost" class="form-control" value="{{ $v('unit_cost', 0) }}" required>
    </div>
    <div class="col-md-3">
        <label class="form-label">Toplam maliyet</label>
        <input type="text" class="form-control" value="{{ $i ? number_format((float) $i->total_cost, 2, ',', '.') : 'Kayıtta hesaplanır' }}" disabled>
    </div>
    <div class="col-md-4">
        <label class="form-label required">Finansman kaynağı</label>
        <select name="funding_source" class="form-select" required>
            @foreach(\App\Models\BudgetItem::SOURCES as $s)
                <option value="{{ $s }}" {{ $v('funding_source', 'Hibe') === $s ? 'selected' : '' }}>{{ $s }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-3">
        <label class="form-label required">Uygun maliyet mi?</label>
        @php $uygun = (string) old('eligible', $i ? (int) $i->eligible : 1); @endphp
        <select name="eligible" class="form-select" required>
            <option value="1" {{ $uygun === '1' ? 'selected' : '' }}>Evet</option>
            <option value="0" {{ $uygun === '0' ? 'selected' : '' }}>Hayır (uygun değil)</option>
        </select>
    </div>
    <div class="col-md-5">
        <label class="form-label">Uygun değilse gerekçe</label>
        <input type="text" name="ineligible_reason" class="form-control" value="{{ $v('ineligible_reason') }}">
    </div>
    <div class="col-12">
        <label class="form-label">Başka kaynaktan da finanse ediliyorsa (çifte finansman notu)</label>
        <input type="text" name="other_funding" class="form-control" value="{{ $v('other_funding') }}" placeholder="Örn: TÜBİTAK 1507 kapsamında da talep edildi">
    </div>
</div>