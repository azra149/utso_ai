<?php

namespace App\Listeners;

use App\Services\UyariServisi;
use Illuminate\Auth\Events\Login;

/**
 * Kullanıcı giriş yaptığında, o günün uyarı özeti henüz hazır değilse hazırlar.
 * (Laravel bu sınıfı otomatik tanır; ayrıca bir kayıt gerekmez.)
 */
class GunlukUyariUret
{
    public function handle(Login $event): void
    {
        try {
            app(UyariServisi::class)->uret($event->user);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
