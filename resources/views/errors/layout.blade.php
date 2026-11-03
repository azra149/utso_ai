<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') - UTSO Proje Yönetim Sistemi</title>
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Source+Sans+3:wght@400;600;700&family=Source+Serif+4:wght@600;700&display=swap" rel="stylesheet">
    <style>
        :root { --navy:#0c2340; --navy-2:#15375f; --red:#b3282d; --gold:#c8a24a; --text:#1b2735; --muted:#5f6b7a; --line:#d3dae5; }
        * { box-sizing: border-box; }
        body { margin:0; font-family:'Source Sans 3','Segoe UI',system-ui,sans-serif; color:var(--text); background:#f7f8fb; }
        .hata { min-height:100vh; display:grid; place-items:center; padding:1.5rem; }
        .kutu { width:100%; max-width:520px; background:#fff; border:1px solid var(--line); border-radius:14px; overflow:hidden; box-shadow:0 18px 40px -20px rgba(12,35,64,.35); }
        .kutu-ust { background:var(--navy); color:#fff; padding:1.1rem 1.5rem; display:flex; align-items:center; gap:.8rem; border-bottom:5px solid var(--red); }
        .isaret { width:40px; height:40px; border-radius:11px; background:var(--red); display:grid; place-items:center; font:700 1.3rem 'Source Serif 4',Georgia,serif; box-shadow:inset 0 0 0 2px rgba(200,162,74,.85); }
        .kutu-ust strong { display:block; font:700 1.1rem/1.1 'Source Serif 4',Georgia,serif; letter-spacing:.02em; }
        .kutu-ust span { font-size:.8rem; color:rgba(255,255,255,.7); }
        .kutu-ic { padding:2rem 1.75rem 1.75rem; text-align:center; }
        .kod { font:700 3.6rem/1 'Source Serif 4',Georgia,serif; color:var(--gold); margin-bottom:.4rem; }
        h1 { font:700 1.5rem 'Source Serif 4',Georgia,serif; color:var(--navy); margin:0 0 .6rem; }
        p { color:var(--muted); line-height:1.6; margin:0 0 1.5rem; }
        .islem { display:flex; gap:.6rem; justify-content:center; flex-wrap:wrap; }
        .islem form { margin:0; }
        .btn { display:inline-block; font:inherit; font-weight:600; cursor:pointer; text-decoration:none; border-radius:8px; padding:.7rem 1.2rem; border:1px solid transparent; }
        .btn-birincil { background:var(--navy-2); color:#fff; }
        .btn-birincil:hover { background:var(--navy); }
        .btn-ikincil { background:#fff; color:var(--navy-2); border-color:var(--line); }
        .btn-ikincil:hover { background:#f1f4f9; }
    </style>
</head>
<body>
    <main class="hata">
        <div class="kutu">
            <div class="kutu-ust">
                <div class="isaret">U</div>
                <div><strong>UTSO</strong><span>Proje Yönetim Sistemi</span></div>
            </div>
            <div class="kutu-ic">
                <div class="kod">@yield('code')</div>
                <h1>@yield('heading')</h1>
                <p>@yield('message')</p>
                <div class="islem">@yield('actions')</div>
            </div>
        </div>
    </main>
</body>
</html>