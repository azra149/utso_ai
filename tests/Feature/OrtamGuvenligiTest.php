<?php

namespace Tests\Feature;

use Tests\TestCase;

class OrtamGuvenligiTest extends TestCase
{
    public function test_testler_gercek_veritabanina_dokunmaz(): void
    {
        $this->assertSame('testing', app()->environment());
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
    }
}