<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Uşak Ticaret ve Sanayi Odası') | UTSO</title>
    <link href="https://cdn.jsdelivr.net/npm/@tabler/core@1.0.0-beta17/dist/css/tabler.min.css" rel="stylesheet">
    <link href="{{ asset('css/utso-2026.css') }}" rel="stylesheet">
</head>
<body>
<header class="navbar navbar-light bg-white border-bottom">
    <div class="container-xl">
        <a class="navbar-brand fw-bold" href="{{ route('home') }}">UTSO Proje Platformu</a>
        <div class="d-flex gap-2 flex-wrap">
            <a class="btn btn-link" href="{{ route('cagri.liste') }}">Destek Çağrıları</a>
            @auth
                <a class="btn btn-primary" href="{{ route('dashboard') }}">Panele git</a>
            @else
                <a class="btn btn-outline-primary" href="{{ route('login') }}">Giriş Yap</a>
                <a class="btn btn-primary" href="{{ route('register') }}">Kayıt Ol</a>
            @endauth
        </div>
    </div>
</header>
@yield('hero')
<main class="container-xl py-4">
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @yield('content')
</main>
@include('partials.asistan')
</body>
</html>
