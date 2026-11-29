<?php

namespace Tests\Feature;

use App\Models\Asistencia;
use App\Models\Trabajador;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Filtros y búsqueda del listado de trabajadores.
 *
 * Feature: filtros-busqueda-listados, Requirement 18
 */
class TrabajadorFiltrosTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::firstOrCreate(['name' => 'acceso-trabajadores', 'guard_name' => 'web']);

        $this->user = User::factory()->create();
        $this->user->givePermissionTo('acceso-trabajadores');
        $this->actingAs($this->user);
    }

    private function trabajador(array $atributos = []): Trabajador
    {
        return Trabajador::factory()->create(array_merge([
            'nombre' => 'Trabajador '.fake()->unique()->numerify('####'),
            'apellido_paterno' => 'Quispe',
            'apellido_materno' => 'Rojas',
            'dni' => fake()->unique()->numerify('########'),
            'estado' => true,
            'pago_diario' => 50,
        ], $atributos));
    }

    public function test_listado_muestra_filtros_y_trabajadores(): void
    {
        $trabajador = $this->trabajador(['nombre' => 'Trabajador Visible']);

        $this->get(route('trabajadores.index'))
            ->assertOk()
            ->assertSee('Trabajador Visible')
            ->assertSee('id="buscador-trabajadores"', false)
            ->assertSee('id="trabajadores-filtros"', false)
            ->assertSee('id="trabajadores-tbody"', false)
            ->assertSee('id="trabajadores-cards"', false)
            ->assertSee('data-trabajador-id="'.$trabajador->id.'"', false);
    }

    public function test_busca_por_dni_nombre_y_apellidos(): void
    {
        $this->trabajador([
            'nombre' => 'Rosa',
            'apellido_paterno' => 'Mendoza',
            'apellido_materno' => 'Vargas',
            'dni' => '01234567',
        ]);

        foreach (['01234567', 'Rosa', 'Mendoza Vargas', 'Rosa Mendoza'] as $termino) {
            $this->get(route('trabajadores.index', ['q' => $termino]))
                ->assertOk()
                ->assertSee('Rosa');
        }
    }

    public function test_filtra_por_estado_y_asistencia_de_hoy(): void
    {
        $activo = $this->trabajador(['nombre' => 'Activo Hoy']);
        $inactivo = $this->trabajador(['nombre' => 'Inactivo Sin Marca', 'estado' => false]);
        $sinAsistencia = $this->trabajador(['nombre' => 'Activo Sin Marca']);

        Asistencia::create([
            'trabajador_id' => $activo->id,
            'fecha' => today()->toDateString(),
            'hora_entrada' => '08:00:00',
        ]);

        $this->get(route('trabajadores.index', ['estado' => 'activo']))
            ->assertOk()
            ->assertSee('Activo Hoy')
            ->assertDontSee('Inactivo Sin Marca');

        $this->get(route('trabajadores.index', ['estado' => 'inactivo']))
            ->assertOk()
            ->assertSee('Inactivo Sin Marca')
            ->assertDontSee('Activo Hoy');

        $this->get(route('trabajadores.index', ['asistencia' => 'hoy']))
            ->assertOk()
            ->assertSee('Activo Hoy')
            ->assertDontSee('Activo Sin Marca');

        $this->get(route('trabajadores.index', ['asistencia' => 'sin_asistencia_hoy']))
            ->assertOk()
            ->assertSee('Activo Sin Marca')
            ->assertDontSee('Activo Hoy');
    }

    public function test_filtra_por_pago_y_ordena(): void
    {
        $this->trabajador(['nombre' => 'Jornal Bajo', 'apellido_paterno' => 'Alvarez', 'pago_diario' => 30]);
        $this->trabajador(['nombre' => 'Jornal Alto', 'apellido_paterno' => 'Zapata', 'pago_diario' => 90]);

        $this->get(route('trabajadores.index', ['pago_min' => 50]))
            ->assertOk()
            ->assertSee('Jornal Alto')
            ->assertDontSee('Jornal Bajo');

        $this->get(route('trabajadores.index', ['pago_max' => 40]))
            ->assertOk()
            ->assertSee('Jornal Bajo')
            ->assertDontSee('Jornal Alto');

        $this->get(route('trabajadores.index', ['orden' => 'nombre_asc']))
            ->assertOk()
            ->assertSeeInOrder(['Jornal Alto', 'Jornal Bajo']);

        $this->get(route('trabajadores.index', ['orden' => 'nombre_desc']))
            ->assertOk()
            ->assertSeeInOrder(['Jornal Bajo', 'Jornal Alto']);
    }

    public function test_ordena_por_mas_antiguos(): void
    {
        $antiguo = $this->trabajador(['nombre' => 'Trabajador Antiguo']);
        $this->trabajador(['nombre' => 'Trabajador Reciente']);

        $antiguo->forceFill([
            'created_at' => now()->subDays(10),
            'updated_at' => now()->subDays(10),
        ])->saveQuietly();

        $this->get(route('trabajadores.index', ['orden' => 'antiguos']))
            ->assertOk()
            ->assertSeeInOrder(['Trabajador Antiguo', 'Trabajador Reciente']);
    }

    public function test_busqueda_ajax_devuelve_tabla_tarjetas_y_data_trabajador_id(): void
    {
        $trabajador = $this->trabajador(['nombre' => 'Trabajador Ajax']);

        $response = $this->getJson(route('trabajadores.buscar', ['q' => 'Trabajador Ajax']))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('total', 1)
            ->assertJsonPath('mostrados', 1)
            ->assertJsonPath('truncado', false)
            ->assertJsonStructure(['html', 'html_tarjetas']);

        $this->assertStringContainsString(
            'data-trabajador-id="'.$trabajador->id.'"',
            $response->json('html')
        );
        $this->assertStringContainsString(
            'data-trabajador-id="'.$trabajador->id.'"',
            $response->json('html_tarjetas')
        );

        $sinPermiso = User::factory()->create();
        $this->actingAs($sinPermiso);

        $this->getJson(route('trabajadores.buscar', ['q' => 'Trabajador Ajax']))
            ->assertForbidden();
    }

    public function test_paginacion_conserva_los_filtros(): void
    {
        foreach (range(1, 12) as $i) {
            $this->trabajador([
                'nombre' => 'Trabajador Pag '.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'estado' => true,
            ]);
        }

        $this->get(route('trabajadores.index', ['estado' => 'activo', 'page' => 2]))
            ->assertOk()
            ->assertSee('estado=activo', false);
    }
}
