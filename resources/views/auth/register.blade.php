<x-guest-layout>
    <h2>Üye ol</h2>
    <p class="alt">Hesap türünüzü seçin ve bilgilerinizi girin. Misafir ve UTSO üyeleri onay beklemeden girer; UTSO çalışanlarının hesabı yönetici onayından sonra açılır.</p>

    <style>
        .tur-liste { display: grid; gap: .5rem; margin-bottom: 1.1rem; }
        .tur-kart { display: flex; gap: .7rem; align-items: flex-start; border: 1px solid #d9dfe8; border-radius: 10px; padding: .65rem .8rem; cursor: pointer; background: #fff; }
        .tur-kart input { margin-top: .25rem; accent-color: var(--navy-2); }
        .tur-kart strong { display: block; color: var(--navy); font-size: .95rem; }
        .tur-kart span { display: block; color: #5f6b7a; font-size: .83rem; line-height: 1.35; }
        .tur-kart.secili { border-color: var(--navy-2); box-shadow: 0 0 0 2px rgba(21,55,95,.12); }
    </style>

    <form action="{{ route('register.post') }}" method="POST" autocomplete="off" novalidate>
        @csrf

        {{-- Bot tuzağı: gerçek kullanıcı bu alanı görmez, botlar doldurur --}}
        <div style="position:absolute; left:-9999px; top:-9999px;" aria-hidden="true">
            <label for="website">Web sitesi</label>
            <input id="website" type="text" name="website" tabindex="-1" autocomplete="off" />
        </div>

        @php $secilen = old('hesap_turu', 'uye'); @endphp
        <label class="form-label">Hesap türü</label>
        <div class="tur-liste">
            <label class="tur-kart {{ $secilen === 'misafir' ? 'secili' : '' }}">
                <input type="radio" name="hesap_turu" value="misafir" {{ $secilen === 'misafir' ? 'checked' : '' }}>
                <div><strong>Misafir</strong><span>Fon çağrılarını arayın, doğru kuruma yönlendirilin. Onay gerekmez.</span></div>
            </label>
            <label class="tur-kart {{ $secilen === 'uye' ? 'secili' : '' }}">
                <input type="radio" name="hesap_turu" value="uye" {{ $secilen === 'uye' ? 'checked' : '' }}>
                <div><strong>UTSO üyesi</strong><span>Misafirin yaptıklarına ek olarak ihtiyaç ve problem bildirebilirsiniz. Onay gerekmez.</span></div>
            </label>
            <label class="tur-kart {{ $secilen === 'calisan' ? 'secili' : '' }}">
                <input type="radio" name="hesap_turu" value="calisan" {{ $secilen === 'calisan' ? 'checked' : '' }}>
                <div><strong>UTSO çalışanı</strong><span>Yönetim paneli için başvurun. Yönetici onaylayıp rol verince giriş yapabilirsiniz.</span></div>
            </label>
        </div>
        @error('hesap_turu') <div class="alan-hata mb-2">{{ $message }}</div> @enderror

        <div class="mb-3">
            <label for="name" class="form-label">Ad soyad</label>
            <input id="name" class="form-control @error('name') is-invalid @enderror" type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name" />
            @error('name') <div class="alan-hata">{{ $message }}</div> @enderror
        </div>

        <div class="mb-3">
            <label for="email" class="form-label">E-posta adresi</label>
            <input id="email" class="form-control @error('email') is-invalid @enderror" type="email" name="email" value="{{ old('email') }}" required autocomplete="username" />
            @error('email') <div class="alan-hata">{{ $message }}</div> @enderror
        </div>

        <div class="mb-3">
            <label for="password" class="form-label">Şifre <span style="font-weight:400;color:#5f6b7a;">(en az 8 karakter)</span></label>
            <div class="sifre-sarmal">
                <input id="password" class="form-control @error('password') is-invalid @enderror" type="password" name="password" required autocomplete="new-password" />
                <button type="button" class="sifre-goz" aria-label="Şifreyi göster">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg>
                </button>
            </div>
            @error('password') <div class="alan-hata">{{ $message }}</div> @enderror
        </div>

        <div class="mb-3">
            <label for="password_confirmation" class="form-label">Şifre (tekrar)</label>
            <div class="sifre-sarmal">
                <input id="password_confirmation" class="form-control" type="password" name="password_confirmation" required autocomplete="new-password" />
                <button type="button" class="sifre-goz" aria-label="Şifreyi göster">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg>
                </button>
            </div>
            <div id="eslesme" class="alan-bilgi" aria-live="polite"></div>
        </div>

        <div class="mt-4">
            <button type="submit" id="gonder" class="btn btn-primary w-100">Hesap oluştur</button>
        </div>
    </form>

    <p style="text-align:center; margin-top:1.5rem; color:#5f6b7a; font-size:.92rem;">
        Zaten hesabınız var mı?
        <a href="{{ route('login') }}">Giriş yapın</a>
    </p>

    <script>
        // İki şifre alanı aynı mı? Yazarken anında göster.
        (function () {
            var a = document.getElementById('password');
            var b = document.getElementById('password_confirmation');
            var bilgi = document.getElementById('eslesme');
            function kontrol() {
                if (!b.value) { bilgi.textContent = ''; bilgi.className = 'alan-bilgi'; return; }
                if (a.value === b.value) { bilgi.textContent = 'Şifreler eşleşiyor'; bilgi.className = 'alan-bilgi ok'; }
                else { bilgi.textContent = 'Şifreler eşleşmiyor'; bilgi.className = 'alan-bilgi no'; }
            }
            a.addEventListener('input', kontrol);
            b.addEventListener('input', kontrol);
        })();

        // Hesap türüne göre kart vurgusu ve düğme yazısı
        (function () {
            var radyolar = document.querySelectorAll('input[name="hesap_turu"]');
            var dugme = document.getElementById('gonder');
            function guncelle() {
                radyolar.forEach(function (r) {
                    r.closest('.tur-kart').classList.toggle('secili', r.checked);
                    if (r.checked) { dugme.textContent = r.value === 'calisan' ? 'Başvuruyu gönder' : 'Hesap oluştur'; }
                });
            }
            radyolar.forEach(function (r) { r.addEventListener('change', guncelle); });
            guncelle();
        })();
    </script>
</x-guest-layout>
