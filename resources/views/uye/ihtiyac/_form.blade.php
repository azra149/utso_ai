@php
    $d = $demand ?? null;
    $v = fn ($alan, $varsayilan = '') => old($alan, $d->{$alan} ?? $varsayilan);
@endphp

@if($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach($errors->all() as $hata)
                <li>{{ $hata }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="row g-3">
    <div class="col-12">
        <label class="form-label required">Sorun / ihtiyaç başlığı</label>
        <input type="text" class="form-control" name="title" value="{{ $v('title') }}" maxlength="255"
               placeholder="Örn: Nitelikli eleman bulamıyoruz" required>
    </div>

    <div class="col-md-6">
        <label class="form-label">Firma / kurum adı <span class="text-muted">(isteğe bağlı)</span></label>
        <input type="text" class="form-control" name="firma" value="{{ old('firma', $firma ?? '') }}" maxlength="150">
    </div>

    <div class="col-md-6">
        <label class="form-label required">Sektör</label>
        <input type="text" class="form-control" name="sector" value="{{ $v('sector') }}" maxlength="255"
               placeholder="Örn: Mermer, tekstil, tarım" required>
    </div>

    <div class="col-md-6">
        <label class="form-label">Kimler etkileniyor? <span class="text-muted">(isteğe bağlı)</span></label>
        <input type="text" class="form-control" name="target_group" value="{{ $v('target_group') === 'Belirtilmedi' ? '' : $v('target_group') }}" maxlength="255"
               placeholder="Örn: Firmam, sektördeki KOBİ'ler">
    </div>

    <div class="col-md-6">
        <label class="form-label required">Aciliyet</label>
        <select name="priority" class="form-select" required>
            @foreach(['Düşük' => 'Düşük (acil değil)', 'Orta' => 'Orta', 'Yüksek' => 'Yüksek (acil)'] as $deger => $etiket)
                <option value="{{ $deger }}" {{ $v('priority', 'Orta') === $deger ? 'selected' : '' }}>{{ $etiket }}</option>
            @endforeach
        </select>
    </div>

    <div class="col-12">
        <label class="form-label required">Sorunu anlatın</label>
        <textarea class="form-control" name="description" rows="5" maxlength="3000" required
                  placeholder="Sorun nedir, ne zamandır yaşanıyor, size ve sektörünüze etkisi nedir?">{{ $v('description') }}</textarea>
    </div>

    <div class="col-12">
        <label class="form-label">Çözülürse ne kazanırsınız? <span class="text-muted">(isteğe bağlı)</span></label>
        <textarea class="form-control" name="expected_impact" rows="3" maxlength="2000"
                  placeholder="Beklediğiniz fayda">{{ $v('expected_impact') }}</textarea>
    </div>
</div>
