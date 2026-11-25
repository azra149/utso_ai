<?php

namespace Tests\Feature;

use App\Models\Evaluation;
use App\Models\Project;
use Tests\YonetimTestCase;

class GoProjeAkisiTest extends YonetimTestCase
{
    private function degerlendirme(string $karar, string $onay): Evaluation
    {
        return Evaluation::create([
            'project_title'   => 'Test Fikri',
            'evaluator'       => 'Test Komite',
            'score'           => 78,
            'decision'        => $karar,
            'approval_status' => $onay,
        ]);
    }

    public function test_onayli_go_karari_proje_olusturur(): void
    {
        $degerlendirme = $this->degerlendirme('GO', 'Onaylandı');

        $this->actingAs($this->kullanici('yonetici'));
        $this->postla(route('admin.evaluations.project', $degerlendirme->id));

        $this->assertDatabaseHas('projects', [
            'evaluation_id' => $degerlendirme->id,
            'title'         => 'Test Fikri',
            'stage'         => 'Hazırlanıyor',
        ]);
    }

    public function test_ayni_degerlendirmeden_ikinci_proje_acilmaz(): void
    {
        $degerlendirme = $this->degerlendirme('GO', 'Onaylandı');

        $this->actingAs($this->kullanici('yonetici'));
        $this->postla(route('admin.evaluations.project', $degerlendirme->id));
        $this->postla(route('admin.evaluations.project', $degerlendirme->id));

        $this->assertSame(1, Project::where('evaluation_id', $degerlendirme->id)->count());
    }

    public function test_onaysiz_go_proje_olusturmaz(): void
    {
        $degerlendirme = $this->degerlendirme('GO', 'Onay Bekliyor');

        $this->actingAs($this->kullanici('yonetici'));
        $cevap = $this->postla(route('admin.evaluations.project', $degerlendirme->id));

        $cevap->assertSessionHas('error');
        $this->assertSame(0, Project::count());
    }

    public function test_nogo_karari_proje_olusturmaz(): void
    {
        $degerlendirme = $this->degerlendirme('NO-GO', 'Onaylandı');

        $this->actingAs($this->kullanici('yonetici'));
        $this->postla(route('admin.evaluations.project', $degerlendirme->id));

        $this->assertSame(0, Project::count());
    }
}