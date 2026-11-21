<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>UTSO Proje Yönetim Sistemi</title>

        <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Source+Sans+3:wght@400;500;600;700&family=Source+Serif+4:wght@600;700&display=swap" rel="stylesheet">

        <!-- Scripts (Breeze'in diğer giriş sayfaları için korunuyor) -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <style>
            :root {
                --utso-navy: #0c2340; --utso-navy-2: #15375f;
                --utso-red: #b3282d; --utso-gold: #c8a24a;
                --utso-text: #1b2735; --utso-muted: #5f6b7a; --utso-line: #d3dae5;
            }
            body { margin: 0; font-family: 'Source Sans 3', 'Segoe UI', system-ui, sans-serif; color: var(--utso-text); }
            .giris { min-height: 100vh; display: grid; grid-template-columns: minmax(0, 1.1fr) minmax(0, 1fr); }

            /* Sol panel: kurum kimliği + halı motifi */
            .giris-sol {
                position: relative; overflow: hidden;
                background-color: var(--utso-navy);
                background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='56' height='56' viewBox='0 0 56 56'%3E%3Cpath d='M28 4l24 24-24 24L4 28z' fill='none' stroke='%23ffffff' stroke-opacity='.07' stroke-width='1.5'/%3E%3Cpath d='M28 16l12 12-12 12-12-12z' fill='none' stroke='%23c8a24a' stroke-opacity='.22' stroke-width='1.5'/%3E%3Cpath d='M25 25h6v6h-6z' fill='%23b3282d' fill-opacity='.55'/%3E%3C/svg%3E");
                color: #fff; padding: 3rem 3.5rem;
                display: flex; flex-direction: column; justify-content: space-between;
            }
            .giris-sol::after { content: ''; position: absolute; inset: 0 0 0 auto; width: 6px; background: var(--utso-red); }
            .giris-marka { display: flex; align-items: center; gap: .9rem; }
               .giris-marka img { height: 90px; filter: brightness(0) invert(1); }
            .giris-isaret {
                width: 56px; height: 56px; border-radius: 14px; background: var(--utso-red);
                display: grid; place-items: center; font: 700 1.8rem 'Source Serif 4', Georgia, serif;
                box-shadow: inset 0 0 0 2px rgba(200,162,74,.85);
            }
            .giris-marka strong { display: block; font: 700 1.5rem/1.1 'Source Serif 4', Georgia, serif; letter-spacing: .02em; }
            .giris-marka span { font-size: .85rem; color: rgba(255,255,255,.7); }
            .giris-baslik { font: 700 2.4rem/1.2 'Source Serif 4', Georgia, serif; max-width: 17ch; margin: 0 0 1rem; }
            .giris-aciklama { color: rgba(255,255,255,.75); max-width: 44ch; line-height: 1.6; margin: 0; }
            .giris-alt { font-size: .82rem; color: rgba(255,255,255,.5); }

            /* Sağ panel: form */
            .giris-sag { display: grid; place-items: center; padding: 2rem; background: #f7f8fb; }
            .giris-kutu { width: 100%; max-width: 380px; }
            .giris-kutu h2 { font: 700 1.6rem 'Source Serif 4', Georgia, serif; color: var(--utso-navy); margin: 0 0 .35rem; }
            .giris-kutu .alt { color: var(--utso-muted); margin: 0 0 1.75rem; }

            /* login.blade.php'deki Bootstrap sınıfları burada tanımlı */
            .form-label { display: block; font-weight: 600; font-size: .9rem; color: var(--utso-navy); margin-bottom: .35rem; }
            .form-control {
                width: 100%; box-sizing: border-box; padding: .7rem .85rem; font: inherit;
                border: 1px solid var(--utso-line); border-radius: 8px; background: #fff; color: var(--utso-text);
            }
            .form-control:focus { outline: none; border-color: var(--utso-navy-2); box-shadow: 0 0 0 4px rgba(21,55,95,.14); }
            .mb-3 { margin-bottom: 1rem; } .mb-4 { margin-bottom: 1.25rem; } .mt-4 { margin-top: 1.25rem; }
            .form-check { display: flex; align-items: center; gap: .5rem; }
            .form-check-input { width: 1rem; height: 1rem; accent-color: var(--utso-navy-2); }
            .form-check-label { color: var(--utso-muted); font-size: .9rem; }
            .btn { display: inline-block; cursor: pointer; font: inherit; font-weight: 600; border: 0; border-radius: 8px; padding: .75rem 1rem; }
            .btn-primary { background: var(--utso-navy-2); color: #fff; }
            .btn-primary:hover { background: var(--utso-navy); }
            .btn:focus-visible { outline: 2px solid var(--utso-gold); outline-offset: 2px; }
            .w-100 { width: 100%; }
            .alert-danger { background: #fdecec; border: 1px solid #f3c1c3; color: #8f1d22; border-radius: 8px; padding: .7rem .9rem; }

            @media (max-width: 860px) {
                .giris { grid-template-columns: 1fr; }
                .giris-sol { padding: 1.75rem; gap: 1.5rem; }
                .giris-baslik { font-size: 1.7rem; }
                .giris-alt { display: none; }
            }
                        /* Onaylanan UTSO paleti */
            :root { --utso-navy: #142D4E; --utso-navy-2: #1D5278; --utso-gold: #B89555; }
            .giris-sol {
                background-image: none !important;
                background: linear-gradient(160deg, #142D4E 0%, #1D5278 100%) !important;
            }
            .giris-sol::after { background: #B89555 !important; }
            .giris-marka img { height: 110px !important; filter: brightness(0) invert(1); }
            .giris-baslik { color: #fff; }
            .btn-primary { background: #1D5278 !important; }
            .btn-primary:hover { background: #142D4E !important; }
        </style>
    </head>
    <body>
                <div class="giris-marka">
                    @php
                        $logo = file_exists(public_path('images/utso-logo.png')) ? 'images/utso-logo.png' : 'images/utso_logo.png';
                    @endphp
                    <img src="{{ asset($logo) }}" alt="Uşak Ticaret ve Sanayi Odası">
                </div>

                <div>
                    <h1 class="giris-baslik">Üyelerimizin projeleri, tek merkezden.</h1>
                    <p class="giris-aciklama">
                        Fon çağrılarını izleyin, ihtiyaçları projeye dönüştürün ve başvurudan kapanışa kadar
                        her adımı Proje Departmanı olarak birlikte yönetin.
                    </p>
                </div>

                <div class="giris-alt">Proje Yönetim Sistemi (UPYS) &copy; {{ date('Y') }}</div>
            </section>

            <section class="giris-sag">
                <div class="giris-kutu">
                    {{ $slot }}
                </div>
            </section>
        </div>
    </body>
</html>
