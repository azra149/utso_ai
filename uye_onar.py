"""
Üye sistemi onarımı: üye rotalarına otomatik veritabanı onarımını ekler ve günlük özeti korur.
Çalıştırma (projenin ana klasöründe):   python uye_onar.py
Hepsi ya da hiçbiri; iki kez çalıştırmak zararsızdır.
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
    crlf = "\r\n" in metin
    duz = metin.replace("\r\n", "\n")
    if eski not in duz:
        return None
    duz = duz.replace(eski, yeni, 1)
    return duz.replace("\n", "\r\n") if crlf else duz


YAMALAR = [
    ("routes/web.php", "Üye rotalarına otomatik veritabanı onarımı", "UyeSemaOnar",
     "Route::prefix('uye')->middleware('role:uye')->name('uye.')",
     "Route::prefix('uye')->middleware(['role:uye', \\App\\Http\\Middleware\\UyeSemaOnar::class])->name('uye.')"),
    ("app/Services/UyariServisi.php", "Günlük özet: alan yoksa hata vermesin", "Schema::hasColumn('demands', 'user_id')",
     "$uyeBekleyen = \\App\\Models\\Demand::whereNotNull('user_id')->where('status', 'Beklemede')->count();",
     "$uyeBekleyen = \\Illuminate\\Support\\Facades\\Schema::hasColumn('demands', 'user_id')\n"
     "            ? \\App\\Models\\Demand::whereNotNull('user_id')->where('status', 'Beklemede')->count()\n"
     "            : 0;"),
]

icerik, sorunlar, sonuc = {}, [], []
for dosya, ne, isaret, eski, yeni in YAMALAR:
    yol = KOK / dosya
    if not yol.exists():
        sorunlar.append(f"{dosya} bulunamadı")
        continue
    icerik.setdefault(dosya, oku(yol))
    if isaret in icerik[dosya]:
        sonuc.append(f"  zaten var {ne}")
        continue
    yeni_metin = degistir(icerik[dosya], eski, yeni)
    if yeni_metin is None:
        sorunlar.append(f"{dosya}: değişecek yer bulunamadı -> {ne}")
        continue
    icerik[dosya] = yeni_metin
    sonuc.append(f"  YAPILDI   {ne}")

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

for d in degisen:
    hedef = KOK / "yedek_uygula" / (d + ".onar")
    hedef.parent.mkdir(parents=True, exist_ok=True)
    if not hedef.exists():
        shutil.copy2(KOK / d, hedef)
    yaz(KOK / d, icerik[d])
print(f"\nTamam: {len(degisen)} dosya güncellendi.")
