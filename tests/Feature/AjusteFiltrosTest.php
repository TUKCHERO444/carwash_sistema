<?php

namespace Tests\Feature;

use App\Models\AjusteInventario;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Filtros y búsqueda del listado de ajustes de inventario.
 *
 * Feature: filtros-busqueda-listados, Requirement 13
 */
class AjusteFiltrosTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private User $otroUsuario;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::firstOrCreate(['name' => 'acceso-ajustes', 'guard_name' => 'web']);

        $this->user = User::factory()->create(['name' => 'Jefe de almacén']);
        $this->user->givePermissionTo('acceso-ajustes');

        $this->otroUsuario = User::factory()->create(['name' => 'Auxiliar de almacén']);

        $this->actingAs($this->user);
    }

    private function producto(string $nombre = 'Producto ajuste'): Producto
    {
        return Producto::factory()->conExistencias(10)->create(['nombre' => $nombre]);
    }

    /**
     * @param  array<int, Producto>  $productos
     */
    private function ajuste(array $atributos = [], array $productos = []): AjusteInventario
    {
        $ajuste = AjusteInventario::create(array_merge([
            'correlativo' => 'AJU-'.strtoupper(uniqid()),
            'tipo' => 'positivo',
            'motivo' => 'Corrección de conteo',
            'observaciones' => null,
            'user_id' => $this->user->id,
        ], $atributos));

        foreach ($productos as $producto) {
            $ajuste->productos()->attach($producto->id, [
                'cantidad' => 1,
                'stock_antes' => 10,
                'stock_despues' => 11,
            ]);
        }

        return $ajuste;
    }

    public function test_listado_muestra_filtros_y_ajustes(): void
    {
        $this->ajuste(['correlativo' => 'AJU-0001', 'motivo' => 'Conteo inicial']);

        $this->get(route('ajustes.index'))
            ->assertOk()
            ->assertSee('AJU-0001')
            ->assertSee('Conteo inicial')
            ->assertSee('id="buscador-ajustes"', false)
            ->assertSee('id="ajustes-filtros"', false)
            ->assertSee('id="ajustes-tbody"', false);
    }

    public function test_busca_por_correlativo_motivo_observaciones_y_producto(): void
    {
        $producto = $this->producto('Filtro de aceite');
        $this->ajuste([
            'correlativo' => 'AJU-BUSCAR',
            'motivo' => 'Motivo singular',
            'observaciones' => 'Observación singular',
        ], [$producto]);

        foreach (['AJU-BUSCAR', 'Motivo singular', 'Observación singular', 'Filtro de aceite'] as $termino) {
            $this->get(route('ajustes.index', ['q' => $termino]))
                ->assertOk()
                ->assertSee('AJU-BUSCAR')
                ->assertDontSee('AJU-OTRO');
        }
    }

    public function test_filtra_por_tipo_usuario_y_producto(): void
    {
        $producto = $this->producto();
        $otroProducto = $this->producto('Otro producto');

        $positivo = $this->ajuste([
            'correlativo' => 'AJU-POSITIVO',
            'tipo' => 'positivo',
        ], [$producto]);

        $danio = $this->ajuste([
            'correlativo' => 'AJU-DANIO',
            'tipo' => 'daño',
            'user_id' => $this->otroUsuario->id,
        ], [$otroProducto]);

        $this->get(route('ajustes.index', ['tipo' => 'daño']))
            ->assertOk()
            ->assertSee('AJU-DANIO')
            ->assertDontSee('AJU-POSITIVO');

        $this->get(route('ajustes.index', ['usuario_id' => $this->otroUsuario->id]))
            ->assertOk()
            ->assertSee('AJU-DANIO')
            ->assertDontSee('AJU-POSITIVO');

        $this->get(route('ajustes.index', ['producto_id' => $producto->id]))
            ->assertOk()
            ->assertSee('AJU-POSITIVO')
            ->assertDontSee('AJU-DANIO');
    }

    public function test_tipo_desconocido_se_trata_como_sin_filtro(): void
    {
        $this->ajuste(['correlativo' => 'AJU-VISIBLE', 'tipo' => 'positivo']);

        $this->get(route('ajustes.index', ['tipo' => 'tipo_inventado']))
            ->assertOk()
            ->assertSee('AJU-VISIBLE');
    }

    public function test_filtra_por_rango_de_fechas_y_ordena(): void
    {
        $reciente = $this->ajuste(['correlativo' => 'AJU-RECIENTE']);
        $antiguo = $this->ajuste(['correlativo' => 'AJU-ANTIGUO']);

        $antiguo->forceFill([
            'created_at' => now()->subDays(10),
            'updated_at' => now()->subDays(10),
        ])->saveQuietly();

        $this->get(route('ajustes.index', [
            'desde' => now()->toDateString(),
            'hasta' => now()->toDateString(),
        ]))
            ->assertOk()
            ->assertSee('AJU-RECIENTE')
            ->assertDontSee('AJU-ANTIGUO');

        $this->get(route('ajustes.index', ['orden' => 'antiguos']))
            ->assertOk()
            ->assertSeeInOrder(['AJU-ANTIGUO', 'AJU-RECIENTE']);
    }

    public function test_busqueda_ajax_devuelve_solo_html(): void
    {
        $this->ajuste(['correlativo' => 'AJU-AJAX', 'motivo' => 'Ajuste buscable']);

        $this->getJson(route('ajustes.buscar', ['q' => 'Ajuste buscable']))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('total', 1)
            ->assertJsonPath('mostrados', 1)
            ->assertJsonPath('truncado', false)
            ->assertJsonStructure(['html', 'total', 'mostrados', 'truncado'])
            ->assertJsonMissingPath('html_tarjetas');
    }

    public function test_busqueda_ajax_requiere_permiso(): void
    {
        $sinPermiso = User::factory()->create();
        $this->actingAs($sinPermiso);

        $this->getJson(route('ajustes.buscar'))->assertForbidden();
    }

    public function test_paginacion_conserva_los_filtros(): void
    {
        foreach (range(1, 12) as $i) {
            $this->ajuste([
                'correlativo' => 'AJU-PAG-'.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'tipo' => 'positivo',
            ]);
        }

        $this->get(route('ajustes.index', ['tipo' => 'positivo', 'page' => 2]))
            ->assertOk()
            ->assertSee('tipo=positivo', false);
    }
}
