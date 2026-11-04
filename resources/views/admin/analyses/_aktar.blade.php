@hasanyrole('super-admin|yonetici|uzman')
@php
    $projeler = \App\Models\Project::orderBy('title')->get(['id', 'title']);
    $gecmis = $s['aktarimlar'] ?? [];
    $butceToplam = $s['butce']['toplam'] ?? null;
@endphp

<div class="card mb-3">
    <div class="card-header">
        <h3 class="card-title">Projeye aktar</h3>
    </div>
    <div class="card-body">
        @if($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif
        @if(session('ai_hata'))
            <div class="alert alert-warning">{{ session('ai_hata') }}</div>
        @endif

        <p class="text-muted">
            Kontrol ettiğiniz maddeleri seçip bir projeye aktarın. Belgede doğrulanan (✔) maddeler işaretli gelir,
            doğrulanamayanlar (⚠) işaretsizdir. Aynı kayıt projede zaten varsa tekrar eklenmez.
        </p>

        @if(!empty($gecmis))
            <div class="alert alert-info small">
                <strong>Önceki aktarımlar:</strong>
                @foreach($gecmis as $g)
                    <div>
                        {{ $g['tarih'] ?? '' }} · {{ $g['proje'] ?? '' }} ·
                        {{ $g['sayilar']['gorev'] ?? 0 }} görev, {{ $g['sayilar']['risk'] ?? 0 }} risk, {{ $g['sayilar']['partner'] ?? 0 }} partner
                        @if(!empty($g['kullanici'])) · {{ $g['kullanici'] }} @endif
                    </div>
                @endforeach
            </div>
        @endif

        <form action="{{ route('admin.analyses.transfer', $analiz->id) }}" method="POST"
              onsubmit="var b=this.querySelector('button[type=submit]'); b.disabled=true; b.innerText='Aktarılıyor...';">
            @csrf

            <div class="mb-3">
                <label class="form-label">Hedef proje</label>
                <select name="project_id" class="form-select" required>
                    <option value="">Seçiniz</option>
                    @foreach($projeler as $pr)
                        <option value="{{ $pr->id }}" {{ old('project_id') == $pr->id ? 'selected' : '' }}>{{ $pr->title }}</option>
                    @endforeach
                </select>
            </div>

            <div class="row">
                @if(!empty($s['faaliyetler']))
                    <div class="col-md-4 mb-3">
                        <div class="fw-bold mb-1">Faaliyetler → Görevler</div>
                        @foreach($s['faaliyetler'] as $i => $f)
                            <label class="form-check">
                                <input class="form-check-input" type="checkbox" name="faaliyet[]" value="{{ $i }}" {{ !empty($f['dogrulandi']) ? 'checked' : '' }}>
                                <span class="form-check-label">{{ !empty($f['dogrulandi']) ? '✔' : '⚠' }} {{ $f['baslik'] }}</span>
                            </label>
                        @endforeach
                    </div>
                @endif

                @if(!empty($s['riskler']))
                    <div class="col-md-4 mb-3">
                        <div class="fw-bold mb-1">Riskler → Risk kaydı</div>
                        @foreach($s['riskler'] as $i => $r)
                            <label class="form-check">
                                <input class="form-check-input" type="checkbox" name="risk[]" value="{{ $i }}" {{ !empty($r['dogrulandi']) ? 'checked' : '' }}>
                                <span class="form-check-label">{{ !empty($r['dogrulandi']) ? '✔' : '⚠' }} {{ $r['baslik'] }}</span>
                            </label>
                        @endforeach
                    </div>
                @endif

                @if(!empty($s['partnerler']))
                    <div class="col-md-4 mb-3">
                        <div class="fw-bold mb-1">Partnerler → Proje ortakları</div>
                        @foreach($s['partnerler'] as $i => $p)
                            <label class="form-check">
                                <input class="form-check-input" type="checkbox" name="partner[]" value="{{ $i }}" {{ !empty($p['dogrulandi']) ? 'checked' : '' }}>
                                <span class="form-check-label">{{ !empty($p['dogrulandi']) ? '✔' : '⚠' }} {{ $p['ad'] }}</span>
                            </label>
                        @endforeach
                    </div>
                @endif
            </div>

            @if(is_numeric($butceToplam))
                <label class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="butce" value="1" {{ !empty($s['butce']['dogrulandi']) ? 'checked' : '' }}>
                    <span class="form-check-label">
                        {{ !empty($s['butce']['dogrulandi']) ? '✔' : '⚠' }}
                        Toplam bütçeyi projeye yaz: {{ number_format((float) $butceToplam, 2, ',', '.') }} {{ $s['butce']['para_birimi'] ?? '' }}
                        <span class="text-muted">(proje bütçesi boşsa uygulanır, doluysa değiştirilmez)</span>
                    </span>
                </label>
            @endif

            <button type="submit" class="btn btn-primary">Seçilenleri projeye aktar</button>
        </form>

        <form action="{{ route('admin.analyses.reject', $analiz->id) }}" method="POST" class="mt-3"
              onsubmit="return confirm('Bu analiz reddedildi olarak işaretlensin mi? Hiçbir kayıt aktarılmaz.');">
            @csrf
            <button type="submit" class="btn btn-outline-danger btn-sm">Analizi reddet</button>
        </form>
    </div>
</div>
@endhasanyrole