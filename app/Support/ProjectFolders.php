<?php

namespace App\Support;

/**
 * İş akışı dökümanı, bölüm 16: "Standart Proje Dosyası" (15 klasör).
 * 'ornek' alanı sadece yol göstermek içindir; dökümandaki klasör adları değiştirilmemiştir.
 */
class ProjectFolders
{
    public const KLASORLER = [
        '01' => ['ad' => 'Başvuru',                'ornek' => 'başvuru formu, bütçe tablosu, ekler'],
        '02' => ['ad' => 'Sözleşme ve Ekleri',     'ornek' => 'hibe sözleşmesi, ekleri, değişiklik yazıları'],
        '03' => ['ad' => 'Partner Belgeleri',      'ornek' => 'ortaklık beyanları, mutabakat, partner yasal belgeleri'],
        '04' => ['ad' => 'İş Paketleri',           'ornek' => 'iş paketi planları ve özetleri'],
        '05' => ['ad' => 'Faaliyet Belgeleri',     'ornek' => 'faaliyet kanıtları, katılım listeleri, fotoğraflar'],
        '06' => ['ad' => 'Satın Alma',             'ornek' => 'teklifler, sözleşmeler, faturalar'],
        '07' => ['ad' => 'Finans',                 'ornek' => 'ödeme ve harcama belgeleri, mali tablolar'],
        '08' => ['ad' => 'Toplantılar',            'ornek' => 'toplantı tutanakları, katılım listeleri'],
        '09' => ['ad' => 'Eğitimler / Etkinlikler', 'ornek' => 'program, katılımcı listeleri, eğitim materyalleri'],
        '10' => ['ad' => 'Proje Çıktıları',           'ornek' => 'proje çıktıları (rapor, kılavuz, yazılım vb.)'],
        '11' => ['ad' => 'Görünürlük',             'ornek' => 'afiş, basın haberi, sosyal medya kanıtları'],
        '12' => ['ad' => 'Yazışmalar',             'ornek' => 'resmî yazışmalar, e-postalar'],
        '13' => ['ad' => 'Raporlar',               'ornek' => 'teknik, mali ve yönetim raporları'],
        '14' => ['ad' => 'Denetim',                'ornek' => 'denetim dosyası, denetçi yazışmaları'],
        '15' => ['ad' => 'Kapanış',                'ornek' => 'kapanış raporu, öğrenilen dersler, arşiv listesi'],
    ];

    // Yüklenebilecek dosya uzantıları
    public const UZANTILAR = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'csv', 'zip', 'rar', 'png', 'jpg', 'jpeg'];
}