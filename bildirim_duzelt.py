"""
Bildirimler ve metin düzeltmeleri:
- Radar ve Eşleştirici sayfalarındaki "terminalde şunu çalıştırın" yazılarını sade metinle değiştirir.
- Radar'daki güncelleme bilgisine başlangıç saati ve "Takıldıysa sıfırla" bağlantısı ekler.
- Yeni kayıt talebi geldiğinde yöneticilere bildirim düşmesini sağlar.
- Yeni adresleri (uyarıları yenile, güncellemeyi sıfırla) ekler.
Çalıştırma (projenin ana klasöründe):   python bildirim_duzelt.py
Hepsi ya da hiçbiri: bir değişiklik yapılamazsa hiçbir dosyaya dokunmaz.
"""
import shutil
import sys
from pathlib import Path

KOK = Path.cwd()
if not (KOK / "artisan").exists():
    print("HATA: Bu komutu projenin ana klasöründe (artisan dosyasının olduğu yerde) çalıştırın.")
    sys.exit(1)


def oku(yol):
    with open(yol, "r", encoding="utf-8", newline="") as f:
        return f.read()


def yaz(yol, metin):
    with open(yol, "w", encoding="utf-8", newline="") as f:
        f.write(metin)


def degistir(metin, eski, yeni):
    """Satır sonu türünden bağımsız çalışır; bulamazsa None döner."""
    crlf = "\r\n" in metin
    duz = metin.replace("\r\n", "\n")
    if eski not in duz:
        return None
    duz = duz.replace(eski, yeni, 1)
    return duz.replace("\n", "\r\n") if crlf else duz


def sonra_ekle(metin, satir_parcasi, eklenecek):
    crlf = "\r\n" in metin
    eol = "\r\n" if crlf else "\n"
    satirlar = metin.split(eol)
    for i, s in enumerate(satirlar):
        if satir_parcasi in s:
            satirlar[i + 1:i + 1] = eklenecek.split("\n")
            return eol.join(satirlar)
    return None


# ------------------------------------------------------------ yeni metinler
ROTALAR = """        Route::post('bildirimler/hazirla', [\\App\\Http\\Controllers\\Admin\\BildirimController::class, 'hazirla'])->name('admin.bildirimler.hazirla');
        Route::post('radar/guncelle/sifirla', [\\App\\Http\\Controllers\\Admin\\CagriGuncelleController::class, 'sifirla'])
            ->middleware('role:super-admin|yonetici|uzman')
            ->name('admin.radar.guncelle.sifirla');"""

RADAR_ESKI_KUTU = """        Henüz çağrı verisi yok. Proje klasöründe terminalde sırayla şunları çalıştırın:
        <code>python collector/collect_calls.py</code> ve ardından <code>php artisan calls:import</code>"""
RADAR_YENI_KUTU = """        Henüz çağrı verisi yok. Sağ üstteki <strong>Çağrıları güncelle</strong> düğmesine basın; güncelleme sürüyorsa birkaç dakika sonra sayfayı yenileyin."""

RADAR_ESKI_SURUYOR = """<span class="text-muted small">Güncelleme arka planda sürüyor, bitince sayfayı yenileyin.</span>"""
RADAR_YENI_SURUYOR = """<span class="text-muted small">Güncelleme {{ \\App\\Http\\Controllers\\Admin\\CagriGuncelleController::baslangic() }} saatinde başladı ve arka planda sürüyor. Bitince sayfayı yenileyin.</span>
        @if(\\App\\Http\\Controllers\\Admin\\CagriGuncelleController::takildi())
            <form method="POST" action="{{ route('admin.radar.guncelle.sifirla') }}" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-link btn-sm p-0">Takıldıysa sıfırla</button>
            </form>
        @endif"""

MATCHER_ESKI = """Henüz çağrı verisi yok. Önce çağrı toplayıcıyı çalıştırın."""
MATCHER_YENI = """Henüz çağrı verisi yok. Çağrı Radarı sayfasındaki <strong>Çağrıları güncelle</strong> düğmesine basarak verileri hazırlayın."""

AUTH_BLOK = """        // Yöneticilere "yeni kayıt talebi" bildirimi düş (başarısız olsa bile kayıt tamamlanır)
        try {
            \\Illuminate\\Support\\Facades\\Notification::send(
                User::role(['super-admin', 'yonetici'])->get(),
                new \\App\\Notifications\\YeniKayitTalebi($kayit->name, $kayit->email)
            );
        } catch (\\Throwable $e) {
            report($e);
        }
"""

# ------------------------------------------------------------ yamalar
icerik, sorunlar, sonuc = {}, [], []


def al(dosya):
    yol = KOK / dosya
    if not yol.exists():
        sorunlar.append(f"{dosya} bulunamadı")
        return None
    if dosya not in icerik:
        icerik[dosya] = oku(yol)
    return icerik[dosya]


def uygula(dosya, ne, isaret, islem):
    m = al(dosya)
    if m is None:
        return
    if isaret in m:
        sonuc.append(f"  zaten var {ne}")
        return
    yeni = islem(m)
    if yeni is None:
        sorunlar.append(f"{dosya}: eklenecek/değişecek yer bulunamadı -> {ne}")
        return
    icerik[dosya] = yeni
    sonuc.append(f"  YAPILDI   {ne}")


uygula("routes/web.php", "Yeni adresler (uyarıları yenile, güncellemeyi sıfırla)", "admin.bildirimler.hazirla",
       lambda m: sonra_ekle(m, "name('admin.bildirimler.okundu')", ROTALAR))

uygula("resources/views/admin/radar/index.blade.php", "Radar: terminal yazısı kaldırıldı", "Sağ üstteki <strong>Çağrıları güncelle</strong>",
       lambda m: degistir(m, RADAR_ESKI_KUTU, RADAR_YENI_KUTU))

uygula("resources/views/admin/radar/index.blade.php", "Radar: başlangıç saati ve 'Takıldıysa sıfırla'", "saatinde başladı",
       lambda m: degistir(m, RADAR_ESKI_SURUYOR, RADAR_YENI_SURUYOR))

uygula("resources/views/admin/matcher/index.blade.php", "Eşleştirici: terminal yazısı kaldırıldı", "Çağrıları güncelle</strong> düğmesine basarak",
       lambda m: degistir(m, MATCHER_ESKI, MATCHER_YENI))


def auth_yama(m):
    crlf = "\r\n" in m
    eol = "\r\n" if crlf else "\n"
    satirlar = m.split(eol)
    for i, s in enumerate(satirlar):
        if s.strip() == "User::create([":
            satirlar[i] = s.replace("User::create([", "$kayit = User::create([")
            for j in range(i + 1, min(i + 10, len(satirlar))):
                if satirlar[j].strip() == "]);":
                    satirlar[j + 1:j + 1] = [""] + AUTH_BLOK.rstrip("\n").split("\n")
                    return eol.join(satirlar)
            return None
    return None


uygula("app/Http/Controllers/AuthController.php", "Kayıt talebi: yöneticilere bildirim", "YeniKayitTalebi", auth_yama)

print("\n".join(sonuc))

if sorunlar:
    print("\nHİÇBİR DOSYA DEĞİŞTİRİLMEDİ. Şunlar yapılamadı:")
    for s in sorunlar:
        print("  -", s)
    print("\nBu çıktıyı Claude'a gönderin.")
    sys.exit(1)

degisen = [d for d in icerik if icerik[d] != oku(KOK / d)]
if not degisen:
    print("\nYapılacak yeni değişiklik yok (hepsi zaten uygulanmış).")
    sys.exit(0)

yedek = KOK / "yedek_uygula"
for d in degisen:
    hedef = yedek / (d + ".bildirim")
    hedef.parent.mkdir(parents=True, exist_ok=True)
    if not hedef.exists():
        shutil.copy2(KOK / d, hedef)
    yaz(KOK / d, icerik[d])

print(f"\nTamam: {len(degisen)} dosya güncellendi. Şimdi: php artisan route:clear  ve  php artisan view:clear")
