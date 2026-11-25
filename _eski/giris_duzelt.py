"""
Giriş yolunu düzeltir: Laravel Breeze'in hazır giriş adresleri (routes/auth.php),
bizim yazdığımız giriş kodunun (AuthController) üstüne yazıyordu. Bu betik Breeze'in
login adreslerini devre dışı bırakır; böylece onay/rol kontrolü olan kendi girişimiz çalışır.
Çalıştırma (projenin ana klasöründe):   python giris_duzelt.py
"""
import shutil
import sys
from pathlib import Path

KOK = Path.cwd()
DOSYA = KOK / "routes/auth.php"
if not (KOK / "artisan").exists() or not DOSYA.exists():
    print("HATA: Projenin ana klasöründe (artisan dosyasının olduğu yerde) çalıştırın.")
    sys.exit(1)

with open(DOSYA, "r", encoding="utf-8", newline="") as f:
    metin = f.read()
eol = "\r\n" if "\r\n" in metin else "\n"
satirlar = metin.split(eol)

yapildi = 0
i = 0
while i < len(satirlar):
    s = satirlar[i]
    duz = s.strip()
    if duz.startswith("Route::get('login'") or duz.startswith("Route::post('login'"):
        # bu deyim ';' ile biten satıra kadar sürer
        j = i
        while True:
            girinti = satirlar[j][: len(satirlar[j]) - len(satirlar[j].lstrip())]
            satirlar[j] = girinti + "// (devre dışı) " + satirlar[j].lstrip()
            if satirlar[j].rstrip().endswith(";"):
                break
            j += 1
        yapildi += 1
        i = j
    i += 1

if yapildi == 0:
    print("Yapılacak bir şey yok: login adresleri zaten devre dışı.")
    sys.exit(0)

yedek = KOK / "yedek_uygula/routes/auth.php.giris"
yedek.parent.mkdir(parents=True, exist_ok=True)
if not yedek.exists():
    shutil.copy2(DOSYA, yedek)
with open(DOSYA, "w", encoding="utf-8", newline="") as f:
    f.write(eol.join(satirlar))
print(f"Tamam: {yapildi} login adresi devre dışı bırakıldı. Şimdi: php artisan route:clear")
