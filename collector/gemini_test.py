import os
from pathlib import Path

# collector/.env dosyasını oku
env_path = Path(__file__).parent / ".env"

if not env_path.exists():
    print("HATA: .env dosyasi bulunamadi.")
    raise SystemExit(1)

for line in env_path.read_text(encoding="utf-8-sig").splitlines():
    line = line.strip()
    if line and not line.startswith("#") and "=" in line:
        key, value = line.split("=", 1)
        os.environ.setdefault(
            key.strip(),
            value.strip().strip('"').strip("'")
        )

provider = os.getenv("LLM_PROVIDER", "none").lower()
api_key = os.getenv("GEMINI_API_KEY", "").strip()
model = os.getenv("GEMINI_MODEL", "gemini-flash-latest").strip()

print("LLM sağlayıcısı:", provider)
print("API anahtarı:", "Mevcut" if api_key else "Eksik")
print("Model:", model)

if provider != "gemini":
    print("HATA: LLM_PROVIDER gemini değil.")
    raise SystemExit(1)

if not api_key:
    print("HATA: API anahtarı bulunamadı.")
    raise SystemExit(1)

try:
    from google import genai

    client = genai.Client(api_key=api_key)

    response = client.models.generate_content(
        model=model,
        contents="UTSO_AI bağlantı testi. Sadece: Gemini çalışıyor yaz."
    )

    print("\nGEMINI CEVABI:")
    print(response.text or "Bos yanit")

    print("\nTEST TAMAMLANDI.")

except Exception as e:
    print("\nTEST BASARISIZ:")
    print(type(e).__name__)
    print(str(e)[:1200])