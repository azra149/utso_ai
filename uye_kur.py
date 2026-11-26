"""
Üye (misafir) sistemi: mevcut dosyalara gereken eklemeleri yapar.
Çalıştırma (projenin ana klasöründe):   python uye_kur.py
Hepsi ya da hiçbiri: bir değişiklik yapılamazsa hiçbir dosyaya dokunmaz. İki kez çalıştırmak zararsızdır.
"""
import shutil
import sys
from pathlib import Path

KOK = Path.cwd()
if not (KOK / "artisan").exists():
    print("HATA: Bu komutu projenin ana klasöründe (artisan dosyasının olduğu yerde) çalıştırın.")
    sys.exit(1)

PERSONEL = "['super-admin', 'yonetici', 'uzman', 'mali-idari', 'birim']"


def oku(yol):
    with open(yol, "r", encoding="utf-8", newline="") as f:
        return f.read()


def yaz(yol, metin):
    with open(yol, "w", encoding="utf-8", newline="") as f:
        f.write(metin)


def _duz(metin):
    return metin.replace("\r\n", "\n"), "\r\n" in metin


def _geri(duz, crlf):
    return duz.replace("\n", "\r\n") if crlf else duz


def degistir(metin, eski, yeni, hepsi=False):
    duz, crlf = _duz(metin)
    if eski not in duz:
        return None
    duz = duz.replace(eski, yeni) if hepsi else duz.replace(eski, yeni, 1)
    return _geri(duz, crlf)


def once_ekle(metin, satir_parcasi, eklenecek):
    duz, crlf = _duz(metin)
    satirlar = duz.split("\n")
    for i, s in enumerate(satirlar):
        if satir_parcasi in s:
            satirlar[i:i] = eklenecek.split("\n")
            return _geri("\n".join(satirlar), crlf)
    return None


def sonra_ekle(metin, satir_parcasi, eklenecek):
    duz, crlf = _duz(metin)
    satirlar = duz.split("\n")
    for i, s in enumerate(satirlar):
        if satir_parcasi in s:
            satirlar[i + 1:i + 1] = eklenecek.split("\n")
            return _geri("\n".join(satirlar), crlf)
    return None


# ------------------------------------------------------------ eklenecek parçalar
ROTALAR = """    // Üye paneli: hesap açan herkes (onay gerekmez); yalnızca kendi bildirimleri ve çağrı eşleştirici
    Route::prefix('uye')->middleware('role:uye')->name('uye.')->group(function () {
        Route::get('/', [\\App\\Http\\Controllers\\Uye\\PanelController::class, 'index'])->name('panel');
        Route::resource('ihtiyac', \\App\\Http\\Controllers\\Uye\\IhtiyacController::class)
            ->parameters(['ihtiyac' => 'demand'])
            ->except(['show']);
        Route::get('eslestirici', [\\App\\Http\\Controllers\\Admin\\MatcherController::class, 'index'])->name('eslestirici.index');
        Route::post('eslestirici', [\\App\\Http\\Controllers\\Admin\\MatcherController::class, 'match'])
            ->middleware('throttle:10,1')
            ->name('eslestirici.match');
    });
"""

DASHBOARD_ESKI = "Route::get('/dashboard', fn () => redirect()->route('admin.dashboard'))->name('dashboard');"
DASHBOARD_YENI = ("Route::get('/dashboard', fn () => redirect()->route(\n"
                  "        auth()->user()->hasAnyRole(" + PERSONEL + ") ? 'admin.dashboard' : 'uye.panel'\n"
                  "    ))->name('dashboard');")

LOGIN_ESKI = "return redirect()->intended(route('admin.radar.index'))->with('success', 'Hoş geldiniz!');"
LOGIN_YENI = ("// Üye (personel olmayan) kullanıcılar kendi paneline gider\n"
              "            if (! $request->user()->hasAnyRole(" + PERSONEL + ")) {\n"
              "                return redirect()->route('uye.panel')->with('success', 'Hoş geldiniz!');\n"
              "            }\n\n"
              "            return redirect()->intended(route('admin.radar.index'))->with('success', 'Hoş geldiniz!');")

REGISTER_YENI = """    // Üye kaydı: onay gerekmez; hesap "Üye" rolüyle açılır ve kullanıcı doğrudan Üye Paneline girer
    public function register(Request $request)
    {
        // Gizli "website" alanını yalnızca botlar doldurur: sessizce geri gönder
        if ($request->filled('website')) {
            return redirect()->route('login');
        }

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $kayit = \\Illuminate\\Support\\Facades\\DB::transaction(function () use ($data) {
            \\Spatie\\Permission\\Models\\Role::findOrCreate('uye', 'web');

            $yeni = User::create([
                'name' => $data['name'],
                'email' => mb_strtolower($data['email']),
                'password' => $data['password'], // User modelindeki 'hashed' ayarı şifreler
            ]);
            $yeni->assignRole('uye');

            return $yeni;
        });

        // Yöneticilere bilgi ver (başarısız olsa bile kayıt tamamlanır)
        try {
            \\Illuminate\\Support\\Facades\\Notification::send(
                User::role(['super-admin', 'yonetici'])->get(),
                new \\App\\Notifications\\YeniKayitTalebi($kayit->name, $kayit->email)
            );
        } catch (\\Throwable $e) {
            report($e);
        }

        Auth::login($kayit);
        $request->session()->regenerate();

        return redirect()->route('uye.panel')->with('success', 'Hesabınız oluşturuldu. Hoş geldiniz!');
    }
"""

UYARI_MADDE = """        // Üyelerden gelen, henüz incelenmemiş ihtiyaç bildirimleri
        $uyeBekleyen = \\App\\Models\\Demand::whereNotNull('user_id')->where('status', 'Beklemede')->count();
        if ($uyeBekleyen > 0) {
            $maddeler[] = "{$uyeBekleyen} üye ihtiyaç bildirimi incelemenizi bekliyor (İhtiyaç & Talep Havuzu).";
        }
"""


def register_degistir(metin):
    duz, crlf = _duz(metin)
    satirlar = duz.split("\n")
    bas = son = None
    for i, s in enumerate(satirlar):
        if bas is None and "// Kayıt talebi:" in s:
            bas = i
        if "public function logout" in s:
            son = i
            break
    if bas is None or son is None or son <= bas:
        return None
    satirlar[bas:son] = REGISTER_YENI.rstrip("\n").split("\n") + [""]
    return _geri("\n".join(satirlar), crlf)


# ------------------------------------------------------------ yamalar
icerik, sorunlar, sonuc = {}, [], []


def al(dosya):
    yol = KOK / dosya
    if not yol.exists():
        sorunlar.append(f"{dosya} bulunamadı")
        return None
    if dosya not in icerik:
        icerik[dosya] = oku(yol)
    return icerik[dosya]


def uygula(dosya, ne, isaret, islem):
    m = al(dosya)
    if m is None:
        return
    if isaret in m:
        sonuc.append(f"  zaten var {ne}")
        return
    yeni = islem(m)
    if yeni is None:
        sorunlar.append(f"{dosya}: değişecek yer bulunamadı -> {ne}")
        return
    icerik[dosya] = yeni
    sonuc.append(f"  YAPILDI   {ne}")


uygula("routes/web.php", "Üye paneli adresleri", "role:uye",
       lambda m: once_ekle(m, "// Kullanıcı yönetimi: sadece yönetici ve süper yönetici", ROTALAR))
uygula("routes/web.php", "/dashboard: üye ve personel ayrımı", "'uye.panel'",
       lambda m: degistir(m, DASHBOARD_ESKI, DASHBOARD_YENI))

uygula("app/Http/Controllers/AuthController.php", "Giriş: üye rolü kabul edilir", "'birim', 'uye']",
       lambda m: degistir(m, "hasAnyRole(" + PERSONEL + ")", "hasAnyRole(['super-admin', 'yonetici', 'uzman', 'mali-idari', 'birim', 'uye'])"))
uygula("app/Http/Controllers/AuthController.php", "Giriş: üye kendi paneline yönlenir", "Üye (personel olmayan)",
       lambda m: degistir(m, LOGIN_ESKI, LOGIN_YENI))
uygula("app/Http/Controllers/AuthController.php", "Kayıt: onaysız üyelik", "Üye kaydı: onay gerekmez", register_degistir)

uygula("app/Http/Controllers/Admin/UserController.php", "Rol listesine 'Üye (Misafir)'", "'uye'",
       lambda m: sonra_ekle(m, "=> 'Birim Temsilcisi',", "        'uye'         => 'Üye (Misafir)',"))
uygula("app/Services/UyariServisi.php", "Günlük özete: bekleyen üye bildirimleri", "uyeBekleyen",
       lambda m: once_ekle(m, "// 6) Sadece yönetici ve süper yöneticiye", UYARI_MADDE))
uygula("app/Http/Controllers/Admin/MatcherController.php", "Eşleştirici: üyeler için ayrı görünüm", "uye.eslestirici",
       lambda m: degistir(m, "view('admin.matcher.index', [",
                          "view(request()->routeIs('uye.*') ? 'uye.eslestirici' : 'admin.matcher.index', [", hepsi=True))
uygula("resources/views/profile/edit.blade.php", "Profil sayfası: üyeler için üye düzeni", "layouts.uye",
       lambda m: degistir(m, "@extends('layouts.admin')",
                          "@extends(request()->user()->hasAnyRole(" + PERSONEL + ") ? 'layouts.admin' : 'layouts.uye')"))
uygula("resources/views/auth/login.blade.php", "Giriş sayfası: 'Üye olun'", "Üye olun",
       lambda m: degistir(m, "Kayıt talebi oluşturun", "Üye olun"))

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

yedek = KOK / "yedek_uygula"
for d in degisen:
    hedef = yedek / (d + ".uye")
    hedef.parent.mkdir(parents=True, exist_ok=True)
    if not hedef.exists():
        shutil.copy2(KOK / d, hedef)
    yaz(KOK / d, icerik[d])

print(f"\nTamam: {len(degisen)} dosya güncellendi.")
