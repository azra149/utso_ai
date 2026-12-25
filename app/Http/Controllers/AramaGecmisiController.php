<?php

namespace App\Http\Controllers;

use App\Models\AramaGecmisi;

class AramaGecmisiController extends Controller
{
    // Tek bir kelimeyi siler; yalnızca oturumdaki kullanıcının kaydı
    public function sil(int $id)
    {
        AramaGecmisi::where('user_id', auth()->id())->findOrFail($id)->delete();

        return back()->with('success', 'Kelime silindi.')->with('gecmis_atla', true);
    }

    public function temizle()
    {
        AramaGecmisi::where('user_id', auth()->id())->delete();

        return back()->with('success', 'Arama geçmişiniz silindi.')->with('gecmis_atla', true);
    }
}
