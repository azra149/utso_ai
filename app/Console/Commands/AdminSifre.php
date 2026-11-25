<?php

namespace App\Console\Commands;

use App\Http\Controllers\Admin\UserController;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class AdminSifre extends Command
{
    protected $signature = 'admin:sifre
                            {email : Şifresi değişecek (ya da oluşturulacak) kullanıcının e-posta adresi}
                            {--yonetici : Kullanıcıya süper yönetici rolünü de ver}';

    protected $description = 'Bir kullanıcının şifresini değiştirir; kullanıcı yoksa oluşturur';

    public function handle(): int
    {
        $email = mb_strtolower(trim((string) $this->argument('email')));

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Geçerli bir e-posta yazın. Örnek: php artisan admin:sifre ad@utso.org.tr');

            return self::FAILURE;
        }

        $kullanici = User::where('email', $email)->first();

        if (! $kullanici) {
            if (! $this->confirm("'{$email}' ile kayıtlı kullanıcı yok. Yeni hesap oluşturulsun mu?", true)) {
                $this->line('İptal edildi.');

                return self::FAILURE;
            }

            $kullanici = new User(['name' => (string) $this->ask('Ad Soyad', 'UTSO Admin'), 'email' => $email]);
        }

        $this->line('Not: şifreyi yazarken ekranda hiçbir şey görünmez, bu normaldir.');
        $sifre = (string) $this->secret('Yeni şifre (en az 10 karakter)');
        $tekrar = (string) $this->secret('Yeni şifre (tekrar)');

        if ($sifre !== $tekrar) {
            $this->error('Şifreler aynı değil. Hiçbir şey değişmedi.');

            return self::FAILURE;
        }

        if (mb_strlen($sifre) < 10) {
            $this->error('Şifre en az 10 karakter olmalı. Hiçbir şey değişmedi.');

            return self::FAILURE;
        }

        $kullanici->forceFill([
            'password'          => Hash::make($sifre),
            'email_verified_at' => $kullanici->email_verified_at ?: now(),
        ])->save();

        // Sistemdeki beş rolün hepsinin var olduğundan emin ol (veritabanı sıfırlanmış olabilir)
        foreach (array_keys(UserController::ROLE_LABELS) as $rol) {
            Role::findOrCreate($rol, 'web');
        }

        if ($this->option('yonetici')) {
            $kullanici->assignRole('super-admin');
            $this->info('Süper yönetici rolü verildi.');
        } elseif ($kullanici->roles()->count() === 0) {
            $this->warn('Bu hesabın rolü yok; girişte "onaylanmadı" uyarısı alırsınız. Rol vermek için komutu --yonetici ile tekrar çalıştırın.');
        }

        $this->info('Tamam: ' . $kullanici->email . ' hesabı için şifre ayarlandı. Şimdi giriş yapabilirsiniz.');

        return self::SUCCESS;
    }
}
