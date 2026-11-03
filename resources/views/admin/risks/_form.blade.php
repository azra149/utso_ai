@php
    $r = $risk ?? null;
    $v = fn ($alan) => old($alan, $r->$alan ?? '');
    $olcek = [1 => '1 - Çok düşük', 2 => '2 - Düşük', 3 => '3 - Orta', 4 => '4 - Yüksek', 5 => '5 - Çok yüksek'];
@endphp

<div class="row">
    <div class="col-md-3 mb-3">
        <label class="form-label required">Kayıt Türü</label>
        <select name="kind" id="kind-secim" class="form-select">
            @foreach(\App\Models\Risk::KINDS as $tur)
                <option value="{{ $tur }}" {{ old('kind', $r->kind ?? 'Risk') == $tur ? 'selected' : '' }}>
                    {{ $tur == 'Risk' ? 'Risk (henüz gerçekleşmedi)' : 'Sorun (gerçekleşti, müdahale gerekli)' }}
                </option>
            @endforeach
        </select>
    </div>
    <div class="col-md-5 mb-3">
        <label class="form-label">İlgili Proje</label>
        <select name="project_id" class="form-select">
            <option value="">Genel (projeye bağlı değil)</option>
            @foreach($projects as $proje)
                <option value="{{ $proje->id }}" {{ $v('project_id') == $proje->id ? 'selected' : '' }}>{{ \Illuminate\Support\Str::limit($proje->title, 90) }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label required">Durum</label>
        <select name="status" class="form-select">
            @foreach(\App\Models\Risk::STATUSES as $durum)
                <option value="{{ $durum }}" {{ old('status', $r->status ?? 'Açık') == $durum ? 'selected' : '' }}>{{ $durum }}</option>
            @endforeach
        </select>
    </div>

    <div class="col-12 mb-3">
        <label class="form-label required">Risk Tanımı / Sorun Başlığı</label>
        <input type="text" class="form-control" name="title" value="{{ $v('title') }}" required>
    </div>
    <div class="col-12 mb-3">
        <label class="form-label">Açıklama</label>
        <textarea class="form-control" name="description" rows="2">{{ $v('description') }}</textarea>
    </div>

    <div id="risk-alani" class="col-12">
        <div class="row">
            <div class="col-md-4 mb-3">
                <label class="form-label">Olasılık</label>
                <select name="probability" id="olasilik" class="form-select">
                    <option value="">Seçiniz</option>
                    @foreach($olcek as $deger => $etiket)
                        <option value="{{ $deger }}" {{ $v('probability') == $deger ? 'selected' : '' }}>{{ $etiket }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label">Etki</label>
                <select name="impact" id="etki" class="form-select">
                    <option value="">Seçiniz</option>
                    @foreach($olcek as $deger => $etiket)
                        <option value="{{ $deger }}" {{ $v('impact') == $deger ? 'selected' : '' }}>{{ $etiket }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label">Risk Seviyesi (otomatik)</label>
                <div class="form-control-plaintext fw-bold" id="seviye">-</div>
            </div>
        </div>
    </div>

    <div class="col-md-6 mb-3">
        <label class="form-label">Önleyici Tedbir</label>
        <textarea class="form-control" name="preventive_action" rows="2">{{ $v('preventive_action') }}</textarea>
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">Düzeltici Tedbir</label>
        <textarea class="form-control" name="corrective_action" rows="2">{{ $v('corrective_action') }}</textarea>
    </div>

    <div class="col-md-6 mb-3">
        <label class="form-label">Sorumlu</label>
        <input type="text" class="form-control" name="responsible" value="{{ $v('responsible') }}">
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">Son Tarih</label>
        <input type="date" class="form-control" name="due_date" value="{{ $v('due_date') }}">
    </div>
</div>

<script>
(function () {
    var tur = document.getElementById('kind-secim');
    var alan = document.getElementById('risk-alani');
    var o = document.getElementById('olasilik');
    var e = document.getElementById('etki');
    var s = document.getElementById('seviye');

    function guncelle() {
        alan.style.display = (tur.value === 'Risk') ? '' : 'none';
        var p = parseInt(o.value, 10), i = parseInt(e.value, 10);
        if (!p || !i) { s.textContent = '-'; return; }
        var x = p * i;
        s.textContent = x + ' puan - ' + (x >= 20 ? 'Kritik' : (x >= 10 ? 'Yüksek' : (x >= 5 ? 'Orta' : 'Düşük')));
    }

    tur.addEventListener('change', guncelle);
    o.addEventListener('change', guncelle);
    e.addEventListener('change', guncelle);
    guncelle();
})();
</script>