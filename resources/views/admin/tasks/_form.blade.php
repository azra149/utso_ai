@php
    $t = $task ?? null;
    $v = fn ($alan) => old($alan, $t->$alan ?? '');
@endphp

<h4 class="mb-3">Temel Bilgiler</h4>
<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label required">İlgili Proje</label>
        <select name="project_id" id="gorev-proje" class="form-select" required>
            <option value="">Proje seçin...</option>
            @foreach($projects as $p)
                <option value="{{ $p->id }}"
                        data-cur="{{ \App\Models\Project::CURRENCIES[$p->currency] ?? $p->currency }}"
                        {{ $v('project_id') == $p->id ? 'selected' : '' }}>
                    {{ \Illuminate\Support\Str::limit($p->title, 90) }}
                </option>
            @endforeach
        </select>
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label required">Görev / Faaliyet Adı</label>
        <input type="text" class="form-control" name="title" value="{{ $v('title') }}" placeholder="Örn: Eğitim programının düzenlenmesi" required>
    </div>

    {{-- YENİ: İş Paketi seçimi --}}
    <div class="col-12 mb-3">
        <label class="form-label">İş Paketi</label>
        <select name="work_package_id" class="form-select">
            <option value="">Seçiniz (isteğe bağlı)</option>
            @foreach(\App\Models\WorkPackage::with('project')->orderBy('project_id')->orderBy('code')->get() as $ip)
                <option value="{{ $ip->id }}" {{ old('work_package_id', $t->work_package_id ?? '') == $ip->id ? 'selected' : '' }}>
                    {{ $ip->code }} – {{ \Illuminate\Support\Str::limit($ip->title, 40) }} ({{ \Illuminate\Support\Str::limit(optional($ip->project)->title, 30) }})
                </option>
            @endforeach
        </select>
    </div>

    <div class="col-md-4 mb-3">
        <label class="form-label required">Sorumlu</label>
        <input type="text" class="form-control" name="assigned_to" value="{{ $v('assigned_to') }}" required>
    </div>
    <div class="col-md-2 mb-3">
        <label class="form-label">Başlangıç</label>
        <input type="date" class="form-control" name="start_date" value="{{ $v('start_date') }}">
    </div>
    <div class="col-md-2 mb-3">
        <label class="form-label">Bitiş</label>
        <input type="date" class="form-control" name="due_date" value="{{ $v('due_date') }}">
    </div>
    <div class="col-md-2 mb-3">
        <label class="form-label required">İlerleme (%)</label>
        <input type="number" min="0" max="100" class="form-control" name="progress" value="{{ old('progress', $t->progress ?? 0) }}" required>
    </div>
    <div class="col-md-2 mb-3">
        <label class="form-label required">Durum</label>
        <select name="status" class="form-select">
            @foreach(\App\Models\Task::STATUSES as $durum)
                <option value="{{ $durum }}" {{ old('status', $t->status ?? 'Yapılacak') == $durum ? 'selected' : '' }}>{{ $durum }}</option>
            @endforeach
        </select>
    </div>
</div>

<h4 class="mt-2 mb-3">Bütçe <span class="text-muted fs-5">(para birimi: <span id="para-birimi">-</span>)</span></h4>
<div class="row">
    <div class="col-md-3 mb-3">
        <label class="form-label">Planlanan Bütçe</label>
        <input type="number" step="0.01" min="0" class="form-control" name="planned_budget" value="{{ old('planned_budget', $t->planned_budget ?? 0) }}">
    </div>
    <div class="col-md-3 mb-3">
        <label class="form-label">Gerçekleşen Harcama</label>
        <input type="number" step="0.01" min="0" class="form-control" name="actual_spent" value="{{ old('actual_spent', $t->actual_spent ?? 0) }}">
    </div>
</div>

<h4 class="mt-2 mb-3">Çıktı ve Gösterge</h4>
<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label">Çıktı (Teslim edilecek ürün)</label>
        <input type="text" class="form-control" name="deliverable" value="{{ $v('deliverable') }}" placeholder="Örn: Eğitim raporu, 3 günlük çalıştay">
    </div>
    <div class="col-md-3 mb-3">
        <label class="form-label required">Çıktı Durumu</label>
        <select name="deliverable_status" class="form-select">
            @foreach(\App\Models\Task::DELIVERABLE_STATUSES as $durum)
                <option value="{{ $durum }}" {{ old('deliverable_status', $t->deliverable_status ?? 'Bekliyor') == $durum ? 'selected' : '' }}>{{ $durum }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">Gösterge</label>
        <input type="text" class="form-control" name="indicator" value="{{ $v('indicator') }}" placeholder="Örn: Eğitime katılan KOBİ sayısı">
    </div>
    <div class="col-md-3 mb-3">
        <label class="form-label">Hedef</label>
        <input type="number" step="0.01" min="0" class="form-control" name="indicator_target" value="{{ $v('indicator_target') }}">
    </div>
    <div class="col-md-3 mb-3">
        <label class="form-label">Gerçekleşen</label>
        <input type="number" step="0.01" min="0" class="form-control" name="indicator_actual" value="{{ $v('indicator_actual') }}">
    </div>
</div>

<h4 class="mt-2 mb-3">Kanıtlayıcı Belge</h4>
<div class="row">
    <div class="col-md-9 mb-3">
        <label class="form-label">Belge Bilgisi</label>
        <input type="text" class="form-control" name="evidence" value="{{ $v('evidence') }}" placeholder="Örn: Katılım listesi + fotoğraflar (Dosya: Proje Klasörü/03-Faaliyetler)">
    </div>
    <div class="col-md-3 mb-3 d-flex align-items-end">
        <input type="hidden" name="evidence_collected" value="0">
        <label class="form-check mb-2">
            <input type="checkbox" class="form-check-input" name="evidence_collected" value="1"
                   {{ old('evidence_collected', $t->evidence_collected ?? false) ? 'checked' : '' }}>
            <span class="form-check-label">Belge toplandı</span>
        </label>
    </div>
    <div class="col-12 mb-3">
        <label class="form-label">Açıklama / Notlar</label>
        <textarea class="form-control" name="description" rows="2">{{ $v('description') }}</textarea>
    </div>
</div>

<script>
(function () {
    var secim = document.getElementById('gorev-proje');
    var etiket = document.getElementById('para-birimi');
    function guncelle() {
        var o = secim.options[secim.selectedIndex];
        etiket.textContent = (o && o.dataset.cur) ? o.dataset.cur : '-';
    }
    secim.addEventListener('change', guncelle);
    guncelle();
})();
</script>