<?php

namespace App\Http\Controllers;

use App\Models\ExternalCall;
use App\Models\Faq;
use App\Models\PortalContent;
use App\Support\SemaOnar;

class MisafirController extends Controller
{
    public function index()
    {
        SemaOnar::yeniTablolar();

        // Veritabanı hazır değilse ana sayfa yine açılsın
        try {
            $icerik = PortalContent::yayinda()->orderBy('sort_order')->latest('id')->get()->groupBy('type');
            $sss = Faq::where('is_active', true)->where('is_public', true)->orderBy('sort_order')->get();
            $cagrilar = ExternalCall::where(fn ($q) => $q->whereNull('deadline')->orWhere('deadline', '>=', today()->toDateString()))
                ->latest('id')->take(6)->get();
        } catch (\Throwable $e) {
            report($e);
            $icerik = $sss = $cagrilar = collect();
        }

        return view('misafir', compact('icerik', 'sss', 'cagrilar'));
    }

    public function detay(PortalContent $portal)
    {
        abort_unless($portal->status === 'yayinda', 404);

        return view('portal_detay', ['i' => $portal]);
    }
}
