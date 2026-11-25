<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class KullaniciEposta extends Command
{
    protected $signature = 'kullanici:eposta
                            {eski : Şu anki e-posta adresi}
                            {yeni : Yeni e-posta adresi}';

    protected $description = 'Bir kullanıcının e-posta adresini değiştirir';

    public function handle(): int
    {
        $eski = mb_strtolower(trim((string) $this->argument('eski')));
        $yeni = mb_strtolower(trim((string) $this->argument('yeni')));

        if (! filter_var($yeni, FILTER_VALIDATE_EMAIL)) {
            $this->error("'{$yeni}' geçerli bir e-posta değil. Örnek: ad@utso.org.tr");

            return self::FAILURE;
        }

        $kullanici = User::where('email', $eski)->first();

        if (! $kullanici) {
            $this->error("'{$eski}' ile kayıtlı kullanıcı bulunamadı. Mevcutları görmek için: php artisan kullanicilar");

            return self::FAILURE;
        }

        if (User::where('email', $yeni)->where('id', '!=', $kullanici->id)->exists()) {
            $this->error("'{$yeni}' başka bir kullanıcıda kayıtlı. Hiçbir şey değişmedi.");

            return self::FAILURE;
        }

        $kullanici->forceFill(['email' => $yeni])->save();

        $this->info("Tamam: {$kullanici->name} hesabının e-postası {$eski} yerine {$yeni} oldu. Şifre aynı kaldı.");

        return self::SUCCESS;
    }
}
