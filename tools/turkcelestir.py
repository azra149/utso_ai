# -*- coding: utf-8 -*-
"""
UTSO Proje Yönetim Sistemi: arayüzdeki İngilizce ifadeleri Türkçeleştirir.

Kullanım (proje klasöründe):
    python tools\\turkcelestir.py            -> sadece rapor verir, hiçbir dosyayı değiştirmez
    python tools\\turkcelestir.py --uygula   -> değişiklikleri uygular

Sadece ekranda görünen yazılar değiştirilir. Veritabanında saklanan değerlere (GO, NO-GO, aşama kodları
vb.) ve kod adlarına dokunulmaz. Geri almak için: git checkout . (commit'lenmemiş değişiklikler için)
"""
import glob
import io
import json
import os
import re
import sys

UYGULA = '--uygula' in sys.argv
KOK = os.getcwd()

if not os.path.isfile(os.path.join(KOK, 'artisan')):
    print('HATA: Bu betik proje klasöründe (artisan dosyasının olduğu yerde) çalıştırılmalı.')
    sys.exit(1)

# (dosya, bulunacak, yerine, beklenen adet)
DEGISIKLIKLER = [
    ('resources/views/layouts/admin.blade.php', 'Genel Bakış (Dashboard)', 'Genel Bakış', 1),
    ('resources/views/layouts/admin.blade.php', 'Ön Değerlendirme (Go/No-Go)', 'Ön Değerlendirme (GO / NO-GO)', 1),
    ('resources/views/layouts/admin.blade.php', 'Proje Portföyü (Pipeline)', 'Proje Portföyü', 1),
    ('resources/views/layouts/admin.blade.php', '<span class="nav-link-title">Control Tower</span>',
     '<span class="nav-link-title">Yönetim Kontrol Merkezi</span>', 1),
    ('resources/views/layouts/admin.blade.php', "@yield('header', 'Dashboard')", "@yield('header', 'Genel Bakış')", 1),
    ('resources/views/admin/dashboard.blade.php', 'Ana Dashboard - UTSO Proje Yönetim Sistemi',
     'Genel Bakış - UTSO Proje Yönetim Sistemi', 1),
    ('resources/views/admin/tower.blade.php', 'Control Tower - UTSO', 'Yönetim Kontrol Merkezi - UTSO', 1),
    ('resources/views/admin/tower.blade.php', 'Control Tower: Proje Departmanı Kontrol Paneli',
     'Yönetim Kontrol Merkezi: Proje Departmanı Takip Paneli', 1),
    ('resources/views/admin/analyses/belge.blade.php', 'Ajan 3: Belge Analizi (Taslak)',
     'Yapay Zekâ Asistanı: Belge Analizi (Taslak)', 1),
    ('resources/views/admin/evaluations/_ai.blade.php', 'Yapay Zekâ Önerisi (Ajan 4)',
     'Yapay Zekâ Önerisi (GO / NO-GO Asistanı)', 1),
    ('resources/views/admin/tasks/_form.blade.php', 'Çıktı (Deliverable)', 'Çıktı (Teslim edilecek ürün)', 1),
    ('app/Support/ProjectFolders.php', "'Deliverables'", "'Proje Çıktıları'", 1),
    ('app/Support/Gates.php', 'Proje Kick-off Onayı', 'Proje Başlangıç (Kick-off) Onayı', 1),
    ('app/Support/Gates.php', 'Kick-off Onaylandı', 'Başlangıç Onaylandı', 1),
    ('app/Console/Commands/DemoTowerData.php', 'Control Tower', 'Yönetim Kontrol Merkezi', 2),
    ('resources/views/welcome.blade.php', 'Dashboard', 'Yönetim Paneli', 1),
    ('resources/views/welcome.blade.php', 'Log in', 'Giriş Yap', 1),
    ('resources/views/welcome.blade.php', 'Register', 'Kayıt Talebi', 1),
    # Proje aşaması adı (veritabanındaki kayıtlar için aşağıdaki migration da oluşturulur)
    ('app/Models/Project.php', 'Revizyon/Clarification', 'Revizyon / Açıklama Talebi', 1),
    ('app/Http/Controllers/Admin/PerformanceController.php', 'Revizyon/Clarification', 'Revizyon / Açıklama Talebi', 1),
    ('resources/views/admin/projects/index.blade.php', 'Revizyon/Clarification', 'Revizyon / Açıklama Talebi', 1),
]

# "Gate 3", "Gate {{ ... }}", "'Gate ' . $x" gibi görünen ifadeler "Kapı" olur.
# ProjectGate, Gates, 'gate' gibi kod adlarına dokunulmaz.
GATE_DESENI = re.compile(r"\bGate(?=( \d| \{\{| ' \.))")

DOSYA_YOLLARI = (glob.glob('resources/views/**/*.php', recursive=True) +
                 glob.glob('app/**/*.php', recursive=True))

MIGRATION = '''<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Support\\Facades\\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('projects')->where('stage', 'Revizyon/Clarification')->update(['stage' => 'Revizyon / Açıklama Talebi']);
    }

    public function down(): void
    {
        DB::table('projects')->where('stage', 'Revizyon / Açıklama Talebi')->update(['stage' => 'Revizyon/Clarification']);
    }
};
'''

TR_JSON = {
    "A new verification link has been sent to the email address you provided during registration.": "Kayıt sırasında verdiğiniz e-posta adresine yeni bir doğrulama bağlantısı gönderildi.",
    "A new verification link has been sent to your email address.": "E-posta adresinize yeni bir doğrulama bağlantısı gönderildi.",
    "Are you sure you want to delete your account?": "Hesabınızı silmek istediğinizden emin misiniz?",
    "Cancel": "Vazgeç",
    "Click here to re-send the verification email.": "Doğrulama e-postasını yeniden göndermek için buraya tıklayın.",
    "Confirm": "Onayla",
    "Confirm Password": "Şifreyi Onayla",
    "Current Password": "Mevcut Şifre",
    "Dashboard": "Genel Bakış",
    "Delete Account": "Hesabı Sil",
    "Email": "E-posta",
    "Email Password Reset Link": "Şifre Sıfırlama Bağlantısı Gönder",
    "Ensure your account is using a long, random password to stay secure.": "Hesabınızın güvende kalması için uzun ve rastgele bir şifre kullanın.",
    "Forgot your password? No problem. Just let us know your email address and we will email you a password reset link that will allow you to choose a new one.": "Şifrenizi mi unuttunuz? E-posta adresinizi yazın, yeni şifre belirlemeniz için bir sıfırlama bağlantısı gönderelim.",
    "Log Out": "Çıkış Yap",
    "Name": "Ad Soyad",
    "New Password": "Yeni Şifre",
    "Once your account is deleted, all of its resources and data will be permanently deleted. Before deleting your account, please download any data or information that you wish to retain.": "Hesabınız silindiğinde tüm kayıtlarınız ve verileriniz kalıcı olarak silinir. Silmeden önce saklamak istediğiniz bilgileri indirin.",
    "Once your account is deleted, all of its resources and data will be permanently deleted. Please enter your password to confirm you would like to permanently delete your account.": "Hesabınız silindiğinde tüm kayıtlarınız ve verileriniz kalıcı olarak silinir. Hesabı kalıcı olarak silmek istediğinizi onaylamak için şifrenizi girin.",
    "Password": "Şifre",
    "Profile": "Profil",
    "Profile Information": "Profil Bilgileri",
    "Resend Verification Email": "Doğrulama E-postasını Yeniden Gönder",
    "Reset Password": "Şifreyi Sıfırla",
    "Save": "Kaydet",
    "Saved.": "Kaydedildi.",
    "Thanks for signing up! Before getting started, could you verify your email address by clicking on the link we just emailed to you? If you didn\\'t receive the email, we will gladly send you another.": "Kaydolduğunuz için teşekkürler! Başlamadan önce, size gönderdiğimiz bağlantıya tıklayarak e-posta adresinizi doğrular mısınız? E-postayı almadıysanız yenisini memnuniyetle göndeririz.",
    "This is a secure area of the application. Please confirm your password before continuing.": "Burası uygulamanın güvenli bir alanıdır. Devam etmeden önce lütfen şifrenizi onaylayın.",
    "Update Password": "Şifreyi Güncelle",
    "Update your account's profile information and email address.": "Hesabınızın profil bilgilerini ve e-posta adresini güncelleyin.",
    "You're logged in!": "Giriş yaptınız!",
    "Your email address is unverified.": "E-posta adresiniz doğrulanmamış.",
}

AUTH_PHP = '''<?php

return [
    'failed' => 'Girdiğiniz bilgiler kayıtlarımızla eşleşmiyor.',
    'password' => 'Girilen şifre hatalı.',
    'throttle' => 'Çok fazla giriş denemesi yapıldı. Lütfen :seconds saniye sonra tekrar deneyin.',
];
'''

PASSWORDS_PHP = '''<?php

return [
    'reset' => 'Şifreniz sıfırlandı.',
    'sent' => 'Şifre sıfırlama bağlantısı e-posta adresinize gönderildi.',
    'throttled' => 'Lütfen tekrar denemeden önce bekleyin.',
    'token' => 'Bu şifre sıfırlama bağlantısı geçersiz.',
    'user' => 'Bu e-posta adresiyle kayıtlı bir kullanıcı bulunamadı.',
];
'''

PAGINATION_PHP = '''<?php

return [
    'previous' => '&laquo; Önceki',
    'next' => 'Sonraki &raquo;',
];
'''


def oku(yol):
    with io.open(yol, 'r', encoding='utf-8', newline='') as f:
        return f.read()


def yaz(yol, icerik):
    with io.open(yol, 'w', encoding='utf-8', newline='') as f:
        f.write(icerik)


def yeni_dosya(yol, icerik):
    if os.path.exists(yol):
        print('  [atlandı] zaten var: ' + yol)
        return
    print(('  [oluşturuldu] ' if UYGULA else '  [oluşturulacak] ') + yol)
    if UYGULA:
        os.makedirs(os.path.dirname(yol), exist_ok=True)
        yaz(yol, icerik)


print('=' * 70)
print('MOD: ' + ('UYGULANIYOR' if UYGULA else 'KURU ÇALIŞMA (hiçbir şey değişmiyor)'))
print('=' * 70)

print('\n1) Belirli ifadelerin değiştirilmesi')
sorun = 0
for dosya, bul, yerine, beklenen in DEGISIKLIKLER:
    if not os.path.isfile(dosya):
        print('  [YOK] dosya bulunamadı: ' + dosya)
        sorun += 1
        continue
    icerik = oku(dosya)
    adet = icerik.count(bul)
    if adet != beklenen:
        print('  [ATLANDI] %s: "%s" beklenen %d, bulunan %d' % (dosya, bul, beklenen, adet))
        sorun += 1
        continue
    print('  [tamam] %s: "%s" -> "%s"' % (dosya, bul, yerine))
    if UYGULA:
        yaz(dosya, icerik.replace(bul, yerine))

print('\n2) "Gate" -> "Kapı" (sadece ekranda görünen ifadeler)')
toplam = 0
for dosya in sorted(DOSYA_YOLLARI):
    icerik = oku(dosya)
    adet = len(GATE_DESENI.findall(icerik))
    if adet:
        toplam += adet
        print('  [tamam] %s: %d yer' % (dosya.replace('\\', '/'), adet))
        if UYGULA:
            yaz(dosya, GATE_DESENI.sub('Kapı', icerik))
print('  Toplam: %d yer' % toplam)

print('\n3) Yeni dosyalar (çeviri ve veritabanı)')
yeni_dosya('lang/tr.json', json.dumps(TR_JSON, ensure_ascii=False, indent=4) + '\n')
yeni_dosya('lang/tr/auth.php', AUTH_PHP)
yeni_dosya('lang/tr/passwords.php', PASSWORDS_PHP)
yeni_dosya('lang/tr/pagination.php', PAGINATION_PHP)
yeni_dosya('database/migrations/2026_11_14_100000_rename_revizyon_stage.php', MIGRATION)

print('\n' + '=' * 70)
if sorun:
    print('%d kalem atlandı veya bulunamadı. Bunlar dosyanın bu betikten sonra değiştiği anlamına gelebilir;' % sorun)
    print('yukarıdaki [ATLANDI] satırlarını bana yazın.')
if UYGULA:
    print('Bitti. Şimdi: php artisan migrate   ve   php artisan view:clear')
    print('Sonucu görmek için: git diff --stat')
else:
    print('Rapor bitti. Uygulamak için: python tools\\turkcelestir.py --uygula')