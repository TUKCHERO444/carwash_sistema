<?php

namespace Tests\Feature\SitioWeb;

use App\Models\Sitio\SitioAjuste;
use App\Services\Sitio\SitioDefaults;
use App\Services\Sitio\SitioWebService;
use Database\Seeders\SitioWebSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Logo y favicon por defecto servidos desde Cloudinary.
 *
 * Feature: sitio-web-editor
 */
class SitioIdentidadCloudinaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_defaults_de_identidad_apuntan_a_cloudinary(): void
    {
        $identidad = SitioDefaults::ajustes()['identidad'];

        $this->assertStringStartsWith('https://res.cloudinary.com/', $identidad['logo']);
        $this->assertStringStartsWith('https://res.cloudinary.com/', $identidad['favicon']);
    }

    public function test_servicio_normaliza_logo_y_favicon_locales_legados(): void
    {
        SitioAjuste::create([
            'clave' => 'identidad',
            'valor' => [
                'nombre' => 'Carwash El Chinito',
                'logo' => 'https://carwash.test/images/logo_chinito.png',
                'favicon' => 'https://carwash.test/favicon.ico',
            ],
            'borrador' => [
                'nombre' => 'Carwash El Chinito',
                'logo' => '/images/logo_chinito.png',
                'favicon' => '/favicon.ico',
            ],
        ]);

        $identidad = app(SitioWebService::class)->ajustes()['identidad'];

        $this->assertSame(SitioDefaults::LOGO_URL, $identidad['logo']);
        $this->assertSame(SitioDefaults::FAVICON_URL, $identidad['favicon']);
    }

    public function test_panel_normaliza_el_borrador_y_respeta_urls_personalizadas(): void
    {
        SitioAjuste::create([
            'clave' => 'identidad',
            'valor' => [
                'logo' => 'https://res.cloudinary.com/demo/image/upload/v1/custom-logo.png',
                'favicon' => '/favicon.ico',
            ],
            'borrador' => [
                'logo' => '/images/logo_chinito.png',
                'favicon' => 'https://res.cloudinary.com/demo/image/upload/v1/custom-favicon.png',
            ],
        ]);

        $panel = app(SitioWebService::class)->ajustesPanel()['identidad'];

        // El panel usa el borrador; el logo legado se reemplaza por Cloudinary.
        $this->assertSame(SitioDefaults::LOGO_URL, $panel['logo']);
        $this->assertSame('https://res.cloudinary.com/demo/image/upload/v1/custom-favicon.png', $panel['favicon']);

        // En la web publicada se respeta una URL personalizada.
        $publicado = app(SitioWebService::class)->ajustes()['identidad'];
        $this->assertSame('https://res.cloudinary.com/demo/image/upload/v1/custom-logo.png', $publicado['logo']);
    }

    public function test_seeder_repara_identidad_legada(): void
    {
        SitioAjuste::create([
            'clave' => 'identidad',
            'valor' => ['logo' => '/images/logo_chinito.png', 'favicon' => '/favicon.ico'],
            'borrador' => ['logo' => '/images/logo_chinito.png', 'favicon' => '/favicon.ico'],
        ]);

        $this->seed(SitioWebSeeder::class);

        $ajuste = SitioAjuste::where('clave', 'identidad')->first();

        $this->assertSame(SitioDefaults::LOGO_URL, $ajuste->valor['logo']);
        $this->assertSame(SitioDefaults::FAVICON_URL, $ajuste->valor['favicon']);
        $this->assertSame(SitioDefaults::LOGO_URL, $ajuste->borrador['logo']);
        $this->assertSame(SitioDefaults::FAVICON_URL, $ajuste->borrador['favicon']);
    }

    public function test_seeder_no_pisa_una_url_personalizada(): void
    {
        $personalizada = 'https://res.cloudinary.com/demo/image/upload/v1/mi-logo.png';

        SitioAjuste::create([
            'clave' => 'identidad',
            'valor' => ['logo' => $personalizada, 'favicon' => SitioDefaults::FAVICON_URL],
            'borrador' => ['logo' => $personalizada, 'favicon' => SitioDefaults::FAVICON_URL],
        ]);

        $this->seed(SitioWebSeeder::class);

        $ajuste = SitioAjuste::where('clave', 'identidad')->first();

        $this->assertSame($personalizada, $ajuste->valor['logo']);
        $this->assertSame($personalizada, $ajuste->borrador['logo']);
    }

    public function test_pagina_de_inicio_sirve_logo_y_favicon_de_cloudinary(): void
    {
        $this->get(route('inicio'))
            ->assertOk()
            ->assertSee(SitioDefaults::LOGO_URL, false)
            ->assertSee(SitioDefaults::FAVICON_URL, false);
    }
}
