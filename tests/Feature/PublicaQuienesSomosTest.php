<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicaQuienesSomosTest extends TestCase
{
    use RefreshDatabase;

    /**
     * La página pública "¿Quiénes somos?" responde HTTP 200 en GET /quienes-somos.
     */
    public function test_quienes_somos_returns_http_200(): void
    {
        $this->get('/quienes-somos')->assertStatus(200);
    }

    /**
     * La vista muestra el titular, el breadcrumb y las secciones principales.
     */
    public function test_quienes_somos_renders_heading_and_breadcrumb(): void
    {
        $response = $this->get('/quienes-somos');

        $response->assertSee('¿Quiénes somos?');
        $response->assertSee('Inicio');
        $response->assertSee('Nuestra misión');
        $response->assertSee('Nuestra visión');
        $response->assertSee('Nuestros valores');
    }

    /**
     * La sección de valores renderiza las tarjetas placeholder.
     */
    public function test_quienes_somos_renders_valores(): void
    {
        $response = $this->get('/quienes-somos');

        foreach (['Calidad', 'Honestidad', 'Puntualidad', 'Cercanía'] as $titulo) {
            $response->assertSee($titulo);
        }
    }

    /**
     * Misión y visión se ilustran con fotos de Cloudinary optimizadas,
     * etiquetas didácticas y revelado lateral.
     */
    public function test_mision_y_vision_muestran_imagenes_y_etiquetas(): void
    {
        $response = $this->get('/quienes-somos');

        $response->assertOk()
            ->assertSee('c_scale,w_900,q_auto,f_auto', false)
            ->assertSee('01 · Hoy')
            ->assertSee('02 · Hacia dónde vamos')
            ->assertSee('detallando el interior de un vehículo')
            ->assertSee('después del pulido')
            ->assertSee('data-cw-anim="left"', false)
            ->assertSee('data-cw-anim="right"', false)
            ->assertSee('Cada vehículo que entra a nuestro local lo tratamos como si fuera nuestro.');
    }

    /**
     * Si no hay imágenes configuradas, las fichas siguen siendo legibles
     * (sin cabecera gráfica) y la sección no se rompe.
     */
    public function test_mision_y_vision_funcionan_sin_imagenes_configuradas(): void
    {
        config([
            'carwash.quienes_somos.imagen_mision' => null,
            'carwash.quienes_somos.imagen_vision' => null,
        ]);

        $response = $this->get('/quienes-somos');

        $response->assertOk()
            ->assertDontSee('aspect-[16/10]', false)
            ->assertSee('Nuestra misión')
            ->assertSee('Nuestra visión');
    }

    /**
     * La sección "Nuestro equipo" muestra las 4 fichas con nombre, rol,
     * foto optimizada y el enlace de WhatsApp.
     */
    public function test_quienes_somos_muestra_el_equipo_con_roles_y_whatsapp(): void
    {
        $response = $this->get('/quienes-somos');

        $response->assertOk()
            ->assertSee('Las manos detrás del brillo')
            ->assertSee('Isaac Muro')
            ->assertSee('Lavador y detallista')
            ->assertSee('Emmanuel Carrero')
            ->assertSee('Cambio de aceite')
            ->assertSee('Isabella Guardado')
            ->assertSee('Pulido y encerado')
            ->assertSee('Juan Diego Feliciano')
            ->assertSee('Detallado de interiores')
            ->assertSee('c_fill,g_face,w_240,h_240,q_auto,f_auto', false)
            ->assertSee('https://wa.me/', false)
            ->assertSee('quiero%20agendar%20un%20servicio', false);

        $this->assertSame(
            4,
            substr_count($response->getContent(), 'data-equipo-item'),
            'La sección de equipo debe renderizar exactamente 4 fichas.'
        );
    }

    /**
     * El enlace "¿Quiénes somos?" de la navegación apunta a la ruta pública /quienes-somos.
     */
    public function test_nav_quienes_somos_links_to_public_route(): void
    {
        $this->get('/')->assertSee(route('publica.quienes-somos'), false);
    }
}
