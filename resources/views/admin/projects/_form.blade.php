@php
    $p = $project ?? null;
    $v = fn ($alan) => old($alan, $p->$alan ?? '');
@endphp

<div class="row">
    <div class="col-md-8 mb-3">
        <label class="form-label required">Proje Başlığı</label>
        <input type="text" class="form-control" name="title" value="{{ $v('title') }}" required>
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">Proje Kodu / No</label>
        <input type="text" class="form-control" name="code" value="{{ $v('code') }}">
    </div>

    <div class="col-md-4 mb-3">
        <label class="form-label required">Proje Sahibi (Başvuran Kurum)</label>
        <input type="text" class="form-control" name="manager" value="{{ $v('manager') }}" required>
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label required">Destek Veren Kurum / Program</label>
        <input type="text" class="form-control" name="program" value="{{ $v('program') }}" required>
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">UTSO'nun Rolü</label>
        <select name="role" class="form-select">
            <option value="">Seçiniz</option>
            @foreach(\App\Models\Project::ROLES as $rol)
                <option value="{{ $rol }}" {{ $v('role') == $rol ? 'selected' : '' }}>{{ $rol }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-12 mb-3">
        <label class="form-label">Stratejik Plan Hedefi (2023-2026)</label>
        <select name="strategic_goal_id" class="form-select">
            <option value="">Seçiniz</option>
            @foreach(\App\Models\StrategicGoal::orderBy('code')->get()->groupBy('objective') as $amac => $hedefler)
                <optgroup label="{{ $amac }}">
                    @foreach($hedefler as $hedef)
                        <option value="{{ $hedef->id }}" {{ old('strategic_goal_id', $p->strategic_goal_id ?? '') == $hedef->id ? 'selected' : '' }}>{{ $hedef->code }} – {{ $hedef->title }}</option>
                    @endforeach
                </optgroup>
            @endforeach
        </select>
    </div>
    <div class="col-md-3 mb-3">
        <label class="form-label">Proje Bütçesi / Destek</label>
        <input type="number" step="0.01" min="0" class="form-control" name="budget" value="{{ $v('budget') }}">
    </div>
    <div class="col-md-2 mb-3">
        <label class="form-label required">Para Birimi</label>
        <select name="currency" class="form-select">
            @foreach(\App\Models\Project::CURRENCIES as $kod => $simge)
                <option value="{{ $kod }}" {{ old('currency', $p->currency ?? 'TRY') == $kod ? 'selected' : '' }}>{{ $kod }} ({{ $simge }})</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-3 mb-3">
        <label class="form-label required">Durum</label>
        <select name="stage" class="form-select">
            @foreach(\App\Models\Project::STAGES as $durum)
                <option value="{{ $durum }}" {{ old('stage', $p->stage ?? 'Fikir') == $durum ? 'selected' : '' }}>{{ $durum }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">Sözleşme Tarihi</label>
        <input type="date" class="form-control" name="contract_date" value="{{ $v('contract_date') }}">
    </div>

    <div class="col-md-3 mb-3">
        <label class="form-label">Başlangıç</label>
        <input type="date" class="form-control" name="start_date" value="{{ $v('start_date') }}">
    </div>
    <div class="col-md-3 mb-3">
        <label class="form-label">Bitiş</label>
        <input type="date" class="form-control" name="end_date" value="{{ $v('end_date') }}">
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">Proje Ortakları</label>
        <textarea class="form-control" name="partners" rows="2">{{ $v('partners') }}</textarea>
    </div>

    <div class="col-12 mb-3">
        <label class="form-label">Açıklama / Notlar</label>
        <textarea class="form-control" name="description" rows="3">{{ $v('description') }}</textarea>
    </div>
</div>