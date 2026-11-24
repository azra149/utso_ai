<?php

namespace Tests\Feature;

use Tests\TestCase;

class YetkiTest extends TestCase
{
    public function test_misafir_yonetim_sayfalarina_giremez(): void
    {
        foreach (['/admin/dashboard', '/admin/radar', '/admin/raporlar', '/admin/bildirimler', '/admin/islem-gecmisi'] as $adres) {
            $this->get($adres)->assertRedirect('/login');
        }
    }

    public function test_giris_sayfasi_acilir(): void
    {
        $this->get('/login')->assertOk();
    }
}
