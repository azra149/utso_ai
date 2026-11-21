@php
    $e = $evaluation ?? null;
    $kayitliAi = old('ai_details') ? json_decode(old('ai_details'), true) : ($e->ai_details ?? null);
@endphp

<div class="card mb-3" id="ai-kriter-kutu">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <strong>Yapay zekâ ile otomatik değerlendirme</strong>
                <div class="text-muted small">
                    Proje adı, ihtiyaç, çağrı kartı ve kurumun sistemdeki verileri kullanılarak 15 kriter cevaplanır. Puan ve karar kurala göre hesaplanır.
                    Cevaplar taslaktır, kaydetmeden önce gözden geçirin. Nihai karar yönetim onayıyla kesinleşir.
                </div>
            </div>
            <button type="button" class="btn btn-outline-primary" id="ai-kriter-dugme">Yapay zekâ ile değerlendir</button>
        </div>
        <div id="ai-kriter-mesaj" class="mt-3" style="display:none;"></div>
    </div>
    <input type="hidden" name="ai_details" id="ai-details" value="{{ $kayitliAi ? json_encode($kayitliAi, JSON_UNESCAPED_UNICODE) : '' }}">
</div>

<script>
(function () {
    var kutu = document.getElementById('ai-kriter-kutu');
    var form = kutu.closest('form');
    var dugme = document.getElementById('ai-kriter-dugme');
    var mesaj = document.getElementById('ai-kriter-mesaj');
    var gizli = document.getElementById('ai-details');
    var url = @json(route('admin.evaluations.auto'));
    var detay = null;

    try { detay = gizli.value ? JSON.parse(gizli.value) : null; } catch (e) { detay = null; }

    function alan(ad) { return form.querySelector('[name="' + ad + '"]'); }

    function mesajGoster(tur, metin) {
        mesaj.style.display = 'block';
        mesaj.className = 'mt-3 alert alert-' + tur;
        mesaj.textContent = metin;
    }

    // Her sorunun altına yapay zekânın cevabını ve gerekçesini yazar
    function gerekceYaz(anahtar) {
        var secim = form.querySelector('.kriter-secim[data-key="' + anahtar + '"]');
        if (!secim || !detay || !detay.kriterler || !detay.kriterler[anahtar]) { return; }
        var ai = detay.kriterler[anahtar];
        var kap = secim.closest('.mb-3');
        var satir = kap.querySelector('.ai-gerekce');
        if (!satir) {
            satir = document.createElement('div');
            satir.className = 'ai-gerekce small text-muted mt-1';
            kap.appendChild(satir);
        }
        var metin = 'YZ: ' + (ai.cevap || 'cevap yok');
        if (ai.gerekce) { metin += ' · ' + ai.gerekce; }
        if (ai.dayanak) { metin += ' (Dayanak: ' + ai.dayanak + ')'; }
        if (ai.dusuruldu) { metin += ' · Dayanak bulunamadığı için “Kısmen” yapıldı.'; }
        if (secim.value && ai.cevap && secim.value !== ai.cevap) { metin += ' · Sizin cevabınız: ' + secim.value + ' (değiştirildi)'; }
        satir.textContent = metin;
    }

    function hepsiniYaz() {
        if (!detay || !detay.kriterler) { return; }
        Object.keys(detay.kriterler).forEach(gerekceYaz);
    }

    form.querySelectorAll('.kriter-secim').forEach(function (s) {
        s.addEventListener('change', function () { gerekceYaz(s.dataset.key); });
    });
    hepsiniYaz();

    dugme.addEventListener('click', function () {
        var baslik = alan('project_title');
        if (!baslik || baslik.value.trim() === '') {
            mesajGoster('warning', 'Önce proje / fikir adını yazın.');
            return;
        }

        var veri = new FormData();
        veri.append('_token', form.querySelector('input[name="_token"]').value);
        ['project_title', 'funding_call_id', 'demand_id', 'notes'].forEach(function (ad) {
            var a = alan(ad);
            if (a && a.value !== '') { veri.append(ad, a.value); }
        });

        dugme.disabled = true;
        dugme.textContent = 'Yapay zekâ çalışıyor (30-60 sn)...';
        mesajGoster('info', 'Değerlendirme hazırlanıyor, lütfen bekleyin.');

        fetch(url, { method: 'POST', body: veri, headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.json().then(function (j) { return { durum: r.status, veri: j }; }); })
            .then(function (s) {
                if (s.durum !== 200 || !s.veri.ok) {
                    var m = s.veri.mesaj || s.veri.message || 'Yapay zekâ değerlendirmesi alınamadı.';
                    mesajGoster('danger', m);
                    return;
                }
                var d = s.veri;
                Object.keys(d.kriterler).forEach(function (k) {
                    var secim = form.querySelector('.kriter-secim[data-key="' + k + '"]');
                    if (secim && d.kriterler[k].cevap) {
                        secim.value = d.kriterler[k].cevap;
                        secim.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                });
                detay = { model: d.model, puan: d.puan, karar: d.karar, ozet: d.ozet, eksik_bilgiler: d.eksik_bilgiler, kriterler: d.kriterler };
                gizli.value = JSON.stringify(detay);
                hepsiniYaz();

                var uyari = '';
                if (d.tamam) {
                    var karar = form.querySelector('select[name="decision"]');
                    if (karar) { karar.value = d.karar; }
                    var sebep = alan('decision_reason');
                    if (sebep && (sebep.value.trim() === '' || sebep.value.indexOf('Yapay zekâ ön değerlendirmesi:') === 0)) {
                        sebep.value = d.gerekce_metni;
                    } else {
                        uyari += ' Karar gerekçesi dolu olduğu için değiştirilmedi.';
                    }
                    uyari = 'Taslak hazır: puan ' + d.puan + '/100, önerilen karar ' + d.karar + '.' + uyari;
                } else {
                    uyari = 'Bazı kriterler cevaplanamadı, boş kalanları kendiniz doldurun.';
                }
                if (d.dusurulen > 0) { uyari += ' ' + d.dusurulen + ' kriterde dayanak bulunamadığı için cevap “Kısmen” yapıldı.'; }
                if (d.eksik_bilgiler && d.eksik_bilgiler.length) { uyari += ' Eksik bilgiler: ' + d.eksik_bilgiler.join('; ') + '.'; }
                mesajGoster('success', uyari + ' Cevapları gözden geçirip kaydedin.');
            })
            .catch(function () { mesajGoster('danger', 'Sunucuya ulaşılamadı, tekrar deneyin.'); })
            .then(function () { dugme.disabled = false; dugme.textContent = 'Yapay zekâ ile değerlendir'; });
    });
})();
</script>