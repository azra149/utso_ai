<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Rapor') - UTSO</title>
    <link href="https://cdn.jsdelivr.net/npm/@tabler/core@1.0.0-beta17/dist/css/tabler.min.css" rel="stylesheet"/>
    <style>
        body { background: #fff; }
        .rapor { max-width: 1000px; margin: 0 auto; padding: 24px; }
        .rapor h1 { font-size: 1.6rem; margin-bottom: .2rem; }
        .rapor h2 { font-size: 1.15rem; margin-top: 1.8rem; border-bottom: 2px solid #1d3557; padding-bottom: .25rem; }
        .rapor table { font-size: .85rem; }
        .rapor .ozet { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 12px; }
        .rapor .ozet > div { border: 1px solid #dde3ea; border-radius: 6px; padding: 8px 14px; min-width: 150px; }
        .rapor .ozet .sayi { font-size: 1.4rem; font-weight: 700; }
        @media print {
            .no-print { display: none !important; }
            .rapor { max-width: 100%; padding: 0; }
            h2 { break-after: avoid; }
            tr { break-inside: avoid; }
        }
    </style>
</head>
<body>
<div class="rapor">
    <div class="no-print d-flex justify-content-between align-items-center mb-3">
        <a href="{{ route('admin.reports.index') }}" class="btn btn-link">← Raporlar</a>
        <div class="btn-list">
            @yield('actions')
            <button type="button" onclick="window.print()" class="btn btn-primary">Yazdır / PDF olarak kaydet</button>
        </div>
    </div>

    @yield('content')

    <div class="text-muted small mt-5">
        Uşak Ticaret ve Sanayi Odası · Proje Yönetim Sistemi · Bu rapor {{ now()->format('d.m.Y H:i') }} tarihinde
        {{ optional(auth()->user())->name }} tarafından oluşturuldu.
    </div>
</div>
</body>
</html>