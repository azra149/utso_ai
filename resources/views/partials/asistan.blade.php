<style>
#as-ac{position:fixed;right:20px;bottom:20px;z-index:1070;width:56px;height:56px;border:0;border-radius:50%;background:#15375f;color:#fff;font-size:24px;box-shadow:0 8px 24px rgba(12,35,64,.35)}
#as-kutu{position:fixed;right:20px;bottom:88px;z-index:1070;width:370px;max-width:calc(100vw - 40px);height:520px;max-height:calc(100vh - 110px);display:flex;flex-direction:column;background:#fff;border-radius:18px;box-shadow:0 18px 50px rgba(12,35,64,.28);overflow:hidden}
#as-kutu[hidden]{display:none}
#as-bas{background:#15375f;color:#fff;padding:12px 16px;display:flex;justify-content:space-between;font-weight:700}
#as-bas button{background:none;border:0;color:#fff}
#as-akis{flex:1;overflow-y:auto;padding:12px;background:#f6f7fb;font-size:13px}
.as-m{padding:8px 12px;border-radius:14px;margin-bottom:8px;max-width:88%;white-space:pre-wrap;background:#fff}
.as-m.ben{margin-left:auto;background:#15375f;color:#fff}
.as-kart{background:#fff;border:1px solid #e2e7ee;border-radius:12px;padding:10px;margin-bottom:8px}
#as-form{display:flex;gap:8px;padding:10px;border-top:1px solid #e2e7ee}
</style>
<button id="as-ac" type="button" title="Asistan" aria-label="Asistanı aç">💬</button>
<div id="as-kutu" class="d-print-none" hidden>
    <div id="as-bas"><span>UTSO Asistan</span><span><button type="button" id="as-sil" title="Sohbeti temizle">Temizle</button> <button type="button" id="as-kapat" aria-label="Kapat">✕</button></span></div>
    <div id="as-akis"></div>
    <form id="as-form">
        <input id="as-soru" class="form-control" maxlength="500" placeholder="Sorunuzu yazın..." autocomplete="off">
        <button class="btn btn-primary">Sor</button>
    </form>
</div>
<script>
(() => {
    const el = id => document.getElementById(id), akis = el('as-akis');
    const anahtar = 'asistan-{{ auth()->id() ?? 'misafir' }}', takipUrl = @json(url('asistan/takip'));
    const csrf = @json(csrf_token()), girisli = @json(auth()->check());
    let gecmis = [];
    try { gecmis = JSON.parse(sessionStorage.getItem(anahtar)) || []; } catch (e) {}

    const ekle = (tur, sinif, metin, ust = akis) => {
        const x = document.createElement(tur);
        x.className = sinif; x.textContent = metin || '';
        ust.appendChild(x); return x;
    };
    const link = (ust, url, ad) => { const a = ekle('a', 'btn btn-sm btn-outline-primary me-1 mt-1', ad, ust); a.href = url; return a; };
    const gonder = (url, veri) => fetch(url, {method: 'POST', headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf}, body: JSON.stringify(veri || {})})
        .then(r => { if (!r.ok) throw r.status; return r.json(); });

    function kart(k, alanlar) {
        const d = ekle('div', 'as-kart', '');
        ekle('div', 'fw-bold', k.baslik, d);
        ekle('div', 'text-muted mb-1', k.ozet, d);
        alanlar.forEach(([ad, v]) => { const s = ekle('div', '', '', d); ekle('b', '', ad + ': ', s); s.append(v || 'Belirtilmemiş'); });
        return d;
    }
    function ciz(c) {
        ekle('div', 'as-m', c.cevap);
        if (c.sayfa) link(ekle('div', 'mb-2', ''), c.sayfa.url, c.sayfa.yol + ' →');
        (c.cagrilar || []).forEach(k => {
            const d = kart(k, [['Kurum', k.kurum], ['Destek', k.butce], ['Üst limit', k.limit], ['Toplam bütçe', k.toplam], ['Destek oranı', k.oran], ['Son başvuru', k.tarih], ['Kimler başvurabilir', k.kimler], ['Ortaklık şartı', k.ortaklik]]);
            if (k.url) link(d, k.url, 'Resmî sayfa').target = '_blank';
            link(d, k.detay, 'Ayrıntı');
            if (!girisli) return;
            const b = ekle('button', 'btn btn-sm btn-outline-primary mt-1', k.takipte ? '★ Takipte' : '☆ Takip et', d);
            b.type = 'button';
            b.onclick = () => gonder(takipUrl + '/' + k.id).then(r => { k.takipte = r.takipte; b.textContent = r.takipte ? '★ Takipte' : '☆ Takip et'; sakla(); });
        });
        (c.projeler || []).forEach(k => link(kart(k, [['Aşama', k.asama], ['Bütçe', k.butce], ['Ortaklar', k.ortaklar], ['Sorumlu', k.sorumlu]]), k.url, 'Projeye git'));
    }
    const sakla = () => { try { sessionStorage.setItem(anahtar, JSON.stringify(gecmis.slice(-8))); } catch (e) {} };
    function yenidenCiz() {
        akis.textContent = '';
        ekle('div', 'as-m', 'Merhaba! Çağrı, proje veya sistemde bir işlemin nereden yapıldığını sorabilirsiniz.');
        gecmis.forEach(g => { ekle('div', 'as-m ben', g.soru); ciz(g.c); });
        akis.scrollTop = akis.scrollHeight;
    }
    el('as-ac').onclick = () => { el('as-kutu').hidden = !el('as-kutu').hidden; akis.scrollTop = akis.scrollHeight; };
    el('as-kapat').onclick = () => el('as-kutu').hidden = true;
    el('as-sil').onclick = () => { gecmis = []; sakla(); yenidenCiz(); };
    el('as-form').onsubmit = e => {
        e.preventDefault();
        const soru = el('as-soru').value.trim(), dugme = e.target.querySelector('button');
        if (soru.length < 2 || dugme.disabled) return;
        const son = gecmis[gecmis.length - 1];
        el('as-soru').value = ''; dugme.disabled = true;
        ekle('div', 'as-m ben', soru);
        const bekle = ekle('div', 'as-m', 'Yazıyor...');
        akis.scrollTop = akis.scrollHeight;
        gonder(@json(route('asistan.sor')), {
            soru,
            onceki: son ? (son.soru + ' => ' + son.c.cevap).slice(0, 1400) : null,
            cagrilar: son ? son.c.cagrilar.map(k => k.id) : [],
            projeler: son ? son.c.projeler.map(k => k.id) : [],
        }).then(c => { gecmis.push({soru, c}); sakla(); yenidenCiz(); })
          .catch(() => bekle.textContent = 'Cevap alınamadı. Sayfayı yenileyip tekrar deneyin.')
          .finally(() => dugme.disabled = false);
    };
    yenidenCiz();
})();
</script>
