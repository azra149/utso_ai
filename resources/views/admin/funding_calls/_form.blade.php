@php
    $c = $fundingCall ?? null;
    $v = fn ($alan) => old($alan, $c->$alan ?? '');
    $metinAlanlari = [
        'eligible_applicants'      => 'Uygun Başvuru Sahipleri',
        'partnership_requirements' => 'Ortaklık Şartları',
        'priorities'               => 'Öncelikler',
        'eligible_activities'      => 'Uygun Faaliyetler',
        'eligible_costs'           => 'Uygun Maliyetler',
    ];
@endphp

<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label required">Çağrı Adı</label>
        <input type="text" class="form-control" name="title" value="{{ $v('title') }}" placeholder="Örn: Erasmus+ KA220 Ortaklıklar" required>
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label required">Finansman Kurumu</label>
        <input type="text" class="form-control" name="institution" value="{{ $v('institution') }}" placeholder="Örn: Avrupa Komisyonu / KOSGEB" required>
    </div>

    <div class="col-md-6 mb-3">
        <label class="form-label">Program</label>
        <input type="text" class="form-control" name="program" value="{{ $v('program') }}" placeholder="Örn: Erasmus+, Horizon Europe">
    </div>
        <div class="col-md-3 mb-3">
        <label class="form-label">Başlangıç Tarihi</label>
        <input type="date" class="form-control" name="start_date"
               value="{{ old('start_date', $c && $c->start_date ? \Carbon\Carbon::parse($c->start_date)->format('Y-m-d') : '') }}">
    </div>
    <div class="col-md-3 mb-3">
        <label class="form-label required">Son Başvuru Tarihi</label>
        <input type="date" class="form-control" name="deadline"
               value="{{ old('deadline', $c ? \Carbon\Carbon::parse($c->deadline)->format('Y-m-d') : '') }}" required>
    </div>
    <div class="col-md-3 mb-3">
        <label class="form-label required">Durum</label>
        <select name="status" class="form-select">
            @foreach(['Açık' => 'Açık', 'Yakında' => 'Yakında açılacak', 'Değerlendirmede' => 'Değerlendirmede', 'Kapalı' => 'Kapandı', 'Süresi Doldu' => 'Süresi doldu'] as $deger => $etiket)
                <option value="{{ $deger }}" {{ $v('status') == $deger || (!$c && $deger == 'Açık' && !old('status')) ? 'selected' : '' }}>{{ $etiket }}</option>
            @endforeach
        </select>
    </div>

    <div class="col-md-3 mb-3">
        <label class="form-label">Toplam Bütçe</label>
        <input type="text" class="form-control" name="budget" value="{{ $v('budget') }}" placeholder="Örn: 5.000.000 €">
    </div>
    <div class="col-md-3 mb-3">
        <label class="form-label">Proje Başına Destek</label>
        <input type="text" class="form-control" name="support_per_project" value="{{ $v('support_per_project') }}" placeholder="Örn: 250.000 €">
    </div>
    <div class="col-md-2 mb-3">
        <label class="form-label">Destek Oranı</label>
        <input type="text" class="form-control" name="support_rate" value="{{ $v('support_rate') }}" placeholder="%80">
    </div>
    <div class="col-md-2 mb-3">
        <label class="form-label">Eş Finansman</label>
        <input type="text" class="form-control" name="cofinancing_rate" value="{{ $v('cofinancing_rate') }}" placeholder="%20">
    </div>
    <div class="col-md-2 mb-3">
        <label class="form-label">Proje Süresi</label>
        <input type="text" class="form-control" name="duration" value="{{ $v('duration') }}" placeholder="24 ay">
    </div>

    @foreach($metinAlanlari as $alan => $etiket)
        <div class="col-md-6 mb-3">
            <label class="form-label">{{ $etiket }}</label>
            <textarea class="form-control" name="{{ $alan }}" rows="3">{{ $v($alan) }}</textarea>
        </div>
    @endforeach

    <div class="col-md-3 mb-3">
        <label class="form-label">TSO Uygunluk Puanı (0-100)</label>
        <input type="number" min="0" max="100" class="form-control" name="suitability_score" value="{{ $v('suitability_score') }}">
    </div>
    <div class="col-md-3 mb-3">
        <label class="form-label">Üyelere Fayda Potansiyeli</label>
        <select name="member_benefit" class="form-select">
            <option value="">Seçiniz</option>
            @foreach(['Düşük', 'Orta', 'Yüksek'] as $seviye)
                <option value="{{ $seviye }}" {{ $v('member_benefit') == $seviye ? 'selected' : '' }}>{{ $seviye }}</option>
            @endforeach
        </select>
    </div>

    <div class="col-12 mb-3">
        <label class="form-label">Genel Notlar / Çağrı Detayları</label>
        <textarea class="form-control" name="description" rows="3">{{ $v('description') }}</textarea>
    </div>
</div>