"""
UTSO yeni tasarım: iç sayfaları giriş sayfasıyla aynı görünüme getirir.
Çalıştırma (projenin ana klasöründe):   python tasarim_uygula.py
- Yeni stil dosyasını (public/css/utso-modern.css) sayfaya bağlar.
- Sol menüyü koyu temaya çevirir (beyaz logo ve yazılar için).
- Zararsızdır: iki kez çalıştırılırsa ikinci seferde bir şey yapmaz.
"""
import shutil
import sys
from pathlib import Path

KOK = Path.cwd()
LAYOUT = KOK / "resources/views/layouts/admin.blade.php"
CSS = KOK / "public/css/utso-modern.css"

if not (KOK / "artisan").exists() or not LAYOUT.exists():
    print("HATA: Bu komutu projenin ana klasöründe (artisan dosyasının olduğu yerde) çalıştırın.")
    sys.exit(1)
if not CSS.exists():
    print("HATA: public/css/utso-modern.css bulunamadı. Zip içindekileri projeye kopyaladınız mı?")
    sys.exit(1)

with open(LAYOUT, "r", encoding="utf-8", newline="") as f:
    metin = f.read()

eol = "\r\n" if "\r\n" in metin else "\n"
satirlar = metin.split(eol)
yapilanlar = []

# 1) stil dosyasını bağla (utso-tema.css'ten hemen sonra)
if "utso-modern.css" not in metin:
    for i, s in enumerate(satirlar):
        if "css/utso-tema.css" in s:
            girinti = s[: len(s) - len(s.lstrip())]
            satirlar.insert(
                i + 1,
                girinti + "<link href=\"{{ asset('css/utso-modern.css') }}?v={{ @filemtime(public_path('css/utso-modern.css')) }}\" rel=\"stylesheet\"/>",
            )
            yapilanlar.append("Yeni stil dosyası sayfaya bağlandı")
            break
    else:
        print("HATA: layouts/admin.blade.php içinde utso-tema.css satırı bulunamadı. Hiçbir şey değiştirilmedi.")
        sys.exit(1)

# 2) sol menüyü koyu temaya çevir
for i, s in enumerate(satirlar):
    if "<aside" in s and "navbar-vertical" in s and 'data-bs-theme="light"' in s:
        satirlar[i] = s.replace('data-bs-theme="light"', 'data-bs-theme="dark"')
        yapilanlar.append("Sol menü koyu temaya çevrildi")
        break

if not yapilanlar:
    print("Yapılacak bir şey yok: tasarım zaten uygulanmış.")
    sys.exit(0)

yedek = KOK / "yedek_uygula/resources/views/layouts/admin.blade.php.tasarim"
yedek.parent.mkdir(parents=True, exist_ok=True)
if not yedek.exists():
    shutil.copy2(LAYOUT, yedek)

with open(LAYOUT, "w", encoding="utf-8", newline="") as f:
    f.write(eol.join(satirlar))

for y in yapilanlar:
    print("  EKLENDİ  ", y)
print("\nTamam. Şimdi tarayıcıda Ctrl + F5 yapın.")
