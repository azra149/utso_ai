# Paketi projeye kurma (v2: yeni giriş ekranı dahil)

Bu zip, projeye eklenecek TÜM eksik parçaları içerir. Aşağıdaki sırayla ilerleyin.
Bir adımda hata çıkarsa o adımın çıktısını Claude'a yapıştırın.

## 0. Hazırlık
- XAMPP'ta Apache ve MySQL'i başlatın. (Proje `utso.ai` klasöründe.)
- İsterseniz önce projeyi yedekleyin (klasörü kopyalayın).

## 1. Zip'i projeye çıkarın
Zip'e sağ tık > Tümünü ayıkla > hedef olarak **projenin ana klasörünü (utso.ai)** seçin.
"Dosyaları değiştir" sorulursa **Evet** deyin.
(Dosyalar projedeki klasörlerine yerleşir: app, resources, database, collector, tests...)

## 2. Terminalde (VS Code > Terminal), proje klasöründe sırayla yazın
```
composer require barryvdh/laravel-dompdf phpoffice/phpspreadsheet
python uygula.py
php artisan migrate
php artisan view:clear
php artisan route:clear
php artisan config:clear
```
- `python uygula.py` mevcut dosyalara küçük eklemeleri otomatik yapar ve ne yaptığını yazar. Bir şey eklenemezse hiçbir dosyaya dokunmaz; çıktıyı bana gönderin.
- `composer require` hata verirse genelde PHP'de `gd` veya `zip` eklentisi kapalıdır: `C:\xampp\php\php.ini` içinde `extension=gd` ve `extension=zip` satırlarının başındaki `;` işaretini kaldırıp Apache'yi yeniden başlatın.

## 3. Kaynakları aç ve çağrıları güncelle
```
python collector/ac.py
php artisan calls:summarize --limit=40 --bekle=2
```
Sonra Radar sayfasındaki **Çağrıları güncelle** düğmesini deneyin (ya da `php artisan calls:guncelle`).

## 4. Uyarıları dene
```
php artisan uyari:gonder --zorla
```
Sonra sağ üstteki zile bakın.

## 5. Testler
```
php artisan test
```

## 6. Teslim öncesi
```
php artisan admin:sifre admin@utso.ai
```
`yedek.bat` ile veritabanı yedeği alın. Ayrıntılar README.md içinde.

## Elle kontrol listesi
- [ ] Giriş sayfası (/login) yeni tasarımla açılıyor (solda lacivert panel, sağda beyaz kutu, şifrede göz simgesi)
- [ ] Radar: "Çağrıları güncelle" düğmesi görünüyor
- [ ] Raporlar: PDF indir ve Excel (.xlsx) indir çalışıyor
- [ ] Sağ üstte zil var, Bildirimler sayfası açılıyor
- [ ] Yönetim menüsünde "İşlem Geçmişi" var; bir kaydı değiştirince orada görünüyor
