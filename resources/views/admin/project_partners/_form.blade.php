@php
    $pp = $projectPartner ?? null;
    $v = fn ($alan) => old($alan, $pp->$alan ?? '');
@endphp

<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label required">Proje</label>
        <select name="project_id" class="form-select" required>
            <option value="">Proje seçin...</option>
            @foreach($projects as $pr)
                <option value="{{ $pr->id }}" {{ old('project_id', $pp->project_id ?? request('project_id')) == $pr->id ? 'selected' : '' }}>
                    {{ \Illuminate\Support\Str::limit($pr->title, 90) }}
                </option>
            @endforeach
        </select>
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label required">Ortak Kuruluş</label>
        <select name="partner_id" class="form-select" required>
            <option value="">Kuruluş seçin...</option>
            @foreach($allPartners as $kurum)
                <option value="{{ $kurum->id }}" {{ $v('partner_id') == $kurum->id ? 'selected' : '' }}>
                    {{ $kurum->name }}{{ $kurum->country ? ' (' . $kurum->country . ')' : '' }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="col-md-3 mb-3">
        <label class="form-label required">Rol</label>
        <select name="role" class="form-select">
            @foreach(\App\Models\ProjectPartner::ROLES as $rol)
                <option value="{{ $rol }}" {{ old('role', $pp->role ?? 'Ortak') == $rol ? 'selected' : '' }}>{{ $rol }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-3 mb-3">
        <label class="form-label required">Ortaklık Aşaması</label>
        <select name="status" class="form-select">
            @foreach(\App\Models\ProjectPartner::STATUSES as $durum)
                <option value="{{ $durum }}" {{ old('status', $pp->status ?? 'Aday') == $durum ? 'selected' : '' }}>{{ $durum }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-3 mb-3">
        <label class="form-label required">Belge Durumu</label>
        <select name="documents_status" class="form-select">
            @foreach(\App\Models\ProjectPartner::DOC_STATUSES as $durum)
                <option value="{{ $durum }}" {{ old('documents_status', $pp->documents_status ?? 'Eksik') == $durum ? 'selected' : '' }}>{{ $durum }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-3 mb-3">
        <label class="form-label">Bütçe Payı</label>
        <input type="number" step="0.01" min="0" class="form-control" name="budget_share" value="{{ $v('budget_share') }}">
    </div>

    <div class="col-md-6 mb-3">
        <label class="form-label">İş Paketleri / Görev Dağılımı</label>
        <textarea class="form-control" name="work_packages" rows="2" placeholder="Örn: İP2 Eğitim, İP4 Yaygınlaştırma">{{ $v('work_packages') }}</textarea>
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">Not</label>
        <textarea class="form-control" name="note" rows="2">{{ $v('note') }}</textarea>
    </div>
</div>