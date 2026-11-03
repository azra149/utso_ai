<x-guest-layout>
    <h2>Giriş yap</h2>
    <p class="alt">Hesabınızla devam edin.</p>

    <!-- Oturum Durumu veya Hata Mesajları -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    @if ($errors->any())
        <div class="alert alert-danger mb-4">
            {{ $errors->first() }}
        </div>
    @endif

    <form action="{{ url('/login') }}" method="POST" autocomplete="off">
        @csrf

        <!-- E-Posta Alanı -->
        <div class="mb-3">
            <label for="email" class="form-label">E-posta adresi</label>
            <input id="email" class="form-control" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" />
        </div>

        <!-- Şifre Alanı -->
        <div class="mb-3">
            <label for="password" class="form-label">Şifre</label>
            <input id="password" class="form-control" type="password" name="password" required autocomplete="current-password" />
        </div>

        <!-- Beni Hatırla -->
        <div class="mb-3 form-check">
            <input id="remember_me" type="checkbox" class="form-check-input" name="remember">
            <label class="form-check-label" for="remember_me">Beni hatırla</label>
        </div>

        <!-- Gönder Butonu -->
        <div class="mt-4">
            <button type="submit" class="btn btn-primary w-100">
                Giriş yap
            </button>
        </div>
    </form>
        <p style="text-align:center; margin-top:1.5rem; color:#5f6b7a; font-size:.92rem;">
        Hesabınız yok mu?
        <a href="{{ route('register') }}" style="color:#15375f; font-weight:600;">Kayıt talebi oluşturun</a>
    </p>
</x-guest-layout>
