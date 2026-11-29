<?php

namespace Tests\Feature;

use App\Models\Caja;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Filtros y búsqueda del historial de cajas.
 *
 * Feature: filtros-busqueda-listados
 */
class CajaHistorialFiltrosTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::firstOrCreate(['name' => 'acceso-caja', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'historial-caja', 'guard_name' => 'web']);

        $this->user = User::factory()->create(['name' => 'Cajero Principal']);
        $this->user->givePermissionTo(['acceso-caja', 'historial-caja']);
        $this->actingAs($this->user);
    }

    public function test_listado_muestra_filtros_y_cajas_cerradas(): void
    {
        $this->caja(['diferencia' => -5, 'observacion_arqueo' => 'Faltante de prueba']);

        $this->get(route('caja.historial'))
            ->assertOk()
            ->assertSee('Cajero Principal')
            ->assertSee('id="buscador-caja-historial"', false)
            ->assertSee('id="caja-historial-filtros"', false)
            ->assertSee('id="caja-historial-tbody"', false);
    }

    public function test_busca_por_usuario_y_observacion(): void
    {
        $otro = User::factory()->create(['name' => 'Supervisor Turno']);
        $this->caja([
            'user_id' => $otro->id,
            'diferencia' => -12,
            'observacion_arqueo' => 'Faltante de cambio',
        ]);

        $this->get(route('caja.historial', ['q' => 'Supervisor']))
            ->assertOk()
            ->assertSee('Supervisor Turno');

        $this->get(route('caja.historial', ['q' => 'cambio']))
            ->assertOk()
            ->assertSee('Supervisor Turno');
    }

    public function test_filtra_por_usuario_fecha_diferencia_y_monto(): void
    {
        $otro = User::factory()->create(['name' => 'Cajera Dos']);
        $this->caja([
            'user_id' => $otro->id,
            'monto_inicial' => 150,
            'diferencia' => 10,
            'fecha_cierre' => '2026-11-28 20:00:00',
            'observacion_arqueo' => 'Sobrante de caja',
        ]);
        $this->caja([
            'user_id' => $this->user->id,
            'monto_inicial' => 300,
            'diferencia' => -20,
            'fecha_cierre' => '2026-11-29 20:00:00',
        ]);

        $this->get(route('caja.historial', [
            'usuario_id' => $otro->id,
            'desde' => '2026-11-28',
            'hasta' => '2026-11-28',
            'diferencia' => 'sobrante',
            'monto_min' => 100,
            'monto_max' => 200,
        ]))->assertOk()->assertSee('Cajera Dos');

        $this->get(route('caja.historial', ['diferencia' => 'faltante']))
            ->assertOk()
            ->assertSee('Cajero Principal')
            ->assertDontSee('S/ 150.00');
    }

    public function test_orden_y_paginacion_conservan_filtros(): void
    {
        foreach (range(1, 12) as $i) {
            $this->caja([
                'diferencia' => -$i,
                'fecha_cierre' => '2026-11-28 20:00:00',
            ]);
        }

        $this->get(route('caja.historial', ['diferencia' => 'faltante', 'orden' => 'diferencia_desc']))
            ->assertOk()
            ->assertSee('diferencia=faltante', false);
    }

    public function test_busqueda_ajax_respeta_filtros_y_permiso(): void
    {
        $this->caja(['diferencia' => -8, 'observacion_arqueo' => 'Faltante ajax']);

        $this->getJson(route('caja.historial.buscar', ['q' => 'ajax']))
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['html']);

        $soloAcceso = User::factory()->create();
        $soloAcceso->givePermissionTo('acceso-caja');
        $this->actingAs($soloAcceso);

        $this->getJson(route('caja.historial.buscar', ['q' => 'ajax']))
            ->assertForbidden();
    }

    private function caja(array $atributos = []): Caja
    {
        return Caja::factory()->cerrada()->create(array_merge([
            'user_id' => $this->user->id,
            'monto_inicial' => 100,
            'efectivo_contado' => 100,
            'diferencia' => 0,
            'fecha_cierre' => '2026-11-28 20:00:00',
        ], $atributos));
    }
}
