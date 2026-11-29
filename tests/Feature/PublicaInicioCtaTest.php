<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Franja de invitación de la portada (reemplaza al antiguo boletín):
 * deriva a servicios, productos y WhatsApp.
 */
class PublicaInicioCtaTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_portada_muestra_la_franja_con_servicios_productos_y_whatsapp(): void
    {
        $numero = preg_replace('/\D+/', '', (string) config('carwash.telefono_whatsapp'));

        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('Tu auto merece lo mejor')
            ->assertSee('Ver servicios')
            ->assertSee('Ver productos')
            ->assertSee('Escríbenos')
            ->assertSee(route('publica.servicios'), false)
            ->assertSee(route('publica.productos'), false)
            ->assertSee('https://wa.me/'.$numero, false);
    }

    public function test_la_portada_ya_no_muestra_el_boletin(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertDontSee('Boletín El Chinito')
            ->assertDontSee('Suscribirse')
            ->assertDontSee('newsletter-email', false);
    }

    /**
     * El hero usa un clip de pulido como fondo (Pexels, 720p, 30 fps).
     */
    public function test_el_hero_usa_video_de_fondo(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Brillo y cuidado profesional para tu vehículo')
            ->assertSee('6159207-hd_1280_720_30fps.mp4', false)
            ->assertSee('data-bg-video', false);
    }

    /**
     * La franja usa un video de fondo (Pexels, 720p, 30 fps) sin autoplay
     * en el HTML para respetar prefers-reduced-motion, y la CSP lo permite.
     */
    public function test_la_franja_usa_video_de_fondo_permitido_por_la_csp(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('data-bg-video', false)
            ->assertSee('4863282-hd_1280_720_30fps.mp4', false)
            ->assertSee('preload="metadata"', false)
            ->assertDontSee('autoplay', false);

        $csp = $response->headers->get('Content-Security-Policy');

        $this->assertStringContainsString("media-src 'self' https://videos.pexels.com", $csp);
    }
}
