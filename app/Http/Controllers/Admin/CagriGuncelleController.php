<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;

class CagriGuncelleController extends Controller
{
    private const KILIT = 'app/collector/guncelleme.kilit';

    // Güncelleme şu an sürüyor mu? (kilit dosyası 2 saatten eskiyse takılmış sayılır)
    public static function suruyor(): bool
    {
        $dosya = storage_path(self::KILIT);

        return is_file($dosya) && (time() - (int) filemtime($dosya)) < 7200;
    }

    // Güncellemenin başladığı saat (örn. 05:21)
    public static function baslangic(): string
    {
        $dosya = storage_path(self::KILIT);

        return is_file($dosya) ? date('H:i', (int) filemtime($dosya)) : '-';
    }

    // 45 dakikadan uzun sürdüyse takılmış olabilir: kullanıcıya "sıfırla" seçeneği gösterilir
    public static function takildi(): bool
    {
        $dosya = storage_path(self::KILIT);

        return is_file($dosya) && (time() - (int) filemtime($dosya)) > 2700;
    }

    public function baslat(): RedirectResponse
    {
        if (self::suruyor()) {
            return back()->with('success', 'Güncelleme zaten sürüyor. Bitince sayfayı yenileyin.');
        }

        if (! function_exists('popen') && ! function_exists('exec')) {
            return back()->withErrors(['guncelle' => 'Sunucu arka planda işlem başlatmaya izin vermiyor. Lütfen sistem yöneticisine bildirin.']);
        }

        $kilit = storage_path(self::KILIT);
        if (! is_dir(dirname($kilit))) {
            @mkdir(dirname($kilit), 0777, true);
        }
        file_put_contents($kilit, now()->toDateTimeString());

        $php = escapeshellarg((string) config('services.php_bin') ?: PHP_BINARY);
        $artisan = escapeshellarg(base_path('artisan'));

        try {
            if (DIRECTORY_SEPARATOR === '\\') {
                // Windows
                pclose(popen('start /B "" ' . $php . ' ' . $artisan . ' calls:guncelle > NUL 2>&1', 'r'));
            } else {
                exec($php . ' ' . $artisan . ' calls:guncelle > /dev/null 2>&1 &');
            }
        } catch (\Throwable $e) {
            @unlink($kilit);

            return back()->withErrors(['guncelle' => 'Güncelleme başlatılamadı: ' . $e->getMessage()]);
        }

        return back()->with('success', 'Güncelleme arka planda başladı. 10-30 dakika sürebilir; bitince bu sayfayı yenileyin.');
    }

    // Takılı kalan güncelleme durumunu temizler
    public function sifirla(): RedirectResponse
    {
        @unlink(storage_path(self::KILIT));

        return back()->with('success', 'Güncelleme durumu sıfırlandı. İsterseniz yeniden başlatabilirsiniz.');
    }
}
