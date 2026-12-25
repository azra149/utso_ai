<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover"/>
    <title>@yield('title', 'UTSO Proje Yönetim Sistemi')</title>
    <!-- Tabler CSS CDN -->
    <link href="https://cdn.jsdelivr.net/npm/@tabler/core@1.0.0-beta17/dist/css/tabler.min.css" rel="stylesheet"/>
    <!-- Yazı tipleri: Source Sans 3 (arayüz) + Source Serif 4 (başlıklar) -->
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Source+Sans+3:wght@400;500;600;700&family=Source+Serif+4:wght@600;700&display=swap" rel="stylesheet">
    <!-- ApexCharts CDN (Grafikler İçin) -->
    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
    <style>
    /* ============ UTSO RENKLERİ: kurumsal rengi değiştirmek için sadece bu bloğu düzenle ============ */
    :root {
        --utso-navy: #0c2340;        /* lacivert: oda kimliği, menü */
        --utso-navy-2: #15375f;
        --utso-red: #b3282d;         /* Uşak halısı kırmızısı: vurgu */
        --utso-gold: #c8a24a;        /* pirinç: ince detaylar */
        --utso-bg: #f3f5f9;
        --utso-text: #1b2735;
        --utso-muted: #5f6b7a;
        --utso-line: #e2e7ee;
        --tblr-primary: #15375f;
        --tblr-primary-rgb: 21, 55, 95;
        --tblr-link-color: #15375f;
        --tblr-link-color-rgb: 21, 55, 95;
        --tblr-font-sans-serif: 'Source Sans 3', 'Segoe UI', system-ui, sans-serif;
    }
    /* Halı motifi: ince dokuma şerit */
    .hali-serit {
        height: 6px;
        background-color: var(--utso-navy);
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='18' height='6'%3E%3Cpath d='M9 0l3 3-3 3-3-3z' fill='%23b3282d'/%3E%3Cpath d='M0 3h2M16 3h2' stroke='%23c8a24a' stroke-width='1'/%3E%3C/svg%3E");
        background-repeat: repeat-x;
    }

    body {
        font-family: var(--tblr-font-sans-serif) !important;
        background: var(--utso-bg) !important;
        color: var(--utso-text) !important;
        overflow-x: hidden;
        font-size: 0.95rem;
    }
    .page { min-height: 100vh; display: flex; flex-direction: column; }
    .page-wrapper { flex: 1; padding-bottom: 2rem; }

    /* ---------- Sol menü ---------- */
    .navbar-vertical {
        background: var(--utso-navy) !important;
        border-right: 0 !important;
        box-shadow: none !important;
    }
    .utso-brand { display: flex; align-items: center; gap: .75rem; padding: .25rem 0; text-decoration: none !important; }
    .utso-brand img { height: 40px; width: auto; }
    .utso-mark {
        width: 40px; height: 40px; border-radius: 10px; flex: none;
        background: var(--utso-red); color: #fff;
        display: grid; place-items: center;
        font-family: 'Source Serif 4', Georgia, serif; font-weight: 700; font-size: 1.25rem;
        box-shadow: inset 0 0 0 2px rgba(200, 162, 74, .85);
    }
    .utso-brand-text { line-height: 1.15; }
    .utso-brand-text strong { display: block; color: #fff; font-family: 'Source Serif 4', Georgia, serif; font-size: 1.15rem; letter-spacing: .02em; }
    .utso-brand-text span { display: block; color: rgba(255,255,255,.62); font-size: .72rem; font-weight: 500; }

    .nav-grup {
        padding: 1.1rem 1rem .35rem;
        font-size: .74rem; font-weight: 600;
        color: rgba(255,255,255,.45);
        list-style: none;
    }
    .navbar-vertical .nav-link {
        color: rgba(255,255,255,.80) !important;
        font-weight: 500 !important;
        border-radius: 8px;
        margin: 1px .5rem;
        padding: .55rem .75rem !important;
        border-left: 3px solid transparent;
    }
    .navbar-vertical .nav-link .nav-link-icon { opacity: .75; }
    .navbar-vertical .nav-link:hover {
        color: #fff !important;
        background: rgba(255,255,255,.07) !important;
    }
    .navbar-vertical .nav-link.active {
        color: #fff !important;
        font-weight: 600 !important;
        background: rgba(255,255,255,.11) !important;
        border-left-color: var(--utso-gold);
    }
    .navbar-vertical .nav-link.active .nav-link-icon { opacity: 1; color: var(--utso-gold); }
    .navbar-vertical .navbar-toggler { border-color: rgba(255,255,255,.3); }

    /* ---------- Üst bar ---------- */
    .utso-topbar { position: relative;
        background: #fff !important;
        border-bottom: 1px solid var(--utso-line) !important;
        min-height: 3.5rem;
    }
    .utso-date { color: var(--utso-muted); font-size: .85rem; }
    .utso-user { color: var(--utso-text) !important; border-radius: 10px; }
    .utso-user:hover { background: var(--utso-bg); }
    .utso-avatar {
        width: 34px; height: 34px; border-radius: 50%;
        background: var(--utso-navy); color: #fff; font-weight: 700; font-size: .85rem;
        display: grid; place-items: center;
        box-shadow: 0 0 0 2px #fff, 0 0 0 3px var(--utso-gold);
    }
    .utso-user small { color: var(--utso-muted) !important; }
    .dropdown-menu { border: 1px solid var(--utso-line); border-radius: 12px; box-shadow: 0 10px 30px rgba(12,35,64,.12); }
    .dropdown-item:hover { background: var(--utso-bg) !important; }

    /* ---------- Sayfa başlığı ---------- */
    .page-header { margin: 1.5rem 0 1rem; }
    .page-title {
        font-family: 'Source Serif 4', Georgia, serif !important;
        font-weight: 700 !important;
        font-size: 1.65rem !important;
        color: var(--utso-navy) !important;
        letter-spacing: -.005em;
    }

    /* ---------- Kartlar ---------- */
    .card {
        background: #fff !important;
        color: var(--utso-text) !important;
        border: 1px solid var(--utso-line) !important;
        border-radius: 12px !important;
        box-shadow: 0 1px 2px rgba(12,35,64,.04), 0 6px 16px -8px rgba(12,35,64,.10) !important;
    }
    .card-header, .card-footer { background: transparent !important; border-color: var(--utso-line) !important; }
    .card-title { color: var(--utso-navy) !important; font-weight: 600; }
    .card-sm .avatar { border-radius: 10px; }
    details.card > summary { list-style: none; }
    details.card > summary::-webkit-details-marker { display: none; }
    details.card > summary:hover .card-title { color: var(--utso-red) !important; }

    /* ---------- Tablolar ---------- */
    .table { color: var(--utso-text); }
    .table thead th {
        background: #f7f9fc !important;
        color: var(--utso-muted) !important;
        font-size: .8rem; font-weight: 600;
        text-transform: none; letter-spacing: 0;
        border-bottom: 1px solid var(--utso-line) !important;
    }
    .table tbody td { border-color: #edf0f5 !important; }
    .table-hover > tbody > tr:hover > *, .card-table tbody tr:hover > * { background: #f9fbfd !important; }

    /* ---------- Form elemanları ---------- */
    .form-control, .form-select {
        background-color: #fff !important;
        border: 1px solid #d3dae5 !important;
        color: var(--utso-text) !important;
        border-radius: 8px !important;
    }
    .form-control:focus, .form-select:focus {
        border-color: var(--utso-navy-2) !important;
        box-shadow: 0 0 0 .22rem rgba(21,55,95,.15) !important;
    }
    .form-label { color: var(--utso-navy) !important; font-weight: 600; }
    .form-check-input:checked { background-color: var(--utso-navy-2); border-color: var(--utso-navy-2); }

    /* ---------- Düğmeler ve rozetler ---------- */
    .btn { border-radius: 8px; font-weight: 600; }
    .btn-primary {
        background: var(--utso-navy-2) !important;
        border-color: var(--utso-navy-2) !important;
        color: #fff !important;
        box-shadow: none !important;
    }
    .btn-primary:hover { background: var(--utso-navy) !important; border-color: var(--utso-navy) !important; }
    .btn-outline-primary { color: var(--utso-navy-2) !important; border-color: var(--utso-navy-2) !important; }
    .btn-outline-primary:hover { background: var(--utso-navy-2) !important; color: #fff !important; }
    .btn-link { color: var(--utso-navy-2); }
    a { color: var(--utso-navy-2); }
    a:hover { color: var(--utso-red); }

    .navbar-vertical a:hover { color: #fff; }
    .text-primary { color: var(--utso-navy-2) !important; }
    .badge { border-radius: 6px; font-weight: 600; }
    .alert { border-radius: 10px; }

    /* ---------- Alt bilgi ve detaylar ---------- */
    .footer { color: var(--utso-muted); font-size: .85rem; border-top: 1px solid var(--utso-line); background: transparent; }
    ::-webkit-scrollbar { width: 10px; height: 10px; }
    ::-webkit-scrollbar-thumb { background: #c5cedb; border-radius: 8px; border: 2px solid var(--utso-bg); }
    :focus-visible { outline: 2px solid var(--utso-gold); outline-offset: 2px; }
    /* ---------- Küçük cila ---------- */
.row-cards .card { box-shadow: 0 1px 2px rgba(12,35,64,.06); transition: box-shadow .15s; }
.row-cards .card:hover { box-shadow: 0 6px 18px rgba(12,35,64,.10); }
.table-vcenter tbody tr:hover { background: #f7f9fc; }
.badge { font-weight: 600; }
@media (max-width: 768px) {
    .card-body { padding: .85rem; }
    .table-responsive { font-size: .9rem; }
}
    </style>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='14' fill='%23b3282d'/%3E%3Ctext x='32' y='45' font-family='Georgia,serif' font-size='40' font-weight='700' text-anchor='middle' fill='white'%3EU%3C/text%3E%3C/svg%3E">
    <link href="{{ asset('css/utso-tema.css') }}?v={{ @filemtime(public_path('css/utso-tema.css')) }}" rel="stylesheet"/>
    <link href="{{ asset('css/utso-modern.css') }}?v={{ @filemtime(public_path('css/utso-modern.css')) }}" rel="stylesheet"/>
    <link href="{{ asset('css/utso-2026.css') }}?v={{ @filemtime(public_path('css/utso-2026.css')) }}" rel="stylesheet"/>
</head>
<body class="layout-fluid">
    <div class="page">
        <!-- Sidebar / Sol Menü -->
<aside class="navbar navbar-vertical navbar-expand-lg" data-bs-theme="dark">
            <div class="container-fluid">
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#sidebar-menu" aria-controls="sidebar-menu" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>
 <h1 class="navbar-brand navbar-brand-autodark mb-0">
    <a href="{{ route('admin.dashboard') }}" class="utso-brand">
        @php
            $logo = file_exists(public_path('images/utso-logo.png')) ? 'images/utso-logo.png' : 'images/utso_logo.png';
        @endphp
        <img src="{{ asset($logo) }}" alt="Uşak Ticaret ve Sanayi Odası">
        <span class="utso-brand-text">
            <span>Proje Yönetim Sistemi</span>
        </span>
    </a>
</h1>
                <div class="collapse navbar-collapse" id="sidebar-menu">
                    @include('partials.modul_menu')
                </div>
            </div>
        </aside>

        <!-- Üst Bar & Kullanıcı / Çıkış Alanı -->
        <header class="navbar navbar-expand-md d-print-none utso-topbar">
            <div class="hali-serit" style="position:absolute; top:0; left:0; right:0;"></div>
            <div class="container-fluid px-3 pt-1">
                <span class="utso-date d-none d-md-inline">
                    Uşak Ticaret ve Sanayi Odası &middot; {{ \Carbon\Carbon::now()->locale('tr')->translatedFormat('d F Y, l') }}
                </span>
                <div class="navbar-nav flex-row order-md-last ms-auto align-items-center">
                    @auth
                        @php
                            try { $okunmamisBildirim = request()->user()->unreadNotifications()->count(); } catch (\Throwable $e) { $okunmamisBildirim = 0; }
                        @endphp
                        <div class="nav-item me-2">
                            <a href="{{ route('admin.bildirimler') }}" class="nav-link px-2 position-relative" title="Bildirimler">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                                @if($okunmamisBildirim > 0)
                                    <span class="badge bg-red text-red-fg" style="position:absolute; top:0; right:-2px; font-size:.6rem; padding:.2em .45em;">{{ $okunmamisBildirim > 9 ? '9+' : $okunmamisBildirim }}</span>
                                @endif
                            </a>
                        </div>
                        <div class="nav-item dropdown">
                            <a href="#" class="nav-link d-flex align-items-center text-decoration-none dropdown-toggle px-2 py-1 utso-user" id="userDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                                <div class="utso-avatar me-2">{{ strtoupper(substr(request()->user()->name ?? 'A', 0, 1)) }}</div>
                                <div class="d-none d-md-block text-start me-1">
                                    <div class="fw-semibold lh-1" style="font-size: 0.9rem;">{{ request()->user()->name }}</div>
                                    <small style="font-size: 0.74rem;">{{ request()->user()->roleLabel() }}</small>
                                </div>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end mt-2" aria-labelledby="userDropdown">
                                <li class="px-3 py-2">
                                    <span class="d-block text-muted" style="font-size: 0.75rem;">Giriş yapılan hesap</span>
                                    <span class="fw-semibold" style="font-size: 0.88rem;">{{ request()->user()->email }}</span>
                                </li>
                                <li><hr class="dropdown-divider my-1"></li>
                                                                <li>
                                    <a class="dropdown-item py-2" href="{{ route('profile.edit') }}" style="font-size: 0.875rem;">
                                        Profilim ve şifre
                                    </a>
                                </li>
                                <li>
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button type="submit" class="dropdown-item py-2 text-danger d-flex align-items-center" style="font-size: 0.875rem;">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-logout me-2" width="18" height="18" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M14 8v-2a2 2 0 0 0 -2 -2h-7a2 2 0 0 0 -2 2v12a2 2 0 0 0 2 2h7a2 2 0 0 0 2 -2v-2" /><path d="M9 12h12m-3 -3l3 3l-3 3" /></svg>
                                            Çıkış Yap
                                        </button>
                                    </form>
                                </li>
                            </ul>
                        </div>
                    @endauth
                </div>
            </div>
        </header>

        <!-- Ana Sayfa İçeriği Wrapper -->
        <div class="page-wrapper">
            <!-- Bildirim Mesajları (Toast / Otomatik Kaybolan Alert) -->
            <div aria-live="polite" aria-atomic="true" class="position-relative">
                <div class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 1080;">
                    @if(session('success'))
                        <div class="toast align-items-center text-white bg-success border-0 shadow-lg" role="alert" aria-live="assertive" aria-atomic="true" data-bs-delay="5000">
                            <div class="d-flex">
                                <div class="toast-body fs-6">{{ session('success') }}</div>
                                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                            </div>
                        </div>
                    @endif

                    @if(session('error'))
                        <div class="toast align-items-center text-white bg-danger border-0 shadow-lg" role="alert" aria-live="assertive" aria-atomic="true" data-bs-delay="5000">
                            <div class="d-flex">
                                <div class="toast-body fs-6">{{ session('error') }}</div>
                                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Toast Bildirimlerini Otomatik Başlatan JavaScript -->
            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    var toastElList = [].slice.call(document.querySelectorAll('.toast'))
                    toastElList.map(function (toastEl) {
                        var toast = new bootstrap.Toast(toastEl, { delay: 5000 });
                        toast.show();
                        return toast;
                    });
                });
            </script>

            <!-- Üst Başlık Alanı -->
            <div class="page-header d-print-none">
                <div class="container-xl">
                    <h2 class="page-title">
                        @yield('header', 'Genel Bakış')
                    </h2>
                </div>
            </div>

            <!-- Sayfa Gövdesi -->
            <div class="page-body">
                <div class="container-xl">
                        @include('partials.modul_sekmeler')
                        @include('admin._kritik_banner')
                    @yield('content')
                </div>
            </div>

            <!-- Alt Bilgi (Footer) -->
            <footer class="footer footer-transparent d-print-none">
                <div class="container-xl text-center py-3">
                    Uşak Ticaret ve Sanayi Odası - Proje Yönetim Sistemi (UPYS) &copy; {{ date('Y') }}
                </div>
            </footer>
        </div>
    </div>

    <!-- Tabler JS CDN -->
    <script src="https://cdn.jsdelivr.net/npm/@tabler/core@1.0.0-beta17/dist/js/tabler.min.js"></script>
    @stack('scripts')
    @auth @include('partials.asistan') @endauth
</body>
</html>
