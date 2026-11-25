"""
Kullanıcılar sayfasına "Ad Soyad" ve "E-posta" düzenleme kutuları ekler.
Çalıştırma (projenin ana klasöründe):   python eposta_duzenle.py
(Zip içindeki UserController.php'yi projeye kopyalamayı unutmayın.)
"""
import shutil
import sys
from pathlib import Path

KOK = Path.cwd()
DOSYA = KOK / "resources/views/admin/users/index.blade.php"
if not (KOK / "artisan").exists() or not DOSYA.exists():
    print("HATA: Projenin ana klasöründe (artisan dosyasının olduğu yerde) çalıştırın.")
    sys.exit(1)

with open(DOSYA, "r", encoding="utf-8", newline="") as f:
    metin = f.read()

if 'name="email" form="guncelle-' in metin:
    print("Yapılacak bir şey yok: kutular zaten ekli.")
    sys.exit(0)

eol = "\r\n" if "\r\n" in metin else "\n"
satirlar = metin.split(eol)

EKLENECEK = """                            @unless($kilitli)
                                <div class="d-flex flex-wrap gap-1 mt-2" style="min-width:300px; max-width:460px;">
                                    <input type="text" name="name" form="guncelle-{{ $u->id }}" value="{{ $u->name }}"
                                           class="form-control form-control-sm" style="flex:1 1 140px;" placeholder="Ad Soyad" required>
                                    <input type="email" name="email" form="guncelle-{{ $u->id }}" value="{{ $u->email }}"
                                           class="form-control form-control-sm" style="flex:1 1 200px;" placeholder="E-posta" required>
                                </div>
                            @endunless"""

for i, s in enumerate(satirlar):
    if '<div class="text-muted small">{{ $u->email }}</div>' in s:
        satirlar[i + 1:i + 1] = EKLENECEK.split("\n")
        break
else:
    print("HATA: Kullanıcı listesinde e-posta satırı bulunamadı. Hiçbir şey değiştirilmedi.")
    sys.exit(1)

yedek = KOK / "yedek_uygula/resources/views/admin/users/index.blade.php.eposta"
yedek.parent.mkdir(parents=True, exist_ok=True)
if not yedek.exists():
    shutil.copy2(DOSYA, yedek)
with open(DOSYA, "w", encoding="utf-8", newline="") as f:
    f.write(eol.join(satirlar))
print("Tamam: Kullanıcılar sayfasına Ad Soyad ve E-posta kutuları eklendi.")
