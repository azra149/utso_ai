<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Route;

class YetkiOzetiController extends Controller
{
    public const ROLLER = [
        'super-admin' => 'Süper yönetici',
        'yonetici'    => 'Yönetici',
        'uzman'       => 'Uzman',
        'mali-idari'  => 'Mali-idari',
        'birim'       => 'Birim',
    ];

    public const MODULLER = [
        'demands'          => 'İhtiyaç havuzu',
        'funding_calls'    => 'Fon havuzu',
        'radar'            => 'Çağrı Radarı',
        'evaluations'      => 'Ön değerlendirme',
        'projects'         => 'Projeler',
        'tasks'            => 'Faaliyetler',
        'risks'            => 'Risk ve sorun kaydı',
        'partners'         => 'Ortaklar',
        'project_partners' => 'Proje ortakları',
        'procurements'     => 'Satın alma',
        'work_packages'    => 'İş paketleri',
        'knowledge'        => 'Kurumsal Hafıza',
        'contracts'        => 'Sözleşmeler',
        'takip'            => 'Takip Süreci',
        'yonlendirici'     => 'Araştırma & Yönlendirme',
        'tower'            => 'Kontrol Merkezi',
        'reports'          => 'Raporlar',
        'performance'      => 'Performans',
        'users'            => 'Kullanıcılar',
    ];

    public function index()
    {
        $moduller = [];

        foreach (Route::getRoutes() as $rota) {
            $ad = $rota->getName();
            if (! $ad || ! str_starts_with($ad, 'admin.')) {
                continue;
            }

            $anahtar = explode('.', $ad)[1] ?? 'diger';

            $izinli = array_keys(self::ROLLER);
            foreach ($rota->gatherMiddleware() as $m) {
                if (is_string($m) && str_starts_with($m, 'role:')) {
                    $izinli = array_values(array_intersect($izinli, explode('|', substr($m, 5))));
                }
            }

            $tur = in_array('GET', $rota->methods(), true) ? 'gorme' : 'degistirme';
            $moduller[$anahtar][$tur]['toplam'] = ($moduller[$anahtar][$tur]['toplam'] ?? 0) + 1;
            foreach ($izinli as $rol) {
                $moduller[$anahtar][$tur][$rol] = ($moduller[$anahtar][$tur][$rol] ?? 0) + 1;
            }
        }

        ksort($moduller);

        return view('admin.yetki_ozeti', [
            'moduller' => $moduller,
            'roller'   => self::ROLLER,
            'adlar'    => self::MODULLER,
        ]);
    }
}