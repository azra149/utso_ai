<?php

namespace Tests\Feature;

use Tests\YonetimTestCase;

class YetkiMatrisiTest extends YonetimTestCase
{
    public function test_rolsuz_kullanici_yonetim_alanina_giremez(): void
    {
        $this->actingAs($this->kullanici())
            ->get('/admin/radar')
            ->assertRedirect('/login');
    }

    public function test_birim_rolu_kullanici_yonetimine_giremez(): void
    {
        $this->actingAs($this->kullanici('birim'))
            ->get(route('admin.users.index'))
            ->assertForbidden();
    }

    public function test_uzman_kullanici_yonetimine_giremez(): void
    {
        $this->actingAs($this->kullanici('uzman'))
            ->get(route('admin.users.index'))
            ->assertForbidden();
    }

    public function test_birim_rolu_yapay_zeka_degerlendirmesini_calistiramaz(): void
    {
        $this->actingAs($this->kullanici('birim'))
            ->withSession(['_token' => 'test'])
            ->post(route('admin.evaluations.auto'), ['project_title' => 'Deneme', '_token' => 'test'])
            ->assertForbidden();
    }
}