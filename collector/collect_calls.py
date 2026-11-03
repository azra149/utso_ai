"""
UTSO Çağrı Toplayıcı
--------------------
KOSGEB ve TÜBİTAK sayfalarından güncel çağrı / destek bilgilerini çeker,
LLM ile özetler ve  storage/app/collector/calls.json  dosyasına yazar.
Ardından:  php artisan calls:import
"""
import hashlib
import json
import os
import re
import time
from datetime import date, datetime
from pathlib import Path
from urllib.parse import urljoin

import requests
from bs4 import BeautifulSoup

ROOT = Path(__file__).resolve().parent.parent
OUT_FILE = ROOT / "storage" / "app" / "collector" / "calls.json"
HEADERS = {
    "User-Agent": "Mozilla/5.0 (UTSO Proje Departmani cagri takip araci)",
    "Accept-Language": "tr-TR,tr;q=0.9",
}


# ---------------------------------------------------------------- ayarlar
def load_env():
    path = Path(__file__).resolve().parent / ".env"
    if path.exists():
        for line in path.read_text(encoding="utf-8-sig").splitlines():
            line = line.strip()
            if line and not line.startswith("#") and "=" in line:
                k, v = line.split("=", 1)
                os.environ.setdefault(k.strip(), v.strip().strip('"').strip("'"))


load_env()
PROVIDER = os.getenv("LLM_PROVIDER", "none").lower()  # gemini | claude | none


# ---------------------------------------------------------------- yardımcılar
MONTHS = {
    "oca": 1, "ocak": 1, "şub": 2, "şubat": 2, "mar": 3, "mart": 3, "nis": 4, "nisan": 4,
    "may": 5, "mayıs": 5, "haz": 6, "haziran": 6, "tem": 7, "temmuz": 7, "ağu": 8, "ağustos": 8,
    "eyl": 9, "eylül": 9, "eki": 10, "ekim": 10, "kas": 11, "kasım": 11, "ara": 12, "aralık": 12,
}
DATE_RE = re.compile(r"(\d{1,2})\s+([A-Za-zÇĞİÖŞÜçğıöşü]{3,9})\.?\s+(\d{4})")


def tr_lower(s):
    return s.replace("İ", "i").replace("I", "ı").lower()


def find_dates(text):
    found = []
    for d, m, y in DATE_RE.findall(text):
        month = MONTHS.get(tr_lower(m))
        if month:
            try:
                found.append(date(int(y), month, int(d)))
            except ValueError:
                pass
    return found


def find_deadline(text, today=None):
    """Sayfa metninden SON BAŞVURU tarihini kuralla bulur. Bulamazsa None (uydurma yok).
    Tanınan kalıplar:
      1) "Son başvuru tarihi: 30 Eylül 2026"
      2) "Başvurular 1 Eylül - 30 Kasım 2026 tarihleri arasında" (başvuru kelimesi yakında olan aralıklar)
      3) "Başvurular 30 Eylül'de sona erecek"
    Birden çok tarih varsa: bugünden sonraki en yakını, yoksa en son tarihi seçer."""
    today = today or date.today()
    low = tr_lower(text)

    # Yıl yazılmamışsa kullanılacak yıl: sayfadaki "güncelleme tarihi", yoksa bu yıl
    ref_year = today.year
    m = re.search(r"güncelleme tarihi:\s*(\d{1,2})\s+([a-zçğıöşü]{3,9})\.?\s+(\d{4})", low)
    if m:
        ref_year = int(m.group(3))

    cands = []

    def add(d, ay, y):
        mo = MONTHS.get(ay)
        if not mo:
            return
        try:
            cands.append(date(int(y) if y else ref_year, mo, int(d)))
        except ValueError:
            pass

    # 1) Son başvuru tarihi: 30 Eylül 2026
    for m in re.finditer(r"son\s+başvuru(?:\s+tarihi)?\s*[:：]?\s*(\d{1,2})\s+([a-zçğıöşü]{3,9})\.?\s*(\d{4})?", low):
        add(m.group(1), m.group(2), m.group(3))

    # 2) Aralık: "... 1 Eylül - 30 Kasım 2026" (bitiş tarihi yıllı olmalı, hemen öncesinde "başvuru" geçmeli)
    for m in re.finditer(r"(\d{1,2})\s*(?:[a-zçğıöşü]{3,9})?\.?\s*(?:\d{4})?\s*[-–—]\s*(\d{1,2})\s+([a-zçğıöşü]{3,9})\.?\s+(\d{4})", low):
        once = low[max(0, m.start() - 40): m.start()]  # aralıktan hemen önceki ~40 karakter
        if re.search(r"başvuru\w*(?:\s+tarih\w*)?(?:\s+aralığı)?[\s:,]*$", once):
            add(m.group(2), m.group(3), m.group(4))

    # 3) "Başvurular 30 Eylül'de sona erecek"
    for m in re.finditer(r"(\d{1,2})\s+([a-zçğıöşü]{3,9})['’]?\w*\s+sona\s+erecek", low):
        add(m.group(1), m.group(2), None)

    # Makul olmayan yılları ele (yönerge tarihi, çok eski/çok ileri)
    cands = [d for d in cands if today.year - 1 <= d.year <= today.year + 2]
    if not cands:
        return None
    gelecek = sorted(d for d in cands if d >= today)
    return gelecek[0] if gelecek else max(cands)


def get_soup(url):
    time.sleep(1)  # siteleri yormamak için
    r = requests.get(url, headers=HEADERS, timeout=30)
    r.raise_for_status()
    r.encoding = "utf-8"
    return BeautifulSoup(r.text, "html.parser")


def pdf_text(url, max_chars=6000):
    """PDF dosyasını indirip metnini çıkarır. Okunamazsa boş döner (uydurma yok)."""
    try:
        import fitz  # PyMuPDF
        time.sleep(1)
        r = requests.get(url, headers=HEADERS, timeout=60)
        r.raise_for_status()
        if len(r.content) > 15_000_000:  # 15 MB üstü PDF'leri atla
            return ""
        doc = fitz.open(stream=r.content, filetype="pdf")
        parts, total = [], 0
        for page in doc:
            t = page.get_text()
            parts.append(t)
            total += len(t)
            if total > max_chars:
                break
        text = re.sub(r"\n{2,}", "\n", "\n".join(parts)).strip()
        return text[:max_chars]
    except Exception as e:
        print(f"   PDF okunamadı ({url[-50:]}): {e}")
        return ""


def fetch_detail(url, min_words=0):
    """Sayfanın ana metnini ve (varsa) 'Tarih: ..' yayın tarihini döndürür."""
    soup = get_soup(url)
    h1 = soup.find("h1")
    h1_text = h1.get_text(" ", strip=True) if h1 else None
    for tag in soup(["script", "style", "nav", "footer", "aside", "form", "noscript"]):
        tag.decompose()
    # Sayfanın ana içeriğindeki PDF ekleri (menü/alt bilgi temizlendikten sonra)
    pdf_links = []
    for a in soup.find_all("a", href=True):
        href = a["href"].split("#")[0]
        if href.lower().endswith(".pdf"):
            full = urljoin(url, href)
            if full not in pdf_links:
                pdf_links.append(full)
    text = soup.get_text("\n", strip=True)

    published = None
    m = re.search(r"Tarih:\s*(\d{1,2}\s+\S+\s+\d{4})", text)
    if m:
        dates = find_dates(m.group(1))
        published = dates[0].isoformat() if dates else None

    if h1_text and h1_text in text:
        text = text[text.index(h1_text):]
    text = text.split("PAYLAŞ")[0]
    if min_words:
        text = "\n".join(l for l in text.splitlines() if len(l.split()) >= min_words)
    text = re.sub(r"\n{2,}", "\n", text)[:9000]
    for link in pdf_links[:2]:  # en fazla 2 PDF eki
        extra = pdf_text(link)
        if extra:
            text += f"\n\n[PDF EKİ: {link.rsplit('/', 1)[-1]}]\n{extra}"
    return text, published


# ---------------------------------------------------------------- TÜBİTAK
CALL_LINK_RE = re.compile(r"/destekler/destek/.+/cagri-")


def distinct_call_links(node):
    return {a["href"] for a in node.find_all("a", href=True) if CALL_LINK_RE.search(a["href"])}


def parse_tubitak_list(soup, base_url):
    """'Açık Çağrılar' sayfasındaki çağrı kutularını ayrıştırır."""
    results, seen = [], set()
    for a in soup.find_all("a", href=True):
        if not CALL_LINK_RE.search(a["href"]):
            continue
        link = urljoin(base_url, a["href"])
        if link in seen:
            continue
        seen.add(link)

        # Bu çağrıya ait kutuyu bul: içinde yalnızca 1 çağrı bağlantısı olan en büyük kap
        box = a
        while (box.parent is not None
               and box.parent.name not in ("body", "html", "main")
               and len(distinct_call_links(box.parent)) == 1
               and len(box.parent.get_text(" ", strip=True)) < 1500):
            box = box.parent
        text = box.get_text(" ", strip=True)
        title = a.get_text(" ", strip=True)

        code = None
        m = re.search(r"#\s*(\d{3,4}(?:\s*[/\-]?\s*\d{4}(?:[/\-]\d+)?)?)", text)
        if m:
            code = m.group(1).strip()
        else:
            m = re.match(r"(\d{4})", title)
            code = m.group(1) if m else None

        after = text.split("Başvuru aralığı")[-1] if "Başvuru aralığı" in text else ""
        dates = find_dates(after)
        start = dates[0] if dates else None
        end = dates[-1] if len(dates) > 1 else None
        if end and end.year >= date.today().year + 3:
            end = None  # fiilen "sürekli açık" çağrı

        results.append({
            "source": "TÜBİTAK", "title": title, "url": link, "call_code": code,
            "deadline": end.isoformat() if end else None,
            "published_at": start.isoformat() if start else None,
        })
    return results


def fetch_tubitak():
    url = "https://tubitak.gov.tr/tr/acik-cagrilar"
    return parse_tubitak_list(get_soup(url), url)


# ---------------------------------------------------------------- KOSGEB
NEWS_RE = re.compile(r"/site/tr/genel/detay/\d+/")
PROGRAM_RE = re.compile(r"/site/tr/genel/destekdetay/\d+/")
WANT = ["çağrı", "başvuru", "destek", "kredi", "hibe", "program", "finansman"]
SKIP = ["fuar", "sergi", "buluşma", "gerçekleştirildi", "ziyaret", "tören"]


def parse_kosgeb_pages(pages):
    """pages: [(url, soup), ...]  ->  haber + destek programı kayıtları"""
    news, programs = {}, {}
    for base, soup in pages:
        for a in soup.find_all("a", href=True):
            link = urljoin(base, a["href"])
            title = re.sub(r"\s+", " ", a.get_text(" ", strip=True))
            title = title.replace("Detaylı bilgi için tıklayınız.", "").strip()
            if PROGRAM_RE.search(link) and len(title) > 5:
                if link not in programs or len(title) < len(programs[link]):
                    programs[link] = title
            elif NEWS_RE.search(link) and len(title) >= 20:
                low = tr_lower(title)
                if any(w in low for w in WANT) and not any(s in low for s in SKIP):
                    news.setdefault(link, title)
    results = []
    for link, title in programs.items():
        results.append({"source": "KOSGEB", "title": title, "url": link, "call_code": None,
                        "deadline": None, "published_at": None})
    for link, title in news.items():
        results.append({"source": "KOSGEB", "title": title, "url": link, "call_code": None,
                        "deadline": None, "published_at": None})
    return results


def fetch_kosgeb():
    pages = []
    for url in ("https://www.kosgeb.gov.tr/",
                "https://www.kosgeb.gov.tr/site/tr/genel/liste/4/tum-haberler",
                "https://www.kosgeb.gov.tr/site/tr/genel/destekler/3/destekler"):
        try:
            pages.append((url, get_soup(url)))
        except Exception as e:
            print(f"   uyarı: {url} alınamadı ({e})")
    return parse_kosgeb_pages(pages)


# ---------------------------------------------------------------- LLM
PROMPT = """Sen UTSO (Uşak Ticaret ve Sanayi Odası) Proje Departmanı için çalışan bir fon ve çağrı analistisin.
Aşağıdaki resmi kurum sayfa metnini incele. SADECE JSON döndür, başka hiçbir şey yazma.
Metinde olmayan bilgiyi UYDURMA. Bulamazsan null yaz.

JSON alanları:
- "ozet": 3-4 cümlelik, net ve profesyonel Türkçe özet. Destek türü, tutarı veya oranı ve kimlerin başvurabileceği vurgulansın.
- "son_basvuru": Son başvuru tarihi, YYYY-MM-DD biçiminde. Sürekli açıksa veya metinde yoksa null.
- "destek_tutari": Destek üst limiti veya oranı, kısa metin (örn. "2,5 milyon TL", "%75 hibe"). Yoksa null.
- "kimler_basvurabilir": Tek cümle. Yoksa null.
- "anahtar_kelimeler": Arama için 5-8 Türkçe anahtar kelime listesi (sektör, destek türü, konu).

Bugünün tarihi: {today}
Kurum: {source}
Başlık: {title}

METİN:
{text}
"""


def call_llm(prompt):
    if PROVIDER == "gemini":
        from google import genai
        client = genai.Client(api_key=os.environ["GEMINI_API_KEY"])
        r = client.models.generate_content(
            model=os.getenv("GEMINI_MODEL", "gemini-flash-latest"), contents=prompt)
        return r.text
    if PROVIDER == "claude":
        import anthropic
        client = anthropic.Anthropic(api_key=os.environ["ANTHROPIC_API_KEY"])
        r = client.messages.create(
            model=os.getenv("CLAUDE_MODEL", "claude-haiku-5-5"), max_tokens=1200,
            messages=[{"role": "user", "content": prompt}])
        return r.content[0].text
    return None


def parse_llm_json(raw):
    m = re.search(r"\{.*\}", raw or "", re.S)
    if not m:
        return None
    data = json.loads(m.group(0))
    sb = data.get("son_basvuru")
    if not (isinstance(sb, str) and re.fullmatch(r"\d{4}-\d{2}-\d{2}", sb)):
        data["son_basvuru"] = None
    kw = data.get("anahtar_kelimeler")
    data["anahtar_kelimeler"] = [str(k).strip() for k in kw] if isinstance(kw, list) else []
    return data


def analyze(item, text):
    if PROVIDER == "none":
        return None
    prompt = PROMPT.format(today=date.today().isoformat(), source=item["source"],
                           title=item["title"], text=text)
    try:
        return parse_llm_json(call_llm(prompt))
    except Exception as e:
        print(f"   LLM hatası ({item['title'][:40]}...): {e}")
        return None


# ---------------------------------------------------------------- ana akış
def load_old():
    if OUT_FILE.exists():
        try:
            return {x["uid"]: x for x in json.loads(OUT_FILE.read_text(encoding="utf-8"))}
        except Exception:
            pass
    return {}


def main():
    print(f"LLM sağlayıcı: {PROVIDER}")
    old = load_old()
    items = []
    for name, fn in (("TÜBİTAK", fetch_tubitak), ("KOSGEB", fetch_kosgeb)):
        try:
            found = fn()
            print(f"{name}: {len(found)} kayıt bulundu")
            items += found
        except Exception as e:
            print(f"{name} alınamadı: {e}")

    out = []
    for i, it in enumerate(items, 1):
        print(f"[{i}/{len(items)}] {it['source']} - {it['title'][:70]}")
        it["uid"] = hashlib.sha1(it["url"].encode("utf-8")).hexdigest()
        try:
            text, published = fetch_detail(it["url"], min_words=5 if it["source"] == "KOSGEB" else 0)
        except Exception as e:
            print(f"   sayfa alınamadı: {e}")
            continue
        it["raw_content"] = text
        it["content_hash"] = hashlib.sha1(text.encode("utf-8")).hexdigest()
        it["published_at"] = it["published_at"] or published
        it["fetched_at"] = datetime.now().strftime("%Y-%m-%d %H:%M:%S")

        # Son başvuru tarihi: önce kural (metinden), bulunamazsa aşağıda yapay zekâ önerisi
        if not it["deadline"]:
            kural_tarih = find_deadline(text)
            if kural_tarih:
                it["deadline"] = kural_tarih.isoformat()
                print(f"   son başvuru (kural): {kural_tarih.strftime('%d.%m.%Y')}")

        prev = old.get(it["uid"])
        if prev and prev.get("content_hash") == it["content_hash"] and prev.get("ai_summary"):
            for k in ("ai_summary", "ai_keywords", "support_amount", "eligible"):
                it[k] = prev.get(k)
            it["deadline"] = it["deadline"] or prev.get("deadline")
        else:
            res = analyze(it, text)
            it["ai_summary"] = res.get("ozet") if res else None
            it["ai_keywords"] = res.get("anahtar_kelimeler") if res else []
            it["support_amount"] = res.get("destek_tutari") if res else None
            it["eligible"] = res.get("kimler_basvurabilir") if res else None
            if res and not it["deadline"]:
                it["deadline"] = res.get("son_basvuru")
        out.append(it)

    OUT_FILE.parent.mkdir(parents=True, exist_ok=True)
    OUT_FILE.write_text(json.dumps(out, ensure_ascii=False, indent=2), encoding="utf-8")
    print(f"\nBitti: {len(out)} kayıt yazıldı -> {OUT_FILE}")
    print("Şimdi şunu çalıştırın:  php artisan calls:import")


if __name__ == "__main__":
    main()