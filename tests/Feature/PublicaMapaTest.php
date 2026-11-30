<?php

namespace Tests\Feature;

use App\Models\Sitio\SitioAjuste;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Mapa de ubicación del sitio público (Leaflet + OpenStreetMap).
 */
class PublicaMapaTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_pie_muestra_un_mapa_referencial(): void
    {
        $respuesta = $this->get('/');

        $respuesta->assertOk()
            ->assertSee('Ubícanos')
            ->assertSee('data-mapa-leaflet', false)
            ->assertSee('data-zoom="15"', false)
            ->assertSee('h-56 sm:h-64', false)
            ->assertSee(config('carwash.direccion'));

        // La CSP debe permitir los tiles de OpenStreetMap que usa Leaflet.
        $this->assertStringContainsString(
            'https://*.tile.openstreetmap.org',
            $respuesta->headers->get('Content-Security-Policy')
        );
    }

    public function test_contacto_muestra_direccion_y_mapa_ampliado_debajo_del_formulario(): void
    {
        $this->get('/cotiza')
            ->assertOk()
            ->assertSeeInOrder(['Enviar por WhatsApp', 'Cómo llegar', 'Dirección'], false)
            ->assertSee('h-[420px] sm:h-[480px]', false)
            ->assertSee('data-zoom="17"', false)
            ->assertSee('data-lat="-6.788', false)
            ->assertSee('data-lng="-79.871', false);
    }

    public function test_el_mapa_usa_las_coordenadas_del_enlace_guardado(): void
    {
        SitioAjuste::create([
            'clave' => 'contacto',
            'valor' => [
                'direccion' => 'Av. Prueba 123, Chiclayo',
                'mapa' => 'https://www.google.com/maps/@-6.700000,-79.800000,17z',
            ],
        ]);

        $this->get('/cotiza')
            ->assertOk()
            ->assertSee('Av. Prueba 123, Chiclayo')
            ->assertSee('data-lat="-6.7"', false)
            ->assertSee('data-lng="-79.8"', false);
    }
}
