<?php

namespace Tests\Feature;

use App\Models\ExternalCall;
use App\Models\User;
use App\Services\LlmService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AsistanTest extends TestCase
{
    use RefreshDatabase;

    public function test_asistan_cagri_bulur_ve_takip_eder(): void
    {
        Role::findOrCreate('uye');
        $u = User::factory()->create();
        $u->assignRole('uye');
        $c = ExternalCall::create(['uid' => 'a', 'source' => 'KOSGEB', 'title' => 'İhracat Hibesi', 'url' => 'https://example.com', 'support_amount' => '1 milyon TL']);
        $this->mock(LlmService::class)->shouldReceive('json')->andReturn(null);

        $this->actingAs($u)->get('/uye')->assertOk()->assertSee('UTSO Asistan');
        $this->postJson('/asistan', ['soru' => 'ihracat hibesi var mı'])->assertOk()
            ->assertJsonPath('cagrilar.0.butce', '1 milyon TL')->assertJsonCount(0, 'projeler');
        $this->postJson("/asistan/takip/{$c->id}")->assertJson(['takipte' => true]);
        $this->postJson('/asistan', ['soru' => 'takip ettiklerim'])->assertJsonPath('cagrilar.0.takipte', true);
    }

    public function test_personel_proje_bilgisi_alir(): void
    {
        Role::findOrCreate('uzman');
        $u = User::factory()->create();
        $u->assignRole('uzman');
        \App\Models\Project::create(['title' => 'Tekstil Dönüşüm', 'manager' => $u->name, 'program' => 'ZEKA', 'stage' => 'Fikir', 'budget' => 100]);
        $this->mock(LlmService::class)->shouldReceive('json')->andReturn(null);

        $this->actingAs($u)->get('/sss')->assertOk()->assertDontSee('Yetki Özeti');
        $this->postJson('/asistan', ['soru' => 'projelerim neler'])->assertOk()->assertJsonPath('projeler.0.baslik', 'Tekstil Dönüşüm');
    }
}
