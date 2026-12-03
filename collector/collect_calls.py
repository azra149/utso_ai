"""
UTSO Çağrı Toplayıcı
--------------------
KOSGEB ve TÜBİTAK sayfalarından güncel çağrı / destek bilgilerini çeker,
LLM ile özetler ve  storage/app/collector/calls.json  dosyasına yazar.
Ardından:  php artisan calls:import
"""
import argparse
import hashlib
import json
import os
import re
import time
from datetime import date, datetime
from pathlib import Path
from urllib.parse import urljoin, urlparse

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


# Tarih kalıpları (küçük harfe çevrilmiş metin üzerinde)
_AY = r"[a-zçğıöşü]{3,9}"
T_TXT = rf"(\d{{1,2}})\s+({_AY})\.?\s*(\d{{4}})"          # 30 eylül 2026
T_NUM = r"(\d{1,2})[./](\d{1,2})[./](\d{4})"              # 30.09.2026 veya 30/09/2026
ANY = rf"(?:{T_TXT}|{T_NUM})"                              # 6 grup: 3 metin + 3 sayı
KOK = r"başvuru|teklif|çağrı"


def _g(m, off=0):
    """ANY kalıbının bulunduğu eşleşmeden (off. gruptan) tarih üretir."""
    g = m.groups()[off:off + 6]
    try:
        if g[0] and g[1]:
            ay = MONTHS.get(g[1])
            return date(int(g[2]), ay, int(g[0])) if ay else None
        if g[3]:
            return date(int(g[5]), int(g[4]), int(g[3]))
    except (ValueError, TypeError):
        return None
    return None


def find_deadline(text, today=None):
    """Sayfa metninden SON BAŞVURU tarihini kuralla bulur. Bulamazsa None (uydurma yok).
    Tanınan kalıplar (hepsinde 'başvuru' kelimesi tarihin yakınında olmalı):
      1) "Son başvuru tarihi: 30 Eylül 2026 / 30.09.2026"
      2) "3 Eylül 2026 son başvuru tarihli"                    (tarih önce, etiket sonra)
      3) "Başvurular 1 Eylül - 30 Kasım 2026 / 01.09.2026-30.11.2026 tarihleri arasında"
      4) "Başvurular 23/11/2026 tarihinden başlayarak 06/12/2026 saat 23.59'a kadar"
      5) "Başvurular 30 Kasım 2026 tarihine kadar alınır"
      6) "Başvurular 30 Eylül'de sona erecek" / "20 Kasım'a kadar" (yıl yoksa sayfa yılı veya bu yıl)
    Birden çok tarih varsa: bugünden sonraki en yakını, yoksa en son tarihi seçer."""
    today = today or date.today()
    low = tr_lower(text).replace("\xa0", " ")

    ref_year = today.year
    m = re.search(r"güncelleme tarihi:\s*(\d{1,2})\s+([a-zçğıöşü]{3,9})\.?\s+(\d{4})", low)
    if m:
        ref_year = int(m.group(3))

    cands = []

    def add_text(d, ay, y):
        mo = MONTHS.get(ay)
        if not mo:
            return
        try:
            cands.append(date(int(y) if y else ref_year, mo, int(d)))
        except ValueError:
            pass

    def once(m, n=80):
        return low[max(0, m.start() - n): m.start()]

    # 1) Etiketten sonra tarih: "Son başvuru tarihi: 30 Eylül 2026", "Çağrı kapanış tarihi 11 Kasım 2026",
    #    "Başvuru bitiş tarihi: 30.09.2026", "Son teslim tarihi ..."
    ETIKET = (r"(?:son\s+başvuru(?:\s+tarihi)?|başvuru\s+(?:son|bitiş)\s+(?:tarihi|günü)|"
              r"(?:çağrı\s+)?kapanış\s+tarihi|son\s+(?:teslim|katılım)\s+tarihi|son\s+tarih)")
    for m in re.finditer(rf"{ETIKET}\s*[:：]?\s*(?:\([^)]{{0,30}}\)\s*)?(?:{T_TXT}|{T_NUM})", low):
        d = _g(m)
        if d:
            cands.append(d)
    for m in re.finditer(r"son\s+başvuru(?:\s+tarihi)?\s*[:：]?\s*(\d{1,2})\s+([a-zçğıöşü]{3,9})\.?(?!\s*\d{4})", low):
        add_text(m.group(1), m.group(2), None)   # yılsız: "son başvuru 30 Eylül"

    # 2) 3 Eylül 2026 son başvuru tarihli
    for m in re.finditer(rf"{ANY}\s*(?:tarihli\s+|tarihine\s+)?(?:saat\s+[\d:.]+\s+)?son\s+başvuru", low):
        d = _g(m)
        if d:
            cands.append(d)

    # 3a) Metinli aralık: "1 Eylül - 30 Kasım 2026" (hemen öncesinde 'başvuru')
    for m in re.finditer(rf"(\d{{1,2}})\s*(?:{_AY})?\.?\s*(?:\d{{4}})?\s*[-–—]\s*(\d{{1,2}})\s+({_AY})\.?\s*(\d{{4}})", low):
        if re.search(rf"(?:{KOK})\w*(?:\s+\w+){{0,3}}[\s:,]*$", low[max(0, m.start() - 45): m.start()]):
            add_text(m.group(2), m.group(3), m.group(4))
    # 3b) Sayısal aralık: "23.11.2026-06.12.2026"  ('başvuru' hemen önce veya hemen sonra)
    for m in re.finditer(rf"{T_NUM}\s*[-–—]\s*{T_NUM}", low):
        onceki = low[max(0, m.start() - 45): m.start()]
        sonraki = low[m.end(): m.end() + 14]
        if re.search(rf"(?:{KOK})\w*(?:\s+\w+){{0,3}}[\s:,]*$", onceki) or re.match(r"\s*başvuru", sonraki):
            try:
                cands.append(date(int(m.group(6)), int(m.group(5)), int(m.group(4))))
            except ValueError:
                pass

    # 4) "A tarihinden başlayarak / itibaren B tarihi (saat ..)'a kadar"
    for m in re.finditer(rf"{ANY}\s*tarihinden\s+(?:itibaren|başlayarak)\s+{ANY}", low):
        if re.search(KOK, once(m, 100)):
            d = _g(m, 6)
            if d:
                cands.append(d)

    # 5) "30 Kasım 2026 tarihine / tarihi saat 17:00'a kadar"
    for m in re.finditer(rf"{ANY}\s*(?:tarihine|tarihi(?:ne)?)?\s*(?:saat\s+[\d:.]+\s*)?['’]?\w{{0,4}}\s+kadar", low):
        if re.search(KOK, once(m, 90)):
            d = _g(m)
            if d:
                cands.append(d)

    # 6) Yıl yok: "30 Eylül'de sona erecek", "20 Kasım'a kadar"
    for m in re.finditer(r"(\d{1,2})\s+([a-zçğıöşü]{3,9})['’]?\w*\s+sona\s+erecek", low):
        add_text(m.group(1), m.group(2), None)
    for m in re.finditer(r"(\d{1,2})\s+([a-zçğıöşü]{3,9})['’](?:a|e|ya|ye|na|ne)\s+kadar", low):
        if re.search(KOK, once(m, 90)):
            add_text(m.group(1), m.group(2), None)

    # 7) Tablo biçimi: "02.10.2026 23:59 (uzatıldı 16.10.2026 23:59) ... Uzatma Son Başvuru Tarihi"
    #    Saatli tarih, yakınında (önünde veya ilerisinde) 'başvuru' ifadesi varsa son başvuru tarihidir.
    for m in re.finditer(rf"{ANY}\s*(?:saat\s*)?\d{{1,2}}[:.]\d{{2}}", low):
        d = _g(m)
        if not d:
            continue
        sonrasi = low[m.end(): m.end() + 220]
        if re.search(r"son\s+başvuru|başvuru\s+(?:son|bitiş)", sonrasi) or re.search(KOK, once(m, 60)):
            cands.append(d)
    for m in re.finditer(rf"uzatıldı\s*:?\s*{ANY}", low):
        d = _g(m)
        if d:
            cands.append(d)

    # Makul olmayan yılları ele (yönerge tarihi, çok eski/çok ileri)
    cands = [d for d in cands if today.year - 1 <= d.year <= today.year + 2]
    if not cands:
        return None
    gelecek = sorted(d for d in cands if d >= today)
    return gelecek[0] if gelecek else max(cands)


def http_get(url, timeout=30):
    """Kamu siteleri bazen sertifika zinciri hatası verir; bu durumda doğrulamasız bir kez daha dener."""
    try:
        return requests.get(url, headers=HEADERS, timeout=timeout)
    except requests.exceptions.SSLError:
        import urllib3
        urllib3.disable_warnings()
        return requests.get(url, headers=HEADERS, timeout=timeout, verify=False)


def get_soup(url):
    time.sleep(1)  # siteleri yormamak için
    r = http_get(url)
    r.raise_for_status()
    ct = r.headers.get("content-type", "").lower()
    if "charset" not in ct or "utf-8" in ct:
        r.encoding = "utf-8"
    return BeautifulSoup(r.text, "html.parser")


def pdf_text(url, max_chars=6000):
    """PDF dosyasını indirip metnini çıkarır. Okunamazsa boş döner (uydurma yok)."""
    try:
        import fitz  # PyMuPDF
        time.sleep(1)
        r = http_get(url, timeout=60)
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


# Kısa olsa bile atılmaması gereken satırlar (ör. "Son başvuru: 27.11.2026" yalnızca 3 kelime)
ONEMLI_SATIR = re.compile(
    r"başvuru|son\s+tarih|bitiş|kapanış|deadline|bütçe|tutar|destek|\b20\d{2}\b|\d{1,2}\s*[./]\s*\d{1,2}\s*[./]\s*\d{2,4}")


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
        text = "\n".join(l for l in text.splitlines()
                         if len(l.split()) >= min_words or ONEMLI_SATIR.search(tr_lower(l)))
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


# ---------------------------------------------------------------- kaynak ayarları
SOURCES_FILE = Path(__file__).resolve().parent / "kaynaklar.json"
DEFAULT_SOURCES = {
    "eu": {"aktif": True, "max_sayfa": 6, "sayfa_boyutu": 100,
           "programlar": {"Horizon Europe": "43108390", "Erasmus+": "43353764",
                          "Single Market Programme": "43252476"}},
    "kaynaklar": [],
}


def load_sources():
    if SOURCES_FILE.exists():
        try:
            cfg = json.loads(SOURCES_FILE.read_text(encoding="utf-8-sig"))
            cfg.setdefault("eu", DEFAULT_SOURCES["eu"])
            cfg.setdefault("kaynaklar", [])
            return cfg
        except Exception as e:
            print(f"uyarı: kaynaklar.json okunamadı ({e}); varsayılanlar kullanılıyor")
    return DEFAULT_SOURCES


# ---------------------------------------------------------------- AB: Funding & Tenders (resmi API)
EU_API = "https://api.tech.ec.europa.eu/search-api/prod/rest/search"
EU_TOPIC = "https://ec.europa.eu/info/funding-tenders/opportunities/portal/screen/opportunities/topic-details/"

# İngilizce AB metinlerine, Türkçe kelime eşleşmesi için sözlükten Türkçe anahtar kelimeler eklenir
EN_TR = {
    "sme": "KOBİ", "small and medium": "KOBİ", "digital": "dijital", "energy": "enerji",
    "green": "yeşil dönüşüm", "skills": "beceri", "education": "eğitim", "training": "eğitim",
    "vocational": "mesleki eğitim", "youth": "gençlik", "innovation": "inovasyon",
    "research": "Ar-Ge araştırma", "climate": "iklim", "circular": "döngüsel ekonomi",
    "entrepreneur": "girişimcilik", "export": "ihracat", "internationali": "uluslararasılaşma",
    "tourism": "turizm", "agri": "tarım", "food": "gıda", "textile": "tekstil", "health": "sağlık",
    "water": "su", "waste": "atık", "recycl": "geri dönüşüm", "artificial intelligence": "yapay zeka",
    "industry": "sanayi", "industrial": "sanayi", "startup": "girişim", "women": "kadın",
    "employment": "istihdam", "jobs": "istihdam", "cooperation": "işbirliği", "partnership": "ortaklık",
    "cluster": "kümelenme", "trade": "ticaret", "manufactur": "imalat üretim", "sustainab": "sürdürülebilirlik",
    "cyber": "siber güvenlik", "mobility": "hareketlilik", "networks": "ağ", "quality": "kalite",
}


def _ilk(v):
    if isinstance(v, list):
        return _ilk(v[0]) if v else ""
    return "" if v is None else str(v)


def _tum(v):
    if isinstance(v, list):
        return [str(x) for x in v if x]
    return [str(v)] if v else []


def _html_temizle(s):
    return re.sub(r"\s+", " ", BeautifulSoup(s or "", "html.parser").get_text(" ", strip=True)).strip()


def _iso_tarih(v):
    m = re.match(r"(\d{4}-\d{2}-\d{2})", str(v or ""))
    return m.group(1) if m else None


def turkce_anahtar(metin):
    low = metin.lower()
    bulunan = []
    for en, tr in EN_TR.items():
        if en in low and tr not in bulunan:
            bulunan.append(tr)
    return ", ".join(bulunan)


def eu_kaydi(x, program_adi):
    """SEDIA arama sonucundan tek bir çağrı kaydı üretir. Eksik alanlar boş bırakılır, uydurulmaz."""
    md = x.get("metadata") or {}
    kimlik = _ilk(md.get("identifier")) or _ilk(x.get("reference"))
    baslik = _html_temizle(_ilk(md.get("title")) or _ilk(x.get("title")) or _ilk(x.get("summary")))
    if not kimlik or not baslik:
        return None

    bitisler = [t for t in (_iso_tarih(d) for d in _tum(md.get("deadlineDate"))) if t]
    deadline = max(bitisler) if bitisler else None
    baslangic = _iso_tarih(_ilk(md.get("startDate")))

    aciklama = _html_temizle(_ilk(md.get("description")) or _ilk(md.get("descriptionByte"))
                             or _ilk(x.get("content")) or _ilk(x.get("summary")))
    cagri = _html_temizle(_ilk(md.get("callTitle")))
    satirlar = [baslik, f"Program: {program_adi}"]
    if cagri:
        satirlar.append(f"Çağrı: {cagri}")
    satirlar.append(f"Referans: {kimlik}")
    if deadline:
        satirlar.append(f"Son başvuru tarihi: {deadline}")
    if aciklama:
        satirlar.append(aciklama)
    metin = "\n".join(satirlar)[:6000]
    tr = turkce_anahtar(metin)
    if tr:
        metin += f"\nAnahtar kelimeler (TR): {tr}"

    return {
        "source": f"AB - {program_adi}", "title": baslik[:300], "url": EU_TOPIC + kimlik.lower(),
        "call_code": kimlik, "deadline": deadline, "published_at": baslangic,
        "raw_content": metin, "hazir": True,
    }


def fetch_eu(cfg, limit=None):
    sonuc, gorulen = [], set()
    boyut = int(cfg.get("sayfa_boyutu", 100))
    max_sayfa = int(cfg.get("max_sayfa", 6))
    for program_adi, program_id in (cfg.get("programlar") or {}).items():
        sorgu = {"bool": {"must": [
            {"terms": {"type": ["1", "2", "8"]}},
            {"terms": {"status": ["31094501", "31094502"]}},   # yaklaşan + açık
            {"terms": {"frameworkProgramme": [str(program_id)]}},
        ]}}
        sayi = 0
        for sayfa in range(1, max_sayfa + 1):
            time.sleep(1)
            r = requests.post(
                EU_API,
                params={"apiKey": "SEDIA", "text": "***", "pageSize": boyut, "pageNumber": sayfa},
                files={"sort": ("blob", json.dumps({"order": "DESC", "field": "startDate"}), "application/json"),
                       "query": ("blob", json.dumps(sorgu), "application/json"),
                       "languages": ("blob", '["en"]', "application/json")},
                headers=HEADERS, timeout=60)
            r.raise_for_status()
            sonuclar = (r.json() or {}).get("results") or []
            if not sonuclar:
                break
            for x in sonuclar:
                kayit = eu_kaydi(x, program_adi)
                if kayit and kayit["call_code"] not in gorulen:
                    gorulen.add(kayit["call_code"])
                    sonuc.append(kayit)
                    sayi += 1
                    if limit and sayi >= limit:
                        break
            if (limit and sayi >= limit) or len(sonuclar) < boyut:
                break
        print(f"   {program_adi}: {sayi} çağrı")
    return sonuc


# ---------------------------------------------------------------- Genel kurum tarayıcısı
LISTE_ETIKET = ["duyuru", "haber", "çağrı", "ilan", "destek", "hibe", "program", "proje"]
CAGRI_ANAHTAR = ["çağrı", "başvuru", "destek", "hibe", "program", "ilan", "teklif", "kredi",
                 "finansman", "proje", "fon", "teşvik", "eğitim", "hibe"]
# Çağrı olmadığı kesin olan içerikler (kayıt toplanmaz): personel/sınav ilanları, sonuç ve sıralama listeleri
ELENEN_KESIN = ["personel alım", "personel alımı", "sözlü sınav", "kpss", "kadro ilanı", "iş ilanı", "mülakat",
                "sıralama kriteri puan", "puanları açıklan", "ön incelemesi tamamlan", "sonuç listesi",
                "başarılı adaylar", "geçici sonuç", "kesin sonuç", "ihale ilanı", "ihale duyurusu"]


def cagri_degil(baslik, metin=""):
    """Başlık ve metnin başı, çağrı olmayan içerik (personel alımı, sonuç listesi vb.) gibi görünüyorsa True."""
    low = tr_lower(baslik + " " + metin[:400])
    return any(k in low for k in ELENEN_KESIN)


def kaynaga_ozel_elen(kaynak, baslik):
    """Bazı kurumların sitesi haber/duyuru doludur; orada yalnızca gerçek çağrı ilanlarını alırız."""
    k, b = tr_lower(kaynak), tr_lower(baslik)
    if "tkdk" in k:
        if "çağrı ilanı" not in b:
            return True
        if any(x in b for x in ("sıkça", "sorulan", "listeleri", "sonuç")):
            return True
    return False


CAGRI_HARIC = ["ihale", "fuar", "ziyaret", "tören", "taziye", "bayram", "sonuçları", "sonuçlar",
               "açıklandı", "imzalandı", "kutlu", "gerçekleştirildi", "toplantısı", "mezun",
               "ödül töreni", "başsağlığı", "anma"]
DOSYA_UZANTI = (".pdf", ".doc", ".docx", ".xls", ".xlsx", ".zip", ".rar", ".jpg", ".jpeg", ".png", ".mp4")
SONRAKI_YAZI = {"sonraki", "ileri", "next", "sonraki sayfa", "›", "»", ">", ">>"}


def alan_adi(url):
    return urlparse(url).netloc.lower().replace("www.", "", 1)


def ayni_site(link, alan):
    a = alan_adi(link)
    return a == alan or a.endswith("." + alan)


def temiz_baslik(a):
    t = re.sub(r"\s+", " ", a.get_text(" ", strip=True))
    return t.replace("Detaylı bilgi için tıklayınız.", "").strip()


def kesfet_liste_sayfalari(kok_url, soup, alan, en_cok=6):
    """Ana sayfadaki 'Duyurular / Haberler / Destekler / Çağrılar' gibi liste sayfalarını bulur."""
    bulunan = []
    for a in soup.find_all("a", href=True):
        href = a["href"].split("#")[0].strip()
        if not href or href.startswith(("mailto:", "tel:", "javascript:")) or href.lower().endswith(DOSYA_UZANTI):
            continue
        yazi = tr_lower(a.get_text(" ", strip=True))
        if 3 <= len(yazi) <= 40 and any(k in yazi for k in LISTE_ETIKET):
            link = urljoin(kok_url, href)
            if ayni_site(link, alan) and link != kok_url and link not in bulunan:
                bulunan.append(link)
    return bulunan[:en_cok]


def cagri_baglantilari(sayfa_url, soup, alan, atla):
    """Bir liste sayfasındaki çağrıya benzeyen detay bağlantılarını {link: başlık} olarak verir."""
    sonuc = {}
    for a in soup.find_all("a", href=True):
        href = a["href"].split("#")[0].strip()
        if not href or href.startswith(("mailto:", "tel:", "javascript:")) or href.lower().endswith(DOSYA_UZANTI):
            continue
        link = urljoin(sayfa_url, href)
        if not ayni_site(link, alan) or link in atla:
            continue
        baslik = temiz_baslik(a)
        if len(baslik) < 20:
            continue
        low = tr_lower(baslik)
        if any(h in low for h in CAGRI_HARIC):
            continue
        if not any(k in low for k in CAGRI_ANAHTAR):
            continue
        sonuc.setdefault(link, baslik[:300])
    return sonuc


def sonraki_sayfa(soup, url):
    a = soup.find("a", href=True, rel=lambda r: r and "next" in (r if isinstance(r, list) else [r]))
    if not a:
        for x in soup.find_all("a", href=True):
            if tr_lower(x.get_text(" ", strip=True)) in SONRAKI_YAZI:
                a = x
                break
    return urljoin(url, a["href"]) if a else None


def fetch_genel(k, limit=None):
    kok = k["kok"]
    ad = k["ad"]
    alan = alan_adi(kok)
    max_sayfa = int(k.get("max_sayfa", 4))
    max_kayit = int(limit or k.get("max_kayit", 80))

    ana = get_soup(kok)
    listeler = list(k.get("liste_urller") or [])
    for u in kesfet_liste_sayfalari(kok, ana, alan):
        if u not in listeler:
            listeler.append(u)
    print(f"   liste sayfaları: {len(listeler)} ({', '.join(u[-40:] for u in listeler[:4])})")

    atla = {kok, *listeler}
    sonuc = dict(cagri_baglantilari(kok, ana, alan, atla))
    for liste in listeler[:8]:
        url = liste
        for _ in range(max_sayfa):
            if len(sonuc) >= max_kayit:
                break
            try:
                soup = get_soup(url)
            except Exception as e:
                print(f"   uyarı: {url[-50:]} alınamadı ({e})")
                break
            for l, b in cagri_baglantilari(url, soup, alan, atla).items():
                sonuc.setdefault(l, b)
            nxt = sonraki_sayfa(soup, url)
            if not nxt or nxt == url:
                break
            url = nxt
        if len(sonuc) >= max_kayit:
            break

    return [{"source": ad, "title": b, "url": l, "call_code": None, "deadline": None, "published_at": None}
            for l, b in list(sonuc.items())[:max_kayit]]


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


def parse_args():
    p = argparse.ArgumentParser(description="UTSO çağrı toplayıcı")
    p.add_argument("--kaynak", action="append", default=[],
                   help="Sadece bu kaynakları çalıştır (ad içinde geçen kelime). Örn: --kaynak ab --kaynak zafer")
    p.add_argument("--max", type=int, default=0,
                   help="Her kaynaktan en fazla bu kadar kayıt al (deneme için; calls.json'a DOKUNMAZ, calls.test.json'a yazar)")
    p.add_argument("--tani", action="store_true",
                   help="Kayıt toplamaz; seçilen kurumların sayfa yapısını inceleyip rapor verir")
    return p.parse_args()


def tani(k):
    """Bir kurumun neden 0 kayıt verdiğini anlamak için sayfa yapısını raporlar."""
    kok = k["kok"]
    alan = alan_adi(kok)
    print(f"\n===== {k['ad']}  ({kok})")
    try:
        r = http_get(kok)
        print(f"durum: {r.status_code} | son adres: {r.url} | boyut: {len(r.text)} karakter")
        soup = get_soup(kok)
    except Exception as e:
        print(f"AÇILAMADI: {e}")
        return
    baglantilar = soup.find_all("a", href=True)
    print(f"bağlantı: {len(baglantilar)} | script: {len(soup.find_all('script'))}")
    if len(baglantilar) < 15 and len(soup.find_all("script")) > 5:
        print("-> Sayfa büyük olasılıkla JavaScript ile oluşuyor; bu yöntemle okunamaz.")
    listeler = kesfet_liste_sayfalari(kok, soup, alan)
    print(f"bulunan liste sayfaları: {len(listeler)}")
    for u in listeler[:6]:
        print("   ", u)
    adaylar = cagri_baglantilari(kok, soup, alan, {kok, *listeler})
    print(f"ana sayfadaki çağrı benzeri bağlantı: {len(adaylar)}")
    for l, b in list(adaylar.items())[:5]:
        print("   ", b[:70], "->", l[-50:])
    print("--- menüdeki ilk 25 kısa bağlantı yazısı")
    n = 0
    for a in baglantilar:
        yazi = " ".join(a.get_text(" ", strip=True).split())
        if 3 <= len(yazi) <= 60:
            print("   ", yazi[:50], "->", a["href"][:60])
            n += 1
            if n >= 25:
                break


def main():
    args = parse_args()
    print(f"LLM sağlayıcı: {PROVIDER}")
    old = load_old()
    cfg = load_sources()
    secilen = [x.lower() for x in args.kaynak]
    limit = args.max or None

    def uygun(*adlar):
        return not secilen or any(sec in tr_lower(a) for sec in secilen for a in adlar)

    if args.tani:
        for k in cfg["kaynaklar"]:
            if uygun(k["ad"]):
                tani(k)
        return

    gorevler = []
    if uygun("tübitak", "tubitak"):
        gorevler.append(("TÜBİTAK", fetch_tubitak))
    if uygun("kosgeb"):
        gorevler.append(("KOSGEB", fetch_kosgeb))
    if cfg["eu"].get("aktif", True) and uygun("ab", "eu", "avrupa", "horizon", "erasmus"):
        gorevler.append(("AB (Funding & Tenders)", lambda: fetch_eu(cfg["eu"], limit)))
    for k in cfg["kaynaklar"]:
        if k.get("aktif", True) and uygun(k["ad"]):
            gorevler.append((k["ad"], lambda k=k: fetch_genel(k, limit)))

    items, rapor = [], []
    for name, fn in gorevler:
        print(f"\n== {name} ==")
        try:
            found = fn()
            if limit and name in ("TÜBİTAK", "KOSGEB"):
                found = found[:limit]
            print(f"{name}: {len(found)} kayıt bulundu")
            items += found
            rapor.append([name, len(found), 0, 0, ""])
        except Exception as e:
            print(f"{name} alınamadı: {e}")
            rapor.append([name, 0, 0, 0, str(e)[:80]])

    def rapor_satiri(kaynak):
        for r in rapor:
            if kaynak == r[0] or kaynak.startswith("AB - ") and r[0].startswith("AB"):
                return r
        return None

    out = []
    for i, it in enumerate(items, 1):
        print(f"[{i}/{len(items)}] {it['source']} - {it['title'][:70]}")
        it["uid"] = hashlib.sha1(it["url"].encode("utf-8")).hexdigest()
        r = rapor_satiri(it["source"])
        if it.get("hazir"):
            text, published = it["raw_content"], None
        else:
            try:
                text, published = fetch_detail(it["url"], min_words=5 if it["source"] == "KOSGEB" else 4
                                               if it["source"] not in ("TÜBİTAK",) else 0)
            except Exception as e:
                print(f"   sayfa alınamadı: {e}")
                continue
        if it["source"] not in ("TÜBİTAK",) and not it["source"].startswith("AB") and (cagri_degil(it["title"], text) or kaynaga_ozel_elen(it["source"], it["title"])):
            print("   elendi (çağrı değil: personel/sonuç ilanı)")
            if r:
                r[4] = (r[4] + " " if r[4] else "") + "~"      # elenen sayacı (raporda gösterilir)
            continue
        it["raw_content"] = text
        it["content_hash"] = hashlib.sha1(text.encode("utf-8")).hexdigest()
        it["published_at"] = it["published_at"] or published
        it["fetched_at"] = datetime.now().strftime("%Y-%m-%d %H:%M:%S")
        it.pop("hazir", None)

        # Son başvuru tarihi: önce kural (metinden), bulunamazsa aşağıda yapay zekâ önerisi
        if not it["deadline"]:
            kural_tarih = find_deadline(it["title"] + "\n" + text)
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
        if r:
            r[2] += 1
            r[3] += 1 if it.get("deadline") else 0

    hedef = OUT_FILE
    if limit:
        hedef = OUT_FILE.with_name("calls.test.json")   # deneme: asıl dosyaya dokunma
    hedef.parent.mkdir(parents=True, exist_ok=True)

    if not out:
        print("\nUYARI: hiç kayıt toplanamadı. Mevcut dosyaya DOKUNULMADI:", hedef)
    else:
        final = out
        if not limit and OUT_FILE.exists():
            try:
                eski = json.loads(OUT_FILE.read_text(encoding="utf-8"))
            except Exception:
                eski = []
            # Bu çalıştırmada kayıt getiren kaynakların eski kayıtları değişir; diğer kaynaklar korunur
            yeni_kaynaklar = {x["source"] for x in out}
            ab_calisti = any(k.startswith("AB - ") for k in yeni_kaynaklar)
            korunan = [x for x in eski
                       if x.get("source") not in yeni_kaynaklar
                       and not (ab_calisti and str(x.get("source", "")).startswith("AB - "))]
            if korunan:
                print(f"Bu çalıştırmada olmayan kaynaklardan {len(korunan)} eski kayıt korundu.")
            final = korunan + out
            OUT_FILE.with_name("calls.json.bak").write_text(
                json.dumps(eski, ensure_ascii=False), encoding="utf-8")
        hedef.write_text(json.dumps(final, ensure_ascii=False, indent=2), encoding="utf-8")
        out = final

    print("\n================ KAYNAK RAPORU ================")
    print(f"{'Kaynak':<34}{'Bulunan':>8}{'Alınan':>8}{'Tarihli':>8}  Not")
    for ad, bulunan, alinan, tarihli, hata in rapor:
        elenen = hata.count("~")
        hata = hata.replace("~", "").strip()
        durum = hata or ("0 kayıt: sayfa yapısı uymuyor olabilir" if bulunan == 0 else "")
        if elenen:
            durum = (durum + " " if durum else "") + f"({elenen} personel/sonuç ilanı elendi)"
        print(f"{ad[:33]:<34}{bulunan:>8}{alinan:>8}{tarihli:>8}  {durum}")
    if not out:
        print("\nHiçbir şey yazılmadı. Yukarıdaki kaynak raporuna bakın; gerekirse: python collector\\collect_calls.py --tani")
        return
    print(f"\nBitti: dosyada toplam {len(out)} kayıt var -> {hedef}")
    if limit:
        print("Bu bir DENEME çalıştırmasıydı; php artisan calls:import komutunu çalıştırmayın.")
    else:
        print("Şimdi şunu çalıştırın:  php artisan calls:import")


if __name__ == "__main__":
    main()