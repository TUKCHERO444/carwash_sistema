<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Marca;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Buscadores dinámicos de los listados de categorías y marcas, con el mismo
 * comportamiento del buscador de productos: endpoint JSON con las filas ya
 * renderizadas y barra de búsqueda en el listado.
 */
class BuscadorCategoriasMarcasTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::firstOrCreate(['name' => 'acceso-inventario', 'guard_name' => 'web']);
        $this->user = User::factory()->create();
        $this->user->givePermissionTo('acceso-inventario');
    }

    private function categoria(string $nombre): Categoria
    {
        return Categoria::create(['nombre' => $nombre, 'contador_productos' => 0]);
    }

    private function marca(string $nombre): Marca
    {
        return Marca::create(['nombre' => $nombre]);
    }

    public function test_categorias_buscar_devuelve_solo_las_coincidencias_renderizadas(): void
    {
        $this->categoria('Aceites');
        $this->categoria('Aceites Premium');
        $this->categoria('Filtros');

        $response = $this->actingAs($this->user)
            ->getJson(route('categorias.buscar', ['q' => 'aceites']))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('total', 2);

        $html = $response->json('html');
        $tarjetas = $response->json('html_tarjetas');

        $this->assertStringContainsString('Aceites Premium', $html);
        $this->assertStringNotContainsString('Filtros', $html);
        $this->assertStringContainsString('Aceites Premium', $tarjetas);
        $this->assertStringNotContainsString('Filtros', $tarjetas);
        $this->assertStringContainsString('Editar', $tarjetas);
    }

    public function test_categorias_buscar_sin_texto_devuelve_todas(): void
    {
        $this->categoria('Aceites');
        $this->categoria('Filtros');

        $this->actingAs($this->user)
            ->getJson(route('categorias.buscar'))
            ->assertOk()
            ->assertJsonPath('total', 2);
    }

    public function test_marcas_buscar_devuelve_solo_las_coincidencias_renderizadas(): void
    {
        $bosch = $this->marca('Bosch');
        $this->marca('Shell');
        $this->marca('Bosch Heavy');

        $categoria = $this->categoria('Repuestos');
        Producto::factory()->create([
            'nombre' => 'Filtro Bosch',
            'categoria_id' => $categoria->id,
            'marca_id' => $bosch->id,
        ]);

        $response = $this->actingAs($this->user)
            ->getJson(route('marcas.buscar', ['q' => 'bosch']))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('total', 2);

        $html = $response->json('html');
        $tarjetas = $response->json('html_tarjetas');

        $this->assertStringContainsString('Bosch', $html);
        $this->assertStringNotContainsString('Shell', $html);
        $this->assertStringContainsString('Bosch', $tarjetas);
        $this->assertStringNotContainsString('Shell', $tarjetas);
    }

    public function test_los_listados_incluyen_la_barra_de_busqueda(): void
    {
        $this->categoria('Aceites');
        $marca = $this->marca('Bosch');

        $this->actingAs($this->user)
            ->get(route('categorias.index'))
            ->assertOk()
            ->assertSee('id="buscador-categorias"', false)
            ->assertSee('data-buscar-url="'.route('categorias.buscar').'"', false)
            ->assertSee('id="categorias-tbody"', false)
            ->assertSee('id="categorias-cards"', false)
            ->assertSee('id="categorias-no-results"', false);

        $this->actingAs($this->user)
            ->get(route('marcas.index'))
            ->assertOk()
            ->assertSee('id="buscador-marcas"', false)
            ->assertSee('data-buscar-url="'.route('marcas.buscar').'"', false)
            ->assertSee('id="marcas-tbody"', false)
            ->assertSee('id="marcas-cards"', false)
            ->assertSee('id="marcas-no-results"', false)
            ->assertSee($marca->nombre);
    }

    public function test_las_busquedas_requieren_permiso_de_inventario(): void
    {
        $sinPermiso = User::factory()->create();

        $this->actingAs($sinPermiso)
            ->getJson(route('categorias.buscar', ['q' => 'x']))
            ->assertStatus(403);

        $this->actingAs($sinPermiso)
            ->getJson(route('marcas.buscar', ['q' => 'x']))
            ->assertStatus(403);
    }
}
