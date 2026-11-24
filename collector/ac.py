"""
Kaynakları açar: kaynaklar.json içinde hangi kurumlar "aktif" olsun, tek seferde ayarlar.
Çalıştırma (projenin ana klasöründe):   python collector/ac.py
"""
import json
from pathlib import Path

DOSYA = Path(__file__).resolve().parent / "kaynaklar.json"

# Adında bu kelimeler geçen kurumlar AÇILIR. Diğerleri KAPALI kalır.
# (İŞKUR kapalı: sayfaları çağrı değil, birim/menü sayfası çıkıyor.)
AC = [
    "zafer", "ulusal ajans", "ticaret bakanlığı", "sanayi ve teknoloji",
    "yatırım destek", "tobb", "tkdk", "interreg next",
]

veri = json.loads(DOSYA.read_text(encoding="utf-8-sig"))
veri["eu"]["aktif"] = True

for k in veri["kaynaklar"]:
    k["aktif"] = any(a in k["ad"].lower() for a in AC)
    print(("AÇIK   " if k["aktif"] else "kapalı ") + k["ad"])

DOSYA.write_text(json.dumps(veri, ensure_ascii=False, indent=2), encoding="utf-8")
print("\nAB programları (Horizon, Erasmus+, Single Market): AÇIK")
print("Kaydedildi. Şimdi çağrıları güncelleyin (Radar'daki düğme ya da: php artisan calls:guncelle)")
