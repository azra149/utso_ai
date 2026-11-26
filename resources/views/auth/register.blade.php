<x-guest-layout>
    <h2>Üye ol</h2>
    <p class="alt">Hesabınızı oluşturun; onay beklemeden sorunlarınızı ve ihtiyaçlarınızı Proje Departmanına iletebilir, size uygun fon çağrılarını bulabilirsiniz.</p>

    @if ($errors->any())
        <div class="alert alert-danger mb-4">
            {{ $errors->first() }}
        </div>
    @endif

    <form action="{{ route('register.post') }}" method="POST" autocomplete="off">
        @csrf

        {{-- Bot tuzağı: gerçek kullanıcı bu alanı görmez, botlar doldurur --}}
        <div style="position:absolute; left:-9999px; top:-9999px;" aria-hidden="true">
            <label for="website">Web sitesi</label>
            <input id="website" type="text" name="website" tabindex="-1" autocomplete="off" />
        </div>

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
            <div class="sifre-sarmal">
                <input id="password" class="form-control" type="password" name="password" required autocomplete="new-password" />
                <button type="button" class="sifre-goz" aria-label="Şifreyi göster">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg>
                </button>
            </div>
        </div>

        <div class="mb-3">
            <label for="password_confirmation" class="form-label">Şifre (tekrar)</label>
            <input id="password_confirmation" class="form-control" type="password" name="password_confirmation" required autocomplete="new-password" />
        </div>

        <div class="mt-4">
            <button type="submit" class="btn btn-primary w-100">Hesap oluştur</button>
        </div>
    </form>

    <p style="text-align:center; margin-top:1.5rem; color:#5f6b7a; font-size:.92rem;">
        Zaten hesabınız var mı?
        <a href="{{ route('login') }}">Giriş yapın</a>
    </p>
</x-guest-layout>
