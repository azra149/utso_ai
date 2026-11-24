<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>UTSO Proje Yönetim Sistemi</title>

    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Source+Sans+3:wght@400;500;600;700&family=Source+Serif+4:wght@600;700&display=swap" rel="stylesheet">

    {{-- Breeze'in diğer sayfaları için korunuyor; derlenmiş dosya yoksa hata vermesin diye kontrol var --}}
    @if(file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif

    <style>
        :root {
            --navy: #142D4E; --navy-2: #1D5278; --gold: #B89555;
            --bg: #F4F6F8; --text: #1b2735; --muted: #5f6b7a; --line: #dfe5ee;
        }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: 'Source Sans 3', 'Segoe UI', system-ui, sans-serif; color: var(--text); background: var(--bg); }

        .giris { min-height: 100vh; display: flex; }

        /* ---------- Sol panel ---------- */
        .giris-sol {
            position: relative; overflow: hidden; flex: 1.15 1 0; min-width: 0;
            background: linear-gradient(155deg, #142D4E 0%, #1a456d 55%, #1D5278 100%);
            color: #fff; display: flex;
        }
        .giris-sol::before {              /* ince çapraz çizgiler */
            content: ''; position: absolute; inset: 0; opacity: .5;
            background-image: repeating-linear-gradient(135deg, rgba(255,255,255,.045) 0, rgba(255,255,255,.045) 1px, transparent 1px, transparent 28px);
        }
        .giris-sol::after {               /* altın çizgi */
            content: ''; position: absolute; top: 0; right: 0; bottom: 0; width: 5px;
            background: linear-gradient(180deg, var(--gold), #d8bd86 50%, var(--gold));
        }
        .halka {                          /* arka plandaki büyük daire (logodaki daireyi anımsatır) */
            position: absolute; width: 560px; height: 560px; right: -190px; bottom: -210px;
            border-radius: 50%; border: 56px solid rgba(184,149,85,.16);
        }
        .halka.kucuk { width: 300px; height: 300px; right: 140px; bottom: -120px; border-width: 28px; border-color: rgba(255,255,255,.06); }

        .sol-ic {
            position: relative; z-index: 1; width: 100%; max-width: 640px; margin: 0 auto;
            padding: 3rem 3.5rem; display: flex; flex-direction: column; justify-content: space-between; gap: 2.5rem;
        }
        .giris-marka img { height: 110px; width: auto; filter: brightness(0) invert(1); display: block; }

        .rozet {
            display: inline-block; font-size: .78rem; font-weight: 600; letter-spacing: .12em; text-transform: uppercase;
            color: #e6d3a8; border: 1px solid rgba(184,149,85,.55); border-radius: 999px; padding: .3rem .85rem; margin-bottom: 1.1rem;
        }
        .giris-baslik { font: 700 2.5rem/1.18 'Source Serif 4', Georgia, serif; margin: 0 0 1rem; max-width: 16ch; }
        .giris-aciklama { color: rgba(255,255,255,.78); max-width: 46ch; line-height: 1.65; margin: 0 0 2rem; font-size: 1.05rem; }

        .ozellikler { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: 1rem; }
        .ozellikler li { display: flex; align-items: flex-start; gap: .9rem; }
        .ikon {
            flex: 0 0 40px; width: 40px; height: 40px; border-radius: 12px;
            background: rgba(255,255,255,.1); border: 1px solid rgba(255,255,255,.16);
            display: flex; align-items: center; justify-content: center; color: #e6d3a8;
        }
        .ikon svg { width: 20px; height: 20px; }
        .ozellikler strong { display: block; font-weight: 600; font-size: 1rem; }
        .ozellikler span.not { display: block; color: rgba(255,255,255,.68); font-size: .92rem; line-height: 1.45; }

        .giris-alt { font-size: .82rem; color: rgba(255,255,255,.55); }

        /* ---------- Sağ panel ---------- */
        .giris-sag { flex: 1 1 0; min-width: 0; display: flex; align-items: center; justify-content: center; padding: 2rem; }
        .giris-kutu {
            width: 100%; max-width: 420px; background: #fff; border: 1px solid #e8ecf2; border-radius: 18px;
            padding: 2.4rem 2.25rem; box-shadow: 0 1px 2px rgba(20,45,78,.05), 0 24px 48px -24px rgba(20,45,78,.28);
        }
        .mobil-logo { display: none; }
        .giris-kutu h2 { font: 700 1.65rem 'Source Serif 4', Georgia, serif; color: var(--navy); margin: 0 0 .3rem; }
        .giris-kutu .alt { color: var(--muted); margin: 0 0 1.6rem; line-height: 1.5; }
        .altin-cizgi { width: 44px; height: 3px; border-radius: 3px; background: var(--gold); margin: 0 0 1rem; }

        /* Form (login, register, şifre sayfaları ortak) */
        .form-label { display: block; font-weight: 600; font-size: .9rem; color: var(--navy); margin-bottom: .35rem; }
        .form-control {
            width: 100%; padding: .75rem .9rem; font: inherit; border: 1px solid var(--line);
            border-radius: 10px; background: #fff; color: var(--text); transition: border-color .15s, box-shadow .15s;
        }
        .form-control::placeholder { color: #9aa4b2; }
        .form-control:focus { outline: none; border-color: var(--navy-2); box-shadow: 0 0 0 4px rgba(29,82,120,.14); }
        .mb-3 { margin-bottom: 1rem; } .mb-4 { margin-bottom: 1.25rem; } .mt-4 { margin-top: 1.25rem; }
        .form-check { display: flex; align-items: center; gap: .5rem; }
        .form-check-input { width: 1rem; height: 1rem; accent-color: var(--navy-2); }
        .form-check-label { color: var(--muted); font-size: .9rem; }
        .btn { display: inline-block; cursor: pointer; font: inherit; font-weight: 600; border: 0; border-radius: 10px; padding: .8rem 1rem; transition: background .15s, transform .05s; }
        .btn-primary { background: var(--navy-2); color: #fff; }
        .btn-primary:hover { background: var(--navy); }
        .btn:active { transform: translateY(1px); }
        .btn:focus-visible { outline: 2px solid var(--gold); outline-offset: 2px; }
        .w-100 { width: 100%; }
        .alert-danger { background: #fdecec; border: 1px solid #f3c1c3; color: #8f1d22; border-radius: 10px; padding: .7rem .9rem; font-size: .92rem; }
        .giris-kutu a { color: var(--navy-2); font-weight: 600; }

        /* Şifre göster / gizle */
        .sifre-sarmal { position: relative; }
        .sifre-sarmal .form-control { padding-right: 3.1rem; }
        .sifre-goz {
            position: absolute; right: .35rem; top: 50%; transform: translateY(-50%);
            border: 0; background: transparent; color: var(--muted); cursor: pointer; padding: .5rem; border-radius: 8px; line-height: 0;
        }
        .sifre-goz:hover { color: var(--navy); background: #f1f4f9; }
        .sifre-goz svg { width: 20px; height: 20px; }

        .guvenlik { display: flex; align-items: center; justify-content: center; gap: .45rem; margin-top: 1.4rem; color: #8a94a3; font-size: .82rem; }
        .guvenlik svg { width: 15px; height: 15px; }

        /* ---------- Telefon / dar ekran ---------- */
        @media (max-width: 900px) {
            .giris { flex-direction: column; }
            .giris-sol { flex: none; }
            .sol-ic { padding: 1.5rem 1.5rem 1.6rem; gap: 1rem; }
            .giris-marka img { height: 56px; }
            .giris-baslik { font-size: 1.5rem; margin-bottom: .4rem; }
            .giris-aciklama, .ozellikler, .giris-alt, .rozet, .halka { display: none; }
            .giris-sag { padding: 1.25rem; }
            .giris-kutu { padding: 1.75rem 1.4rem; }
        }
    </style>
</head>
<body>
    <div class="giris">
        <section class="giris-sol">
            <div class="halka"></div><div class="halka kucuk"></div>
            <div class="sol-ic">
                <div class="giris-marka">
                    @php
                        $logo = file_exists(public_path('images/utso-logo.png')) ? 'images/utso-logo.png' : 'images/utso_logo.png';
                    @endphp
                    <img src="{{ asset($logo) }}" alt="Uşak Ticaret ve Sanayi Odası">
                </div>

                <div>
                    <span class="rozet">Proje Yönetim Sistemi</span>
                    <h1 class="giris-baslik">Üyelerimizin projeleri, tek merkezden.</h1>
                    <p class="giris-aciklama">
                        Fon çağrılarını izleyin, ihtiyaçları projeye dönüştürün ve başvurudan kapanışa kadar
                        her adımı Proje Departmanı olarak birlikte yönetin.
                    </p>

                    <ul class="ozellikler">
                        <li>
                            <span class="ikon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/></svg></span>
                            <div><strong>Çağrı Radarı</strong><span class="not">Ulusal ve AB fon çağrıları tek ekranda, Türkçe özetle.</span></div>
                        </li>
                        <li>
                            <span class="ikon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7h18M3 12h18M3 17h12"/></svg></span>
                            <div><strong>Proje yönetimi</strong><span class="not">İhtiyaçtan başvuruya, uygulamadan kapanışa her adım kayıt altında.</span></div>
                        </li>
                        <li>
                            <span class="ikon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/></svg></span>
                            <div><strong>Raporlama</strong><span class="not">Yönetim, teknik ve finansal raporlar tek tıkla hazır.</span></div>
                        </li>
                    </ul>
                </div>

                <div class="giris-alt">Proje Yönetim Sistemi (UPYS) &copy; {{ date('Y') }} · Uşak Ticaret ve Sanayi Odası</div>
            </div>
        </section>

        <section class="giris-sag">
            <div class="giris-kutu">
                {{ $slot }}
                <div class="guvenlik">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                    Yalnızca yetkili kullanıcılar içindir
                </div>
            </div>
        </section>
    </div>

    <script>
        // Şifre alanındaki göz düğmesi
        document.querySelectorAll('.sifre-goz').forEach(function (dugme) {
            dugme.addEventListener('click', function () {
                var alan = dugme.parentElement.querySelector('input');
                alan.type = alan.type === 'password' ? 'text' : 'password';
                dugme.setAttribute('aria-label', alan.type === 'password' ? 'Şifreyi göster' : 'Şifreyi gizle');
            });
        });
    </script>
</body>
</html>
