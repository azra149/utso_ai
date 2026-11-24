<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class AdminSifre extends Command
{
    protected $signature = 'admin:sifre {email : Şifresi değişecek kullanıcının e-posta adresi}';

    protected $description = 'Bir kullanıcının şifresini güvenli şekilde değiştirir';

    public function handle(): int
    {
        $kullanici = User::where('email', $this->argument('email'))->first();

        if (! $kullanici) {
            $this->error('Bu e-posta ile kullanıcı bulunamadı.');

            return self::FAILURE;
        }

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

        $kullanici->forceFill(['password' => Hash::make($sifre)])->save();

        $this->info('Şifre değiştirildi: ' . $kullanici->email);

        return self::SUCCESS;
    }
}
