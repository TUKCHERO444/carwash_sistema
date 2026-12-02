<?php

namespace Tests\Feature;

use App\Models\Marca;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Extensiones del listado de productos: marca, orden, foto, precio incoherente,
 * contador real de la búsqueda AJAX y coherencia de `sin_stock`.
 *
 * Feature: filtros-busqueda-listados, Requirement 15
 */
class ProductoFiltrosOla2Test extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::firstOrCreate(['name' => 'acceso-inventario', 'guard_name' => 'web']);

        $this->user = User::factory()->create();
        $this->user->givePermissionTo('acceso-inventario');
        $this->actingAs($this->user);
    }

    private function producto(string $nombre, array $atributos = []): Producto
    {
        return Producto::factory()->create(array_merge([
            'nombre' => $nombre,
            'activo' => true,
            'destino' => 'comercial',
        ], $atributos));
    }

    public function test_filtra_por_marca(): void
    {
        $marca = Marca::create(['nombre' => 'Marca Filtro']);
        $otraMarca = Marca::create(['nombre' => 'Marca Descartada']);

        $elegido = $this->producto('Producto con marca', ['marca_id' => $marca->id]);
        $descartado = $this->producto('Producto de otra marca', ['marca_id' => $otraMarca->id]);

        $this->get(route('productos.index', ['marca_id' => $marca->id]))
            ->assertOk()
            ->assertSee('Producto con marca')
            ->assertDontSee('Producto de otra marca');

        $this->getJson(route('productos.buscar', ['marca_id' => $marca->id]))
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('productos.0.nombre', 'Producto con marca')
            ->assertJsonPath('productos.0.marca', 'Marca Filtro');
    }

    public function test_ordena_por_stock_y_por_precio(): void
    {
        $this->producto('Producto stock bajo', ['stock' => 1, 'inventario' => 10]);
        $this->producto('Producto stock alto', ['stock' => 90, 'inventario' => 100]);
        $this->producto('Producto precio bajo', ['precio_compra' => 10, 'precio_venta' => 20]);
        $this->producto('Producto precio alto', ['precio_compra' => 100, 'precio_venta' => 500]);

        $this->get(route('productos.index', ['orden' => 'stock_desc']))
            ->assertOk()
            ->assertSeeInOrder(['Producto stock alto', 'Producto stock bajo']);

        $this->get(route('productos.index', ['orden' => 'precio_desc']))
            ->assertOk()
            ->assertSeeInOrder(['Producto precio alto', 'Producto precio bajo']);
    }

    public function test_filtra_por_foto(): void
    {
        $conFoto = $this->producto('Producto con foto', ['foto' => 'https://example.com/foto.jpg']);
        $sinFoto = $this->producto('Producto sin foto', ['foto' => null]);

        $this->get(route('productos.index', ['foto' => 'con_foto']))
            ->assertOk()
            ->assertSee('Producto con foto')
            ->assertDontSee('Producto sin foto');

        $this->get(route('productos.index', ['foto' => 'sin_foto']))
            ->assertOk()
            ->assertSee('Producto sin foto')
            ->assertDontSee('Producto con foto');

        $this->getJson(route('productos.buscar', ['foto' => 'sin_foto']))
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('productos.0.nombre', 'Producto sin foto');
    }

    public function test_filtra_por_precio_incoherente(): void
    {
        $incoherente = $this->producto('Producto con pérdida', [
            'precio_compra' => 100,
            'precio_venta' => 50,
        ]);

        $coherente = $this->producto('Producto con margen', [
            'precio_compra' => 50,
            'precio_venta' => 80,
        ]);

        $this->get(route('productos.index', ['precio_incoherente' => '1']))
            ->assertOk()
            ->assertSee('Producto con pérdida')
            ->assertDontSee('Producto con margen');

        $this->getJson(route('productos.buscar', ['precio_incoherente' => '1']))
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('productos.0.nombre', 'Producto con pérdida')
            // La búsqueda AJAX debe poder pintar el badge de precio incoherente.
            ->assertJsonPath('productos.0.precio_incoherente', true);

        $this->get(route('productos.index', ['precio_incoherente' => 'coherente']))
            ->assertOk()
            ->assertSee('Producto con margen')
            ->assertDontSee('Producto con pérdida');
    }

    public function test_busqueda_ajax_expone_total_real_mostrados_y_truncado(): void
    {
        foreach (range(1, 25) as $i) {
            $this->producto('Busqueda masiva '.str_pad((string) $i, 2, '0', STR_PAD_LEFT));
        }

        $this->getJson(route('productos.buscar', ['q' => 'Busqueda masiva']))
            ->assertOk()
            ->assertJsonPath('total', 25)
            ->assertJsonPath('mostrados', 20)
            ->assertJsonPath('truncado', true)
            ->assertJsonCount(20, 'productos');
    }

    public function test_sin_stock_incluye_stock_negativo_y_coincide_con_esta_agotado(): void
    {
        $negativo = $this->producto('Producto agotado heredado', [
            'stock' => -2,
            'inventario' => 5,
        ]);

        $this->assertTrue($negativo->estaAgotado());

        $this->get(route('productos.index', ['stock' => 'sin_stock']))
            ->assertOk()
            ->assertSee('Producto agotado heredado');

        $json = collect(
            $this->getJson(route('productos.buscar', [
                'q' => 'Producto agotado heredado',
                'stock' => 'sin_stock',
            ]))->assertOk()->json('productos')
        )->firstWhere('id', $negativo->id);

        $this->assertNotNull($json);
        $this->assertTrue($json['sin_stock']);
    }

    public function test_muestra_chips_y_limpiar_filtros(): void
    {
        $marca = Marca::create(['nombre' => 'Marca Chip']);
        $this->producto('Producto con chips', ['marca_id' => $marca->id]);

        $this->get(route('productos.index', ['marca_id' => $marca->id, 'foto' => 'sin_foto']))
            ->assertOk()
            ->assertSee('Limpiar filtros')
            ->assertSee('Limpiar todo')
            ->assertSee('aria-label="Quitar filtro Marca"', false)
            ->assertSee('aria-label="Quitar filtro Foto"', false);
    }

    public function test_listado_expone_el_control_para_colapsar_filtros(): void
    {
        $this->get(route('productos.index'))
            ->assertOk()
            ->assertSee('data-filtros-toggle', false)
            ->assertSee('id="productos-filtros-panel"', false)
            ->assertSee('aria-controls="productos-filtros-panel"', false)
            ->assertSee('data-filtros-count="0"', false);
    }

    public function test_el_control_de_filtros_muestra_el_conteo_activo(): void
    {
        $marca = Marca::create(['nombre' => 'Marca Conteo']);
        $this->producto('Producto con filtro', ['marca_id' => $marca->id]);

        $this->get(route('productos.index', ['marca_id' => $marca->id]))
            ->assertOk()
            ->assertSee('data-filtros-count="1"', false);
    }

    public function test_filas_del_listado_usan_data_confirm_en_eliminar(): void
    {
        $this->producto('Producto a eliminar');

        $this->get(route('productos.index'))
            ->assertOk()
            ->assertSee('data-confirm="¿Estás seguro de que deseas eliminar este producto?"', false)
            ->assertDontSee('onsubmit="return confirm(', false);
    }
}
