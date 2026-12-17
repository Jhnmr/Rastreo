<?php

namespace Tests\Feature;

use Tests\TestCase;

class PwaTest extends TestCase
{
    public function test_manifest_opens_the_staff_panel(): void
    {
        $this->get('/manifest.webmanifest')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/manifest+json')
            ->assertJsonPath('start_url', '/panel')
            ->assertJsonPath('display', 'standalone')
            ->assertJsonCount(3, 'icons');
    }

    public function test_offline_page_and_service_worker_are_available(): void
    {
        $this->get('/sin-conexion')->assertOk()->assertSee(__('Sin conexión'));
        $this->assertFileExists(public_path('sw.js'));
        $this->get('/seguimiento')->assertOk()->assertSee('manifest.webmanifest', false);
    }
}
