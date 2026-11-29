<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Marca;
use App\Models\Producto;
use App\Models\Servicio;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Búsqueda pública del navbar: JSON para el panel dinámico y vista HTML de
 * respaldo, además de los enlaces a detalle de producto y servicios.
 */
class PublicaBusquedaTest extends TestCase
{
    use RefreshDatabase;

    public function test_busqueda_json_devuelve_productos_y_servicios_activos(): void
    {
        $categoria = Categoria::create(['nombre' => 'Lavado']);
        $marca = Marca::create(['nombre' => 'Carpro']);

        $producto = Producto::factory()->create([
            'categoria_id' => $categoria->id,
            'marca_id' => $marca->id,
            'nombre' => 'Lavado Cerámico Carpro',
            'precio_venta' => 25.5,
            'foto' => 'https://res.cloudinary.com/demo/image/upload/v1/producto.jpg',
            'activo' => true,
        ]);

        Producto::factory()->create([
            'categoria_id' => $categoria->id,
            'marca_id' => $marca->id,
            'nombre' => 'Lavado inactivo',
            'activo' => false,
        ]);

        $servicio = Servicio::factory()->create([
            'nombre' => 'Lavado premium',
            'precio' => 40,
            'imagen' => 'https://res.cloudinary.com/demo/image/upload/v1/servicio.jpg',
            'activo' => true,
        ]);

        Servicio::factory()->create([
            'nombre' => 'Lavado premium inactivo',
            'activo' => false,
        ]);

        $response = $this->getJson('/buscar?q=lavado');

        $response->assertOk()
            ->assertJsonPath('q', 'lavado')
            ->assertJsonCount(1, 'productos')
            ->assertJsonCount(1, 'servicios')
            ->assertJsonPath('productos.0.nombre', 'Lavado Cerámico Carpro')
            ->assertJsonPath('productos.0.precio', 'S/ 25.50')
            ->assertJsonPath('productos.0.url', route('publica.productos.detalle', [
                'categoria' => $categoria,
                'producto' => $producto,
            ]))
            ->assertJsonPath('servicios.0.nombre', 'Lavado premium')
            ->assertJsonPath('servicios.0.precio', 'S/ 40.00')
            ->assertJsonPath('servicios.0.url', route('publica.servicios', ['servicio' => $servicio->id]));

        $contenido = $response->getContent();

        $this->assertStringContainsString('c_fill,w_120,h_120,q_auto,f_auto', $contenido);
        $this->assertStringNotContainsString('Lavado inactivo', $contenido);
        $this->assertStringNotContainsString('Lavado premium inactivo', $contenido);
    }

    public function test_busqueda_corta_devuelve_listas_vacias(): void
    {
        $this->getJson('/buscar?q=l')
            ->assertOk()
            ->assertJsonPath('productos', [])
            ->assertJsonPath('servicios', []);
    }

    public function test_busqueda_sin_javascript_renderiza_la_vista_de_resultados(): void
    {
        $categoria = Categoria::create(['nombre' => 'Lavado']);
        $marca = Marca::create(['nombre' => 'Carpro']);

        $producto = Producto::factory()->create([
            'categoria_id' => $categoria->id,
            'marca_id' => $marca->id,
            'nombre' => 'Lavado Cerámico Carpro',
            'activo' => true,
        ]);

        Servicio::factory()->create([
            'nombre' => 'Lavado premium',
            'activo' => true,
        ]);

        $response = $this->get('/buscar?q=lavado');

        $response->assertOk()
            ->assertSee('Resultados de búsqueda')
            ->assertSee(mayusculas($producto->nombre))
            ->assertSee('Lavado premium')
            ->assertSee(route('publica.productos'), false);
    }

    public function test_el_navbar_tiene_los_formularios_de_busqueda_conectados(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('action="'.route('publica.buscar').'"', false)
            ->assertSee('data-busqueda', false)
            ->assertSee('data-busqueda-input', false)
            ->assertSee('data-busqueda-panel', false);
    }

    public function test_las_cards_de_servicio_incluyen_su_id_para_abrir_el_modal(): void
    {
        $servicio = Servicio::factory()->create([
            'nombre' => 'Lavado con cera',
            'activo' => true,
        ]);

        $this->get('/nuestros-servicios')
            ->assertOk()
            ->assertSee('id="servicio-'.$servicio->id.'"', false)
            ->assertSee('data-servicio-id="'.$servicio->id.'"', false);
    }
}
