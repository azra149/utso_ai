<x-guest-layout>
    <h2>Hesap oluştur</h2>
    <p class="alt">Kaydınız Proje Departmanı yöneticisi tarafından onaylandıktan sonra sisteme giriş yapabilirsiniz.</p>

    @if ($errors->any())
        <div class="alert alert-danger mb-4">
            {{ $errors->first() }}
        </div>
    @endif

    <form action="{{ route('register.post') }}" method="POST" autocomplete="off">
        @csrf

        <div class="mb-3">
            <label for="name" class="form-label">Ad soyad</label>
            <input id="name" class="form-control" type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name" />
        </div>

        <div class="mb-3">
            <label for="email" class="form-label">E-posta adresi</label>
            <input id="email" class="form-control" type="email" name="email" value="{{ old('email') }}" required autocomplete="username" />
        </div>

        <div class="mb-3">
            <label for="password" class="form-label">Şifre <span style="font-weight:400;color:#5f6b7a;">(en az 8 karakter)</span></label>
            <input id="password" class="form-control" type="password" name="password" required autocomplete="new-password" />
        </div>

        <div class="mb-3">
            <label for="password_confirmation" class="form-label">Şifre (tekrar)</label>
            <input id="password_confirmation" class="form-control" type="password" name="password_confirmation" required autocomplete="new-password" />
        </div>

        <div class="mt-4">
            <button type="submit" class="btn btn-primary w-100">Kayıt talebi gönder</button>
        </div>
    </form>

    <p style="text-align:center; margin-top:1.5rem; color:#5f6b7a; font-size:.92rem;">
        Zaten hesabınız var mı?
        <a href="{{ route('login') }}" style="color:#15375f; font-weight:600;">Giriş yapın</a>
    </p>
</x-guest-layout>