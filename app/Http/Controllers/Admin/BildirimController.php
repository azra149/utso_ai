<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\UyariServisi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BildirimController extends Controller
{
    public function index(Request $request)
    {
        $kullanici = $request->user();

        // Bugünün özeti henüz hazır değilse sayfa açılırken hazırla
        try {
            app(UyariServisi::class)->uret($kullanici);
        } catch (\Throwable $e) {
            report($e);
        }

        $bildirimler = $kullanici->notifications()->paginate(20);

        // WhatsApp gibi: sayfada gösterilen okunmamışları, sayfa açılınca okundu yap
        // (bu ziyarette "Yeni" etiketi görünür kalır, zil sayısı hemen düşer)
        $yeniIdler = $bildirimler->getCollection()->whereNull('read_at')->pluck('id');
        if ($yeniIdler->isNotEmpty()) {
            $kullanici->unreadNotifications()->whereIn('id', $yeniIdler)->update(['read_at' => now()]);
        }

        return view('admin.bildirimler.index', compact('bildirimler'));
    }

    public function okundu(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return back()->with('success', 'Tüm bildirimler okundu olarak işaretlendi.');
    }

    public function hazirla(Request $request): RedirectResponse
    {
        $sonuc = app(UyariServisi::class)->uret($request->user(), true);

        $mesaj = match ($sonuc) {
            'gonderildi' => 'Uyarılar güncellendi.',
            'bos'        => 'Şu an dikkat gerektiren bir konu yok.',
            'yetkisiz'   => 'Günlük uyarılar yalnızca yönetici ve proje uzmanı hesapları için hazırlanır.',
            default      => 'Uyarılar şu an hazırlanamadı. Biraz sonra tekrar deneyin.',
        };

        return back()->with('success', $mesaj);
    }
}
