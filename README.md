# UTSO Proje Yönetim Sistemi (UPYS)

Uşak Ticaret ve Sanayi Odası Proje Departmanı için geliştirilen, Laravel tabanlı proje yönetim sistemidir.
Fon çağrılarını izler, ihtiyaçları projeye dönüştürür ve başvurudan kapanışa kadar her adımı tek yerden yönetir.

## Neler var?

| Bölüm | Ne işe yarar? |
|---|---|
| Çağrı Radarı | Ulusal ve AB fon çağrılarını toplar, yapay zekâ ile Türkçe özetler |
| Çağrı Eşleştirici | Üye/ihtiyaç ile çağrıları eşleştirir |
| Araştırma & Yönlendirme | Anahtar kelimeyi (yazım hatası dahil) ilgili fon kurumuna yönlendirir; kelime listesi `resources/data/yonlendirme.json` |
| Takip Süreci | Genel Sekreterlik özeti ve birim/bölüm görünümü; 30 / 7 / 1 gün kala uyarılar |
| İhtiyaç & Talep Havuzu | Üyelerden gelen ihtiyaçlar (Kapı 0) |
| Fon & Çağrı Yönetimi | Takip edilen çağrıların havuzu |
| Ön Değerlendirme (GO / NO-GO) | Karar ve onay kaydı |
| Proje Portföyü | Proje tasarımı, kabul, uygulama, kapanış |
| Görev & İş Paketleri, Proje Ortakları, Satın Alma | Uygulama yönetimi |
| Risk & Sorun Kaydı | Risk puanı ve sorun takibi |
| Yönetim Kontrol Merkezi | Gecikme, risk ve karar bekleyenlerin tek ekranı |
| Performans Göstergeleri | Gösterge ve hedef takibi |
| Raporlar | Yönetim, teknik ve finansal rapor (ekran, PDF, Excel) |
| Bilgi Bankası | Proje belgeleri ve kurumsal hafıza |
| Bildirimler | Günlük uyarı özeti (geciken işler, kapanan çağrılar, onay bekleyenler) |
| İşlem Geçmişi | Kim, neyi, ne zaman değiştirdi |

## Gereksinimler

- PHP 8.2 veya üstü (XAMPP uygun), Composer, MySQL
- PHP eklentileri: `mbstring`, `gd`, `zip`, `xml` (PDF ve Excel için `gd` ve `zip` açık olmalı; XAMPP'ta `php.ini` içinde `extension=gd` ve `extension=zip` satırlarının başındaki `;` kaldırılır)
- Python 3 (çağrı toplayıcı için): `pip install requests beautifulsoup4`

## Kurulum

```
composer install
copy .env.example .env
php artisan key:generate
```

`.env` dosyasında veritabanı bilgilerini (`DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`) ve yapay zekâ anahtarlarını
(`GEMINI_API_KEY` vb.) yazın. Ayrıca çağrı toplayıcı için `collector/.env` dosyası gerekir.

```
php artisan migrate --seed
php artisan serve
```

Tarayıcıda: http://127.0.0.1:8000

İlk giriş sonrası **admin şifresini mutlaka değiştirin**:

```
php artisan admin:sifre admin@utso.ai
```

## Günlük kullanım komutları

| Komut | Ne yapar? |
|---|---|
| `php artisan calls:guncelle` | Çağrıları internetten toplar, aktarır, özetler (Radar'daki "Çağrıları güncelle" düğmesi de aynısını yapar) |
| `php artisan calls:summarize --limit=40` | Özeti boş çağrılar için yapay zekâ özeti ve son başvuru tarihi üretir |
| `php artisan uyari:gonder --zorla` | Günlük uyarı özetini hemen üretir |
| `php artisan admin:sifre eposta` | Kullanıcı şifresini değiştirir |
| `php artisan test` | Testleri çalıştırır |
| `yedek.bat` | Veritabanı yedeği alır (Windows/XAMPP) |

## Otomatik çalışma (zamanlayıcı)

Sistem her gün 06:00'da çağrıları günceller, 08:00'de uyarıları hazırlar. Bunun çalışması için sunucuda
zamanlayıcının açık olması gerekir:

- Geliştirme sırasında ayrı bir terminalde: `php artisan schedule:work`
- Windows sunucuda: Görev Zamanlayıcı ile her dakika `php artisan schedule:run` komutunu çalıştırın.
- Linux sunucuda crontab: `* * * * * cd /proje/yolu && php artisan schedule:run >> /dev/null 2>&1`

## .env ayarları (isteğe bağlı)

```
PYTHON_BIN=python          # Python komutu farklıysa (örn. py veya tam yol)
UYARI_EPOSTA=false         # true yapılırsa günlük uyarılar e-posta ile de gönderilir (MAIL_ ayarları gerekir)
```

## Canlıya alırken

- `APP_ENV=production` ve `APP_DEBUG=false` yapın.
- Tüm API anahtarlarını yenileyin; `.env` dosyalarını kimseyle paylaşmayın, Git'e koymayın.
- Varsayılan admin şifresini değiştirin.
- Düzenli yedek alın.

## Roller

`super-admin`, `yonetici`, `uzman`, `mali-idari`, `birim`. Kayıt olan kullanıcı, yönetici rol atayana kadar yönetim alanına giremez.

## Hesap türleri

| Tür | Onay | Yapabildikleri |
|---|---|---|
| Misafir | Gerekmez | Çağrı Eşleştirici, Araştırma & Yönlendirme |
| UTSO üyesi | Gerekmez | Misafirin yaptıkları + kendi ihtiyaç bildirimleri |
| UTSO çalışanı | Yönetici onaylar | Yönetici rol atayınca yönetim paneli |
