@php
    $d = $demand ?? null;
    $v = fn ($alan) => old($alan, $d->$alan ?? '');
@endphp

<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label required">Problem / İhtiyaç Başlığı</label>
        <input type="text" class="form-control" name="title" value="{{ $v('title') }}" placeholder="Örn: Nitelikli Personel Eksikliği" required>
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label required">Kaynak</label>
        <input type="text" class="form-control" name="source" value="{{ $v('source') }}" placeholder="Örn: Meslek Komitesi / Üye Ziyareti" required>
    </div>

    <div class="col-md-4 mb-3">
        <label class="form-label required">Sektör</label>
        <input type="text" class="form-control" name="sector" value="{{ $v('sector') }}" placeholder="Örn: Mermer / Tekstil" required>
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label required">Hedef Grup</label>
        <input type="text" class="form-control" name="target_group" value="{{ $v('target_group') }}" placeholder="Örn: KOBİ'ler ve İhracatçılar" required>
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label required">Öncelik</label>
        <select name="priority" class="form-select">
            @foreach(['Düşük', 'Orta', 'Yüksek', 'Kritik'] as $seviye)
                <option value="{{ $seviye }}" {{ old('priority', $d->priority ?? 'Orta') == $seviye ? 'selected' : '' }}>{{ $seviye }}</option>
            @endforeach
        </select>
    </div>

    <div class="col-md-6 mb-3">
        <label class="form-label">Beklenen Etki</label>
        <textarea class="form-control" name="expected_impact" rows="3" placeholder="Bu sorun çözülürse üyeler ve bölge ne kazanır?">{{ $v('expected_impact') }}</textarea>
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">Açıklama / Detay</label>
        <textarea class="form-control" name="description" rows="3" placeholder="Sorunun büyüklüğü, TSO'nun müdahale kapasitesi...">{{ $v('description') }}</textarea>
    </div>

    <div class="col-md-4 mb-3">
        <label class="form-label">Proje Potansiyeli Puanı (0-100)</label>
        <input type="number" min="0" max="100" class="form-control" name="project_potential" value="{{ $v('project_potential') }}">
    </div>
    <div class="col-md-8 mb-3">
        <label class="form-label">Muhtemel Finansman Kaynağı</label>
        <input type="text" class="form-control" name="potential_funding_source" value="{{ $v('potential_funding_source') }}" placeholder="Örn: Erasmus+, Zafer Kalkınma Ajansı, KOSGEB">
    </div>
</div>