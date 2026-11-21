@php
    $e = $evaluation ?? null;
    $v = fn ($alan) => old($alan, $e->$alan ?? '');
@endphp

<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label required">Değerlendirilen Proje / Fikir Adı</label>
        <input type="text" class="form-control" name="project_title" value="{{ $v('project_title') ?: ($ihtiyac->title ?? '') }}" required>
        <input type="hidden" name="demand_id" value="{{ old('demand_id', $e->demand_id ?? ($ihtiyac->id ?? '')) }}">
    </div>
    <div class="col-md-3 mb-3">
        <label class="form-label">İlgili Fon / Çağrı</label>
        <select name="funding_call_id" class="form-select">
            <option value="">Seçiniz (isteğe bağlı)</option>
            @foreach($calls as $call)
                <option value="{{ $call->id }}" {{ $v('funding_call_id') == $call->id ? 'selected' : '' }}>{{ $call->title }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-3 mb-3">
        <label class="form-label required">Değerlendiren</label>
        <input type="text" class="form-control" name="evaluator" value="{{ old('evaluator', $e->evaluator ?? request()->user()->name) }}" required>
    </div>
</div>

<h4 class="mt-2 mb-3">Değerlendirme Kriterleri</h4>
@include('admin.evaluations._ai_kriter')
<div class="row">
    @foreach(\App\Models\Evaluation::CRITERIA as $anahtar => $soru)
        <div class="col-md-6 mb-3">
            <label class="form-label required">{{ $loop->iteration }}. {{ $soru }}</label>
            <select name="criteria[{{ $anahtar }}]" class="form-select kriter-secim" data-key="{{ $anahtar }}" required>
                <option value="">Seçiniz</option>
                @foreach(array_keys(\App\Models\Evaluation::ANSWERS) as $cevap)
                    <option value="{{ $cevap }}" {{ old("criteria.$anahtar", $e->criteria[$anahtar] ?? '') == $cevap ? 'selected' : '' }}>{{ $cevap }}</option>
                @endforeach
            </select>
        </div>
    @endforeach
</div>

<div class="alert alert-info">
    Puan: <strong id="skor">0</strong> / 100 &nbsp;·&nbsp; Sistem önerisi: <strong id="oneri">-</strong>
    <div class="small text-muted">Bu sadece bir öneridir. Kararı değerlendiren kişi verir.</div>
</div>

<div class="row">
    <div class="col-md-4 mb-3">
        <label class="form-label required">KARAR KAPISI – 1</label>
        <select name="decision" class="form-select" required>
            <option value="">Seçiniz</option>
            @foreach(\App\Models\Evaluation::DECISIONS as $karar)
                <option value="{{ $karar }}" {{ $v('decision') == $karar ? 'selected' : '' }}>{{ $karar }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-8 mb-3">
        <label class="form-label">Karar Gerekçesi <span class="text-muted">(NO-GO ise zorunlu, fikir gerekçesiyle arşive alınır)</span></label>
        <textarea class="form-control" name="decision_reason" rows="2">{{ $v('decision_reason') }}</textarea>
    </div>

    <div class="col-12 mb-3">
        <label class="form-label">Notlar</label>
        <textarea class="form-control" name="notes" rows="2">{{ $v('notes') }}</textarea>
    </div>

    @hasanyrole('super-admin|yonetici')
        <div class="col-md-4 mb-3">
            <label class="form-label">Yönetim Onayı (nihai karar)</label>
            <select name="approval_status" class="form-select">
                @foreach(\App\Models\Evaluation::APPROVALS as $durum)
                    <option value="{{ $durum }}" {{ old('approval_status', $e->approval_status ?? 'Onay Bekliyor') == $durum ? 'selected' : '' }}>{{ $durum }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4 mb-3">
            <label class="form-label">Onaylayan</label>
            <input type="text" class="form-control" name="approved_by" value="{{ $v('approved_by') }}">
        </div>
    @endhasanyrole
</div>

<script>
(function () {
    var secimler = document.querySelectorAll('.kriter-secim');
    var puanlar = {'Evet': 2, 'Kısmen': 1, 'Hayır': 0};

    function hesapla() {
        var toplam = 0, bos = 0, c1 = '';
        secimler.forEach(function (s) {
            if (s.value === '') { bos++; return; }
            toplam += puanlar[s.value];
            if (s.dataset.key === 'c1') { c1 = s.value; }
        });
        var puan = Math.round(toplam / (secimler.length * 2) * 100);
        var oneri = (c1 === 'Hayır') ? 'NO-GO' : (puan >= 75 ? 'GO' : (puan >= 50 ? 'Revizyon / İleri Analiz' : 'NO-GO'));
        document.getElementById('skor').textContent = puan;
        document.getElementById('oneri').textContent = bos > 0 ? (bos + ' kriter cevaplanmadı') : oneri;
    }

    secimler.forEach(function (s) { s.addEventListener('change', hesapla); });
    hesapla();
})();
</script>