<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    // Ana sayfa ya açılır ya da giriş sayfasına yönlendirir; hata vermemeli
    public function test_ana_sayfa_hata_vermez(): void
    {
        $this->assertContains($this->get('/')->getStatusCode(), [200, 301, 302]);
    }
}
