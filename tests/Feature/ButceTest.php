<?php

namespace Tests\Feature;

use App\Models\BudgetItem;
use App\Models\BudgetPayment;
use App\Models\Task;
use App\Support\BudgetSync;
use Tests\YonetimTestCase;

class ButceTest extends YonetimTestCase
{
    private function kalem($proje, array $ek = []): BudgetItem
    {
        return BudgetItem::create($ek + [
            'project_id'     => $proje->id,
            'category'       => 'Personel',
            'description'    => 'Proje koordinatörü',
            'quantity'       => 12,
            'unit'           => 'ay',
            'unit_cost'      => 2000,
            'funding_source' => 'Hibe',
            'eligible'       => true,
        ]);
    }

    private function odeme($proje, BudgetItem $kalem, array $ek = []): BudgetPayment
    {
        return BudgetPayment::create($ek + [
            'budget_item_id' => $kalem->id,
            'project_id'     => $proje->id,
            'vendor'         => 'Demo Ltd.',
            'invoice_no'     => 'A-100',
            'amount'         => 1000,
            'status'         => 'Ödendi',
            'payment_date'   => '2026-11-20',
        ]);
    }

    public function test_kalem_toplami_miktar_carpi_birim_maliyettir(): void
    {
        $kalem = $this->kalem($this->proje());

        $this->assertEquals(24000, $kalem->total_cost);
    }

    public function test_ayni_satici_ve_fatura_numarasi_tekrar_tespit_edilir(): void
    {
        $proje = $this->proje();
        $kalem = $this->kalem($proje);
        $birinci = $this->odeme($proje, $kalem);
        $this->odeme($proje, $kalem, ['vendor' => 'DEMO LTD', 'invoice_no' => 'a 100']);

        $this->assertCount(1, BudgetSync::benzerler($birinci));
    }

    public function test_farkli_fatura_tekrar_sayilmaz(): void
    {
        $proje = $this->proje();
        $kalem = $this->kalem($proje);
        $birinci = $this->odeme($proje, $kalem);
        $this->odeme($proje, $kalem, ['invoice_no' => 'B-200']);

        $this->assertCount(0, BudgetSync::benzerler($birinci));
    }

    public function test_odemeler_faaliyetin_harcanan_tutarini_hesaplar(): void
    {
        $proje = $this->proje();
        $gorev = Task::create(['project_id' => $proje->id, 'title' => 'Test faaliyeti', 'assigned_to' => 'Uzman']);
        $kalem = $this->kalem($proje, ['task_id' => $gorev->id]);

        $this->odeme($proje, $kalem, ['amount' => 1000, 'status' => 'Ödendi']);
        $this->odeme($proje, $kalem, ['amount' => 500, 'status' => 'Bekliyor', 'invoice_no' => 'B-200']);

        BudgetSync::gorev($gorev->id);

        $this->assertEquals(1000, $gorev->fresh()->actual_spent);
    }
}