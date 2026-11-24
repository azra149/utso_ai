"""
UTSO paketi: mevcut dosyalara gereken küçük eklemeleri otomatik yapar.
Çalıştırma (projenin ana klasöründe):   python uygula.py

- Hepsi ya da hiçbiri: bir ekleme yapılamazsa HİÇBİR dosyaya dokunmaz, nedenini yazar.
- Değişecek dosyaların eski halini "yedek_uygula" klasörüne kopyalar.
- İki kez çalıştırmak zararsızdır (zaten eklenmiş olanı atlar).
"""
import re
import shutil
import sys
from pathlib import Path

KOK = Path.cwd()
if not (KOK / "artisan").exists():
    print("HATA: Bu komutu projenin ana klasöründe (artisan dosyasının olduğu yerde) çalıştırın.")
    sys.exit(1)


# ------------------------------------------------------------------ yardımcılar
def oku(yol):
    with open(yol, "r", encoding="utf-8", newline="") as f:
        return f.read()


def yaz(yol, metin):
    with open(yol, "w", encoding="utf-8", newline="") as f:
        f.write(metin)


def satirlara_bol(metin):
    return re.findall(r"[^\n]*\n|[^\n]+", metin)


def satir_ara(parca, baslangic=0):
    """Verilen yazıyı içeren ilk satırın numarasını döndürür."""
    def bul(satirlar):
        for i in range(baslangic, len(satirlar)):
            if parca in satirlar[i]:
                return i
        return None
    return bul


def ekle(metin, bul, yer, eklenecek):
    """'bul' ile bulunan satırın önüne ya da sonrasına satır(lar) ekler. Bulamazsa None döner."""
    eol = "\r\n" if "\r\n" in metin else "\n"
    satirlar = satirlara_bol(metin)
    i = bul(satirlar)
    if i is None:
        return None
    blok = [s + eol for s in eklenecek.split("\n")]
    if yer == "sonra":
        if not satirlar[i].endswith("\n"):
            satirlar[i] += eol
        konum = i + 1
    else:
        konum = i
    satirlar[konum:konum] = blok
    return "".join(satirlar)


def sona_ekle(metin, eklenecek):
    eol = "\r\n" if "\r\n" in metin else "\n"
    if not metin.endswith("\n"):
        metin += eol
    return metin + "".join(s + eol for s in eklenecek.split("\n"))


# ------------------------------------------------------------------ eklenecek parçalar
ROTALAR = """        Route::post('radar/guncelle', [\\App\\Http\\Controllers\\Admin\\CagriGuncelleController::class, 'baslat'])
            ->middleware(['role:super-admin|yonetici|uzman', 'throttle:3,1'])
            ->name('admin.radar.guncelle');
        Route::get('bildirimler', [\\App\\Http\\Controllers\\Admin\\BildirimController::class, 'index'])->name('admin.bildirimler');
        Route::post('bildirimler/okundu', [\\App\\Http\\Controllers\\Admin\\BildirimController::class, 'okundu'])->name('admin.bildirimler.okundu');
        Route::get('islem-gecmisi', [\\App\\Http\\Controllers\\Admin\\ActivityLogController::class, 'index'])
            ->middleware('role:super-admin|yonetici')
            ->name('admin.islem-gecmisi');
        Route::get('raporlar/yonetim/indir', [\\App\\Http\\Controllers\\Admin\\ReportExportController::class, 'yonetim'])
            ->middleware('role:super-admin|yonetici|uzman|mali-idari')
            ->name('admin.reports.export.yonetim');
        Route::get('raporlar/proje/{project}/teknik/indir', [\\App\\Http\\Controllers\\Admin\\ReportExportController::class, 'teknik'])
            ->middleware('role:super-admin|yonetici|uzman|mali-idari')
            ->name('admin.reports.export.teknik');
        Route::get('raporlar/proje/{project}/finansal/indir', [\\App\\Http\\Controllers\\Admin\\ReportExportController::class, 'finansal'])
            ->middleware('role:super-admin|yonetici|uzman|mali-idari')
            ->name('admin.reports.export.finansal');"""

ZAMANLAYICI = """
// UTSO otomatik görevler (zamanlayıcı çalışıyorsa): çağrılar her gün 06:00, uyarılar her gün 08:00
\\Illuminate\\Support\\Facades\\Schedule::command('calls:guncelle')->dailyAt('06:00')->withoutOverlapping();
\\Illuminate\\Support\\Facades\\Schedule::command('uyari:gonder')->dailyAt('08:00');"""

IMPORT_ATLA = """            if (\\App\\Models\\ExternalCall::cagriDegil($it['source'] ?? '', $it['title'] ?? '')) {
                continue;
            }"""

RADAR_DUGME = """@php $guncelleniyor = \\App\\Http\\Controllers\\Admin\\CagriGuncelleController::suruyor(); @endphp
@hasanyrole('super-admin|yonetici|uzman')
<div class="d-flex justify-content-end align-items-center gap-2 mb-2">
    @if($guncelleniyor)
        <span class="text-muted small">Güncelleme arka planda sürüyor, bitince sayfayı yenileyin.</span>
    @endif
    <form method="POST" action="{{ route('admin.radar.guncelle') }}" onsubmit="return confirm('Çağrılar internetten yeniden toplanacak. Bu işlem 10-30 dakika sürebilir ve arka planda çalışır. Başlatılsın mı?')">
        @csrf
        <button type="submit" class="btn btn-outline-primary btn-sm" {{ $guncelleniyor ? 'disabled' : '' }}>
            {{ $guncelleniyor ? 'Güncelleniyor...' : 'Çağrıları güncelle' }}
        </button>
    </form>
</div>
@endhasanyrole
"""

ZIL = """                        @php
                            try { $okunmamisBildirim = request()->user()->unreadNotifications()->count(); } catch (\\Throwable $e) { $okunmamisBildirim = 0; }
                        @endphp
                        <div class="nav-item me-2">
                            <a href="{{ route('admin.bildirimler') }}" class="nav-link px-2 position-relative" title="Bildirimler">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                                @if($okunmamisBildirim > 0)
                                    <span class="badge bg-red text-red-fg" style="position:absolute; top:0; right:-2px; font-size:.6rem; padding:.2em .45em;">{{ $okunmamisBildirim > 9 ? '9+' : $okunmamisBildirim }}</span>
                                @endif
                            </a>
                        </div>"""

MENU_GECMIS = """                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('admin.islem-gecmisi') ? 'active' : '' }}" href="{{ route('admin.islem-gecmisi') }}">
                                <span class="nav-link-icon d-md-none d-lg-inline-block">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 15 14"/></svg>
                                </span>
                                <span class="nav-link-title">İşlem Geçmişi</span>
                            </a>
                        </li>"""

def rapor_dugmeleri(rota):
    return (
        "    <a href=\"{{ route('admin.reports.export.%s', [$project->id, 'format' => 'pdf']) }}\" class=\"btn btn-outline-danger\">PDF indir</a>\n"
        "    <a href=\"{{ route('admin.reports.export.%s', [$project->id, 'format' => 'xlsx']) }}\" class=\"btn btn-outline-success\">Excel (.xlsx) indir</a>"
    ) % (rota, rota)

YONETIM_DUGMELERI = """@section('actions')
    <a href="{{ route('admin.reports.export.yonetim', ['format' => 'pdf']) }}" class="btn btn-outline-danger">PDF indir</a>
    <a href="{{ route('admin.reports.export.yonetim', ['format' => 'xlsx']) }}" class="btn btn-outline-success">Excel (.xlsx) indir</a>
@endsection
"""

LOG_MODELLERI = [
    "Project", "Task", "Risk", "Demand", "Evaluation", "ProjectGate", "ProjectPartner", "Partner",
    "BudgetPayment", "BudgetItem", "FundingCall", "WorkPackage", "Procurement", "KnowledgeBase", "KpiEntry",
]


# ------------------------------------------------------------------ bulucular (özel)
def zil_yeri(satirlar):
    for i, s in enumerate(satirlar):
        if 'id="userDropdown"' in s and i > 0 and "nav-item dropdown" in satirlar[i - 1]:
            return i - 1
    return None


def menu_yeri(satirlar):
    for i, s in enumerate(satirlar):
        if "route('admin.users.index')" in s:
            for j in range(i, len(satirlar)):
                if "@endhasanyrole" in satirlar[j]:
                    return j
            return None
    return None


def bolum_icerik_yeri(satirlar):
    for i, s in enumerate(satirlar):
        if s.strip() == "@section('content')":
            return i
    return None


def sinif_govdesi(satirlar):
    for i, s in enumerate(satirlar):
        if re.match(r"^\s*(final\s+|abstract\s+)?class\s+\w+", s):
            if "{" in s:
                return i
            for j in range(i + 1, min(i + 4, len(satirlar))):
                if satirlar[j].strip() == "{":
                    return j
            return None
    return None


# ------------------------------------------------------------------ yama listesi
# (dosya, ne, işaret [zaten varsa atla], işlem)
YAMALAR = [
    ("routes/web.php", "Yeni sayfa adresleri (güncelle, bildirim, işlem geçmişi, rapor indirme)", "admin.radar.guncelle",
     lambda m: ekle(m, satir_ara("->name('admin.radar.index')"), "sonra", ROTALAR)),
    ("routes/console.php", "Otomatik görevler (zamanlayıcı)", "calls:guncelle",
     lambda m: sona_ekle(m, ZAMANLAYICI)),
    ("app/Console/Commands/ImportExternalCalls.php", "Çağrı olmayan sayfaları aktarma", "cagriDegil",
     lambda m: ekle(m, satir_ara("foreach ($items as $it) {"), "sonra", IMPORT_ATLA)),
    ("resources/views/admin/radar/index.blade.php", "Radar: 'Çağrıları güncelle' düğmesi", "admin.radar.guncelle",
     lambda m: ekle(m, satir_ara("<!-- Arama -->"), "once", RADAR_DUGME)),
    ("resources/views/layouts/admin.blade.php", "Üst çubuk: bildirim zili", "admin.bildirimler",
     lambda m: ekle(m, zil_yeri, "once", ZIL)),
    ("resources/views/layouts/admin.blade.php", "Menü: İşlem Geçmişi", "admin.islem-gecmisi",
     lambda m: ekle(m, menu_yeri, "once", MENU_GECMIS)),
    ("resources/views/admin/reports/technical.blade.php", "Teknik rapor: PDF/Excel düğmeleri", "admin.reports.export.teknik",
     lambda m: ekle(m, satir_ara("Excel olarak indir"), "sonra", rapor_dugmeleri("teknik"))),
    ("resources/views/admin/reports/financial.blade.php", "Finansal rapor: PDF/Excel düğmeleri", "admin.reports.export.finansal",
     lambda m: ekle(m, satir_ara("Excel olarak indir"), "sonra", rapor_dugmeleri("finansal"))),
    ("resources/views/admin/reports/management.blade.php", "Yönetim raporu: PDF/Excel düğmeleri", "admin.reports.export.yonetim",
     lambda m: ekle(m, bolum_icerik_yeri, "once", YONETIM_DUGMELERI)),
]

for model in LOG_MODELLERI:
    YAMALAR.append((
        f"app/Models/{model}.php", f"İşlem geçmişi: {model}", "Loglanir",
        lambda m: ekle(m, sinif_govdesi, "sonra", "    use \\App\\Models\\Concerns\\Loglanir;"),
    ))


# ------------------------------------------------------------------ çalıştır
icerik = {}      # dosya -> güncel metin
degisen = set()
sorunlar = []
sonuc_satirlari = []

for dosya, ne, isaret, islem in YAMALAR:
    yol = KOK / dosya
    isim = dosya.replace("\\", "/")
    is_model = isim.startswith("app/Models/")

    if not yol.exists():
        if is_model:
            sonuc_satirlari.append(f"  atlandı   {ne} (dosya yok)")
            continue
        sorunlar.append(f"{dosya} bulunamadı  ->  {ne}")
        continue

    if dosya not in icerik:
        icerik[dosya] = oku(yol)

    if isaret in icerik[dosya]:
        sonuc_satirlari.append(f"  zaten var {ne}")
        continue

    yeni = islem(icerik[dosya])
    if yeni is None:
        if is_model:
            sonuc_satirlari.append(f"  atlandı   {ne} (sınıf yapısı tanınmadı; sorun değil)")
            continue
        sorunlar.append(f"{dosya}: eklenecek yer bulunamadı  ->  {ne}")
        continue

    icerik[dosya] = yeni
    degisen.add(dosya)
    sonuc_satirlari.append(f"  EKLENDİ   {ne}")

print("\n".join(sonuc_satirlari))

if sorunlar:
    print("\nHİÇBİR DOSYA DEĞİŞTİRİLMEDİ. Şu eklemeler yapılamadı:")
    for s in sorunlar:
        print("  -", s)
    print("\nBu çıktıyı Claude'a gönderin; elle ekleme yolunu birlikte yaparız.")
    sys.exit(1)

if not degisen:
    print("\nYapılacak yeni ekleme yok (hepsi zaten uygulanmış).")
    sys.exit(0)

yedek = KOK / "yedek_uygula"
for dosya in sorted(degisen):
    hedef = yedek / dosya
    hedef.parent.mkdir(parents=True, exist_ok=True)
    if not hedef.exists():
        shutil.copy2(KOK / dosya, hedef)
    yaz(KOK / dosya, icerik[dosya])

print(f"\nTamam: {len(degisen)} dosya güncellendi. Eski halleri 'yedek_uygula' klasöründe.")
