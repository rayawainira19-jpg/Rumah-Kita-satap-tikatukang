<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    // Beranda sekarang membaca database.
    use RefreshDatabase;

    public function test_beranda_terbuka(): void
    {
        $this->get('/')->assertOk();
    }
}
