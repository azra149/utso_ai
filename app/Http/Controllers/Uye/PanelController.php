<?php

namespace App\Http\Controllers\Uye;

use App\Http\Controllers\Controller;
use App\Models\Demand;
use Illuminate\Http\Request;

class PanelController extends Controller
{
    public function index(Request $request)
    {
        $uid = $request->user()->id;
        $veriSorunu = false;

        try {
            $sayilar = Demand::where('user_id', $uid)
                ->selectRaw('status, count(*) as adet')
                ->groupBy('status')
                ->pluck('adet', 'status');

            $son = Demand::where('user_id', $uid)->latest()->take(5)->get();
        } catch (\Throwable $e) {
            // Bir veritabanı sorunu olsa bile panel açılsın, kullanıcı hata ekranında kalmasın
            report($e);
            $veriSorunu = true;
            $sayilar = collect();
            $son = collect();
        }

        return view('uye.panel', [
            'toplam'     => (int) $sayilar->sum(),
            'sayilar'    => $sayilar,
            'son'        => $son,
            'veriSorunu' => $veriSorunu,
        ]);
    }
}
