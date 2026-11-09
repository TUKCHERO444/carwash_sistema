<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\User;
use Faker\Factory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Filtros del listado de productos: categoría, estado, destino y cantidad de
 * stock.
 *
 * Feature: productos-filtros-listado
 */
class ProductoFiltrosTest extends TestCase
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

    private function categoria(string $nombre): Categoria
    {
        return Categoria::create(['nombre' => $nombre]);
    }

    private function producto(array $atributos = []): Producto
    {
        return Producto::factory()->create(array_merge([
            'nombre' => 'Producto '.fake()->unique()->numerify('###'),
            'activo' => true,
            'destino' => 'comercial',
        ], $atributos));
    }

    /**
     * Producto con existencias y ciclo de inventario explícitos.
     *
     * `inventario` es el stock registrado en la última compra o ajuste y
     * sirve de referencia para la alerta del 75 % consumido.
     */
    private function productoConStock(string $nombre, int $stock, int $inventario): Producto
    {
        return $this->producto([
            'nombre' => $nombre,
            'stock' => $stock,
            'inventario' => $inventario,
        ]);
    }

    public function test_listado_sin_filtros_muestra_todos_los_productos(): void
    {
        $producto = $this->producto(['nombre' => 'Shampoo sin filtro']);

        $this->get(route('productos.index'))
            ->assertOk()
            ->assertSee('Shampoo sin filtro')
            ->assertSee('id="filtro-categoria"', false)
            ->assertSee('id="filtro-estado"', false)
            ->assertSee('id="filtro-destino"', false)
            ->assertSee('id="filtro-stock"', false)
            ->assertSee('Todas las categorías')
            ->assertSee('Todos los estados')
            ->assertSee('Todos los destinos')
            ->assertSee('Todo el stock');

        $this->assertDatabaseHas('productos', ['id' => $producto->id]);
    }

    public function test_filtra_por_categoria(): void
    {
        $categoria = $this->categoria('Ceras y pulidos');
        $otraCategoria = $this->categoria('Jabones');
        $enCategoria = $this->producto(['nombre' => 'Cera premium', 'categoria_id' => $categoria->id]);
        $fuera = $this->producto(['nombre' => 'Jabón neutro', 'categoria_id' => $otraCategoria->id]);

        $this->get(route('productos.index', ['categoria_id' => $categoria->id]))
            ->assertOk()
            ->assertSee('Cera premium')
            ->assertDontSee('Jabón neutro');

        $this->assertDatabaseHas('productos', ['id' => $enCategoria->id]);
        $this->assertDatabaseHas('productos', ['id' => $fuera->id]);
    }

    public function test_filtra_por_estado_activo(): void
    {
        $this->producto(['nombre' => 'Producto vigente', 'activo' => true]);
        $this->producto(['nombre' => 'Producto retirado', 'activo' => false]);

        $this->get(route('productos.index', ['estado' => 'activo']))
            ->assertOk()
            ->assertSee('Producto vigente')
            ->assertDontSee('Producto retirado');
    }

    public function test_filtra_por_estado_inactivo(): void
    {
        $this->producto(['nombre' => 'Producto vigente', 'activo' => true]);
        $this->producto(['nombre' => 'Producto retirado', 'activo' => false]);

        $this->get(route('productos.index', ['estado' => 'inactivo']))
            ->assertOk()
            ->assertSee('Producto retirado')
            ->assertDontSee('Producto vigente');
    }

    public function test_filtra_por_destino(): void
    {
        $this->producto(['nombre' => 'Insumo de lavado', 'destino' => 'consumo_interno']);
        $this->producto(['nombre' => 'Producto de vitrina', 'destino' => 'comercial']);

        $this->get(route('productos.index', ['destino' => 'consumo_interno']))
            ->assertOk()
            ->assertSee('Insumo de lavado')
            ->assertDontSee('Producto de vitrina');
    }

    public function test_listado_muestra_el_filtro_de_stock_con_sus_tres_estados(): void
    {
        $this->get(route('productos.index'))
            ->assertOk()
            ->assertSee('id="filtro-stock"', false)
            ->assertSee('Todo el stock')
            ->assertSee('Stock normal')
            ->assertSee('Stock bajo')
            ->assertSee('Sin stock');
    }

    public function test_filtra_por_stock_normal(): void
    {
        $this->productoConStock('Normal con ciclo intacto', 10, 10);
        $this->productoConStock('Normal sin ciclo de referencia', 5, 0);
        $this->productoConStock('Bajo con 75 por ciento consumido', 2, 10);
        $this->productoConStock('Agotado del filtro normal', 0, 10);

        $this->get(route('productos.index', ['stock' => 'normal']))
            ->assertOk()
            ->assertSee('Normal con ciclo intacto')
            ->assertSee('Normal sin ciclo de referencia')
            ->assertDontSee('Bajo con 75 por ciento consumido')
            ->assertDontSee('Agotado del filtro normal');
    }

    public function test_filtra_por_stock_bajo(): void
    {
        $this->productoConStock('Bajo exacto en el umbral', 25, 100);
        $this->productoConStock('Casi bajo un paso antes', 26, 100);
        $this->productoConStock('Bajo sin ciclo de referencia', 3, 0);
        $this->productoConStock('Agotado del filtro bajo', 0, 100);

        $this->get(route('productos.index', ['stock' => 'bajo']))
            ->assertOk()
            ->assertSee('Bajo exacto en el umbral')
            ->assertDontSee('Casi bajo un paso antes')
            ->assertDontSee('Bajo sin ciclo de referencia')
            ->assertDontSee('Agotado del filtro bajo');
    }

    public function test_filtra_por_sin_stock(): void
    {
        $this->productoConStock('Agotado con ciclo', 0, 10);
        $this->productoConStock('Agotado sin ciclo', 0, 0);
        $this->productoConStock('Con existencias para sin stock', 1, 10);

        $this->get(route('productos.index', ['stock' => 'sin_stock']))
            ->assertOk()
            ->assertSee('Agotado con ciclo')
            ->assertSee('Agotado sin ciclo')
            ->assertDontSee('Con existencias para sin stock');
    }

    public function test_stock_bajo_respeta_el_umbral_del_75_por_ciento_del_inventario(): void
    {
        $faker = Factory::create();
        $faker->seed(20261106);

        for ($i = 0; $i < 25; $i++) {
            $inventario = $faker->numberBetween(0, 120);
            $stock = $faker->numberBetween(0, $inventario + 20);

            $producto = $this->productoConStock("Umbral 75 producto {$i}", $stock, $inventario);

            $ids = collect(
                $this->getJson(route('productos.buscar', [
                    'q' => $producto->nombre,
                    'stock' => 'bajo',
                ]))->assertOk()->json('productos')
            )->pluck('id');

            $esperado = $stock > 0
                && $inventario > 0
                && ($inventario - $stock) >= (int) ceil($inventario * 0.75);

            $this->assertSame(
                $esperado,
                $ids->contains($producto->id),
                "Falló en la iteración {$i}: inventario={$inventario}, stock={$stock}"
            );
        }
    }

    public function test_combina_el_filtro_de_stock_con_los_demas(): void
    {
        $categoria = $this->categoria('Combos de stock');

        $this->producto([
            'nombre' => 'Combo stock bajo activo',
            'categoria_id' => $categoria->id,
            'activo' => true,
            'destino' => 'comercial',
            'stock' => 1,
            'inventario' => 10,
        ]);
        $this->producto([
            'nombre' => 'Combo stock bajo inactivo',
            'categoria_id' => $categoria->id,
            'activo' => false,
            'destino' => 'comercial',
            'stock' => 1,
            'inventario' => 10,
        ]);
        $this->producto([
            'nombre' => 'Combo stock normal activo',
            'categoria_id' => $categoria->id,
            'activo' => true,
            'destino' => 'comercial',
            'stock' => 10,
            'inventario' => 10,
        ]);

        $this->get(route('productos.index', [
            'categoria_id' => $categoria->id,
            'estado' => 'activo',
            'stock' => 'bajo',
        ]))
            ->assertOk()
            ->assertSee('Combo stock bajo activo')
            ->assertDontSee('Combo stock bajo inactivo')
            ->assertDontSee('Combo stock normal activo');
    }

    public function test_combina_los_tres_filtros(): void
    {
        $categoria = $this->categoria('Combos');
        $this->producto([
            'nombre' => 'Combo que coincide',
            'categoria_id' => $categoria->id,
            'activo' => true,
            'destino' => 'consumo_interno',
        ]);
        $this->producto([
            'nombre' => 'Combo inactivo',
            'categoria_id' => $categoria->id,
            'activo' => false,
            'destino' => 'consumo_interno',
        ]);
        $this->producto([
            'nombre' => 'Combo comercial',
            'categoria_id' => $categoria->id,
            'activo' => true,
            'destino' => 'comercial',
        ]);

        $this->get(route('productos.index', [
            'categoria_id' => $categoria->id,
            'estado' => 'activo',
            'destino' => 'consumo_interno',
        ]))
            ->assertOk()
            ->assertSee('Combo que coincide')
            ->assertDontSee('Combo inactivo')
            ->assertDontSee('Combo comercial');
    }

    public function test_los_combos_se_generan_desde_los_catalogos_vigentes(): void
    {
        $categoria = $this->categoria('Categoría dinámica única');

        $this->get(route('productos.index'))
            ->assertOk()
            // Categoría leída de la base de datos.
            ->assertSee('Categoría dinámica única')
            // Estados y destinos leídos del modelo.
            ->assertSee('Activos')
            ->assertSee('Inactivos')
            ->assertSee('Comercialización / Operación')
            ->assertSee('Consumo interno');

        $this->assertDatabaseHas('categorias', ['id' => $categoria->id]);
    }

    public function test_valores_de_filtro_desconocidos_se_ignoran(): void
    {
        $this->producto(['nombre' => 'Producto visible', 'activo' => true]);

        $this->get(route('productos.index', [
            'estado' => 'estado-inventado',
            'destino' => 'destino-inventado',
            'stock' => 'stock-inventado',
        ]))
            ->assertOk()
            ->assertSee('Producto visible');
    }

    public function test_paginacion_conserva_los_filtros(): void
    {
        $categoria = $this->categoria('Paginada');

        foreach (range(1, 12) as $i) {
            $this->producto([
                'nombre' => "Producto paginado {$i}",
                'categoria_id' => $categoria->id,
            ]);
        }

        $this->get(route('productos.index', ['categoria_id' => $categoria->id]))
            ->assertOk()
            ->assertSee('categoria_id='.$categoria->id, false);
    }

    public function test_busqueda_ajax_respeta_los_filtros_activos(): void
    {
        $categoria = $this->categoria('Búsqueda filtrada');
        $this->producto([
            'nombre' => 'Shampoo filtrado',
            'categoria_id' => $categoria->id,
            'activo' => true,
        ]);
        $this->producto([
            'nombre' => 'Shampoo inactivo',
            'categoria_id' => $categoria->id,
            'activo' => false,
        ]);

        $this->getJson(route('productos.buscar', [
            'q' => 'Shampoo',
            'categoria_id' => $categoria->id,
            'estado' => 'activo',
        ]))
            ->assertOk()
            ->assertJsonCount(1, 'productos')
            ->assertJsonPath('productos.0.nombre', 'Shampoo filtrado');
    }

    public function test_busqueda_ajax_respeta_el_filtro_de_stock(): void
    {
        $this->productoConStock('Shampoo agotado', 0, 10);
        $this->productoConStock('Shampoo disponible', 10, 10);

        $this->getJson(route('productos.buscar', [
            'q' => 'Shampoo',
            'stock' => 'sin_stock',
        ]))
            ->assertOk()
            ->assertJsonCount(1, 'productos')
            ->assertJsonPath('productos.0.nombre', 'Shampoo agotado');
    }
}
