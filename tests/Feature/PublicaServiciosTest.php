<?php

namespace Tests\Feature;

use App\Models\Servicio;
use App\Models\Sitio\SitioPagina;
use App\Services\Sitio\SitioDefaults;
use App\Services\Sitio\SitioWebService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicaServiciosTest extends TestCase
{
    use RefreshDatabase;

    /**
     * La página pública de servicios responde HTTP 200 en GET /nuestros-servicios.
     */
    public function test_servicios_returns_http_200(): void
    {
        $this->get('/nuestros-servicios')->assertStatus(200);
    }

    /**
     * La vista muestra el titular, el breadcrumb y el encabezado de la sección.
     */
    public function test_servicios_renders_heading_and_breadcrumb(): void
    {
        $response = $this->get('/nuestros-servicios');

        $response->assertSee('Nuestros servicios');
        $response->assertSee('Inicio');
        $response->assertSee('¿Qué necesita tu auto?');
    }

    /**
     * Feature: servicios-web, Property 1: solo muestra activos ordenados con precio.
     */
    public function test_servicios_muestra_solo_activos_ordenados_con_precio(): void
    {
        Servicio::factory()->create(['nombre' => 'Cambio de aceite', 'orden' => 2, 'precio' => 45.00, 'activo' => true]);
        Servicio::factory()->create(['nombre' => 'Lavado general', 'orden' => 1, 'precio' => 25.00, 'activo' => true]);
        Servicio::factory()->create(['nombre' => 'Retiro de manchas', 'orden' => 0, 'precio' => 999.00, 'activo' => false]);

        $response = $this->get('/nuestros-servicios');

        $response->assertStatus(200);
        $response->assertSeeInOrder(['LAVADO GENERAL', 'CAMBIO DE ACEITE']);
        $response->assertSee('S/ 25.00');
        $response->assertSee('S/ 45.00');
        $response->assertDontSee('Retiro de manchas');
    }

    /**
     * Feature: servicios-web, Propiedad 1: estado vacío sin servicios activos.
     */
    public function test_servicios_estado_vacio_sin_activos(): void
    {
        Servicio::factory()->create(['activo' => false]);

        $this->get('/nuestros-servicios')
            ->assertStatus(200)
            ->assertSee('Aún no tenemos servicios disponibles.');
    }

    /**
     * El título de la sección proviene del documento del editor de sitio.
     */
    public function test_servicios_usar_titulo_desde_el_panel(): void
    {
        $documento = SitioDefaults::pagina('servicios');
        $documento['seccion']['titulo'] = 'Cuidado con especialistas';

        SitioPagina::create([
            'slug' => 'servicios',
            'nombre' => 'Servicios',
            'publicado' => $documento,
            'borrador' => $documento,
            'version' => 1,
            'publicado_en' => now(),
        ]);

        app(SitioWebService::class)->olvidarCache('servicios', 1);

        $this->get('/nuestros-servicios')
            ->assertStatus(200)
            ->assertSee('Cuidado con especialistas');
    }

    /**
     * Cada tarjeta incluye el botón que abre el modal y el enlace de WhatsApp
     * con el mensaje del servicio seleccionado.
     */
    public function test_servicios_incluye_modal_y_enlace_de_whatsapp(): void
    {
        Servicio::factory()->create([
            'nombre' => 'Lavado premium',
            'descripcion' => 'Lavado con cera y secado a mano.',
            'precio' => 35.00,
            'activo' => true,
        ]);

        $numero = preg_replace('/\D+/', '', (string) config('carwash.telefono_whatsapp'));
        $mensaje = rawurlencode('Hola, quiero información sobre el servicio Lavado premium (S/ 35.00).');

        $response = $this->get('/nuestros-servicios');

        $response->assertOk()
            // Modal único reutilizable.
            ->assertSee('data-servicio-modal', false)
            ->assertSee('data-servicio-modal-panel', false)
            ->assertSee('data-servicio-modal-imagen', false)
            ->assertSee('data-servicio-modal-wa', false)
            // Disparador con los datos del servicio.
            ->assertSee('data-servicio-open', false)
            ->assertSee('data-servicio-nombre="Lavado premium"', false)
            ->assertSee('data-servicio-precio="S/ 35.00"', false)
            ->assertSee('data-servicio-descripcion="Lavado con cera y secado a mano."', false)
            // La descripción vive solo en el modal; la card no la muestra.
            ->assertDontSee('>Lavado con cera y secado a mano.<', false)
            // Enlace wa.me con mensaje prellenado y número configurado.
            ->assertSee('https://wa.me/'.$numero.'?text='.$mensaje, false)
            ->assertSee('Consultar por WhatsApp');
    }

    /**
     * El enlace "Servicios" de la navegación apunta a la ruta pública /servicios.
     */
    public function test_nav_servicios_links_to_public_route(): void
    {
        $this->get('/')->assertSee(route('publica.servicios'), false);
    }
}
