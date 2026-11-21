import json
from pathlib import Path

DOSYA = Path(__file__).resolve().parent.parent / "storage" / "app" / "collector" / "calls.json"
SIL = ["Interreg Euro-MED", "Interreg Europe", "Tarım ve Orman Bakanlığı", "AB Türkiye Delegasyonu (IPA)"]

veri = json.loads(DOSYA.read_text(encoding="utf-8"))
kalan = [x for x in veri if x.get("source") not in SIL]
DOSYA.write_text(json.dumps(kalan, ensure_ascii=False, indent=2), encoding="utf-8")
print(f"{len(veri) - len(kalan)} kayıt silindi, {len(kalan)} kayıt kaldı.")