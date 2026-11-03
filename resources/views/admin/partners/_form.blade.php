@php
    $p = $partner ?? null;
    $v = fn ($alan) => old($alan, $p->$alan ?? '');
@endphp

<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label required">Kuruluş Adı</label>
        <input type="text" class="form-control" name="name" value="{{ $v('name') }}" required>
    </div>
    <div class="col-md-3 mb-3">
        <label class="form-label">Ülke</label>
        <input type="text" class="form-control" name="country" value="{{ $v('country') }}" list="ulke-listesi" placeholder="Örn: Türkiye, Almanya">
        <datalist id="ulke-listesi">
            @foreach(($countries ?? collect()) as $u)
                <option value="{{ $u }}">
            @endforeach
        </datalist>
    </div>
    <div class="col-md-3 mb-3">
        <label class="form-label">Kuruluş Türü</label>
        <select name="org_type" class="form-select">
            <option value="">Seçiniz</option>
            @foreach(\App\Models\Partner::TYPES as $tur)
                <option value="{{ $tur }}" {{ $v('org_type') == $tur ? 'selected' : '' }}>{{ $tur }}</option>
            @endforeach
        </select>
    </div>

    <div class="col-md-4 mb-3">
        <label class="form-label">Sektör</label>
        <input type="text" class="form-control" name="sector" value="{{ $v('sector') }}">
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">Hedef Grup</label>
        <input type="text" class="form-control" name="target_group" value="{{ $v('target_group') }}">
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">Uzmanlık Alanı</label>
        <input type="text" class="form-control" name="expertise" value="{{ $v('expertise') }}">
    </div>

    <div class="col-md-4 mb-3">
        <label class="form-label">Teknik Kapasite</label>
        <select name="technical_capacity" class="form-select">
            <option value="">Değerlendirilmedi</option>
            @foreach(\App\Models\Partner::RATINGS as $d => $e)
                <option value="{{ $d }}" {{ $v('technical_capacity') == $d ? 'selected' : '' }}>{{ $e }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">Mali Kapasite</label>
        <select name="financial_capacity" class="form-select">
            <option value="">Değerlendirilmedi</option>
            @foreach(\App\Models\Partner::RATINGS as $d => $e)
                <option value="{{ $d }}" {{ $v('financial_capacity') == $d ? 'selected' : '' }}>{{ $e }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">Proje Deneyimi</label>
        <select name="experience_level" class="form-select">
            <option value="">Değerlendirilmedi</option>
            @foreach(\App\Models\Partner::RATINGS as $d => $e)
                <option value="{{ $d }}" {{ $v('experience_level') == $d ? 'selected' : '' }}>{{ $e }}</option>
            @endforeach
        </select>
    </div>

    <div class="col-md-12 mb-3">
        <label class="form-label">Önceki AB / Uluslararası Projeler</label>
        <textarea class="form-control" name="previous_projects" rows="2">{{ $v('previous_projects') }}</textarea>
    </div>

    <div class="col-md-3 mb-3">
        <label class="form-label">İletişim Kişisi</label>
        <input type="text" class="form-control" name="contact_person" value="{{ $v('contact_person') }}">
    </div>
    <div class="col-md-3 mb-3">
        <label class="form-label">E-posta</label>
        <input type="email" class="form-control" name="email" value="{{ $v('email') }}">
    </div>
    <div class="col-md-2 mb-3">
        <label class="form-label">Telefon</label>
        <input type="text" class="form-control" name="phone" value="{{ $v('phone') }}">
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">Web Sitesi</label>
        <input type="text" class="form-control" name="website" value="{{ $v('website') }}">
    </div>
    <div class="col-12 mb-3">
        <label class="form-label">Notlar</label>
        <textarea class="form-control" name="notes" rows="2">{{ $v('notes') }}</textarea>
    </div>
</div>