<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class KullaniciListele extends Command
{
    protected $signature = 'kullanicilar';

    protected $description = 'Sistemdeki kullanıcıları (ad, e-posta, rol) listeler';

    public function handle(): int
    {
        $kullanicilar = User::with('roles')->orderBy('id')->get();

        if ($kullanicilar->isEmpty()) {
            $this->warn('Veritabanında hiç kullanıcı yok. Yönetici oluşturmak için: php artisan admin:sifre eposta@ornek.com --yonetici');

            return self::SUCCESS;
        }

        $this->table(
            ['ID', 'Ad', 'E-posta', 'Rol', 'Kayıt tarihi'],
            $kullanicilar->map(fn ($u) => [
                $u->id,
                $u->name,
                $u->email,
                $u->roles->pluck('name')->join(', ') ?: '(rol yok: onay bekliyor)',
                optional($u->created_at)->format('d.m.Y'),
            ])->all()
        );

        $this->line('Şifreler güvenlik için şifreli saklanır, görüntülenemez. Unutulan şifre: php artisan admin:sifre eposta@ornek.com');

        return self::SUCCESS;
    }
}
