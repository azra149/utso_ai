# UPYS Kullanım Kılavuzu (UTSO Proje Departmanı)

Bu kılavuz, sistemi ilk kez kullanan bir uzman içindir. Her bölüm "ne zaman, ne yapılır" şeklindedir.

## 1. Giriş
1. Tarayıcıda sistem adresini açın ve e-posta + şifrenizle giriş yapın.
2. Hesabınız yoksa "Kayıt talebi oluşturun" deyin. Yönetici size rol atayana kadar yönetim ekranları açılmaz.

## 2. Çağrı Radarı (her gün bakılır)
1. **Çağrı Radarı** açılışta gelir. Üstteki kutuya "KOBİ", "dijital", "Ar-Ge" gibi bir kelime yazıp **Ara**'ya basın.
2. Her kartta çağrının kurumu, son başvuru tarihi ve yapay zekâ özeti görünür. Bir çağrı işinize yarayacaksa **Fon havuzuna ekle**'ye basın.
3. Liste eskiyse sağ üstteki **Çağrıları güncelle** düğmesine basın. İşlem arka planda 10-30 dakika sürer; bitince sayfayı yenileyin.

## 3. İhtiyaçtan projeye
1. **İhtiyaç & Talep Havuzu**: üyeden gelen ihtiyacı kaydedin.
2. **Fon & Çağrı Yönetimi**: uygun çağrıyı seçin.
3. **Ön Değerlendirme (GO / NO-GO)**: puanlayın, karar verin; yönetici onaylar.
4. **Proje Portföyü**: GO onaylanan fikirden proje açılır. Proje tasarımı, ortaklar ve bütçe burada doldurulur.
5. Karar kapıları (kalite, kick-off, kapanış, kurumsallaşma) ilgili proje sayfasında onaya gönderilir.

## 4. Proje uygulanırken
- **Görev & İş Paketleri**: faaliyetleri, sorumluyu, tarihi, bütçeyi, çıktıyı ve göstergeyi girin.
- **Proje Ortakları**: ortak, rol ve belge durumu.
- **Satın Alma**: alım kayıtları. **Ödemeler**: fatura no, tarih, tedarikçi, tutar.
- **Risk & Sorun Kaydı**: risk için olasılık ve etki puanı (1-5) girin; gerçekleşen konuyu "Sorun" olarak kaydedin.
- **Bilgi Bankası**: proje belgelerini klasörlerine yükleyin.

## 5. İzleme
- **Yönetim Kontrol Merkezi**: geciken işler, kritik riskler, onay bekleyenler.
- **Performans Göstergeleri**: hedef ve gerçekleşen değerler.
- **Bildirimler** (üstteki zil): her sabah hazırlanan uyarı özeti. Yeni bildirim sayısı zilin üstünde görünür.

## 6. Raporlar
**Raporlar** menüsünden:
- **Yönetim raporu**, projenin **Teknik** ve **Finansal** raporu açılır.
- Rapor sayfasının üstünde **PDF indir** ve **Excel (.xlsx) indir** düğmeleri vardır.

## 7. İşlem Geçmişi (yönetici)
Yönetim → **İşlem Geçmişi**: kimin, hangi kaydı ne zaman oluşturduğunu, değiştirdiğini ya da sildiğini gösterir.
Kayıt türüne, işleme ve kullanıcıya göre süzebilirsiniz.

## 8. Sık sorulanlar
- **Çağrının özeti yok:** "Çağrıları güncelle" bitince özetler birkaç partide hazırlanır; teknik ekip `php artisan calls:summarize --limit=40` çalıştırabilir.
- **Çağrının tarihi "belirtilmemiş":** Kaynak sayfa tarih vermiyor olabilir; resmi kaynağa gidip kontrol edin.
- **Giriş yapamıyorum:** Yöneticinizden rol atamasını isteyin.
