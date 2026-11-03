<?php

namespace Database\Seeders;

use App\Models\StrategicGoal;
use Illuminate\Database\Seeder;

class StrategicGoalSeeder extends Seeder
{
    public function run(): void
    {
        $plan = [
            'AMAÇ 1. Sürdürülebilir Kalkınmanın Desteklenmesi' => [
                '1.1' => 'Üyelerin Enerji Verimliliği ve Temiz Enerji Konusunda Bilgilendirilmesi ve Teşvik Edilmesi',
                '1.2' => 'Odanın Enerji Verimliliği ve Temiz Enerji Kapasitesinin Geliştirilmesi',
                '1.3' => 'Sorumlu Üretim ve Tüketimin Yaygınlaştırılması ve Geliştirilmesi',
                '1.4' => 'Odanın ve Üyelerin Su ve Atık Su Hizmetlerini ve Sürdürülebilir Su Yönetimini Sağlamak',
                '1.5' => 'Yeşil Dönüşüm Konusunda Üyelerin Bilgilendirilmesi ve Teşvik Edilmesi',
            ],
            'AMAÇ 2. Değişim ve Dönüşüme Öncülük Etmek' => [
                '2.1' => 'Üyelerin Dijital Dönüşüm Konusunda Bilgilendirilmesi ve Teşvik Edilmesi',
                '2.2' => 'Odanın Dijital Dönüşüm Konusunda Geliştirilmesi',
            ],
            'AMAÇ 3. Kurumsal Yapıların Güçlendirilmesi' => [
                '3.1' => 'Odanın Yönetim Sistemlerinin Geliştirilmesi',
                '3.2' => 'Odanın İnsan Kaynağı Yapısının Geliştirilmesi',
                '3.3' => 'Odanın Kurumsal Kapasitesinin Geliştirilmesi',
                '3.4' => 'Üyelerin Kurumsal Yapısının Güçlendirilmesi',
                '3.5' => 'Üyelerin İnsan Kaynağı Yapısının Geliştirilmesi',
                '3.6' => 'Odanın Paydaşlarla İlişkisinin Artırılarak Sürdürülmesi',
                '3.7' => 'Odanın Sosyal Etki Alanının Arttırılması',
            ],
            'AMAÇ 4. Ürün ve Hizmetlerin Geliştirilmesi' => [
                '4.1' => 'Coğrafi İşaretli Ürünlerin Tanıtımının ve Bilinirliğinin Arttırılması',
                '4.2' => 'Üyelerin Ürün ve Hizmetlerinin Geliştirilmesi',
                '4.3' => 'Üyelerin Ürün ve Hizmetlerinin Satış Kanallarının ve Potansiyellerinin Geliştirilmesi',
                '4.4' => 'Deneyim ve Başarı Hikayelerinin Lanse Edilmesi',
            ],
            'AMAÇ 5. Arge ve Proje Hazırlama ve Yönetme Kapasitesinin Geliştirilmesi' => [
                '5.1' => 'Arge ve Proje Hazırlama ve Yönetme Kapasitesinin Geliştirilmesi',
            ],
        ];

        foreach ($plan as $amac => $hedefler) {
            foreach ($hedefler as $kod => $baslik) {
                StrategicGoal::updateOrCreate(
                    ['code' => $kod],
                    ['objective' => $amac, 'title' => $baslik]
                );
            }
        }
    }
}