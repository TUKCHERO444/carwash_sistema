<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Lavado;
use App\Models\TipoVehiculo;
use App\Models\User;
use App\Models\Vehiculo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * El reporte operativo aplica últimos 30 días por defecto y el selector
 * muestra ese rango efectivo (no vacío).
 */
class ReporteOperativoRangoTest extends TestCase
{
    use RefreshDatabase;

    public function test_sin_filtros_usa_los_ultimos_30_dias_y_los_muestra(): void
    {
        $usuario = $this->usuarioConPermiso();

        $desde = now()->subDays(29)->toDateString();
        $hasta = now()->toDateString();

        $this->actingAs($usuario)
            ->get('/reportes/operativo')
            ->assertOk()
            ->assertSee('value="'.$desde.'"', false)
            ->assertSee('value="'.$hasta.'"', false)
            ->assertSee('Rango aplicado:')
            ->assertDontSee('Cómo se calcula');
    }

    public function test_placas_muestra_el_cliente_y_su_dni_si_esta_vinculado(): void
    {
        $usuario = $this->usuarioConPermiso();
        $tipo = TipoVehiculo::factory()->create();

        $cliente = Cliente::factory()->create([
            'dni' => '87654321',
            'nombre' => 'Ana',
            'apellido_paterno' => 'Pérez',
            'apellido_materno' => null,
        ]);

        $vehiculo = Vehiculo::create([
            'placa' => 'XYZ123',
            'cliente_id' => $cliente->id,
        ]);

        Lavado::factory()->confirmado()->create([
            'cliente_id' => $cliente->id,
            'vehiculo_id' => $vehiculo->placa,
            'tipo_vehiculo_id' => $tipo->id,
            'fecha' => now()->toDateString(),
            'total' => 100,
            'precio' => 100,
            'atencion_fin_at' => now(),
        ]);

        $this->actingAs($usuario)
            ->get('/reportes/operativo')
            ->assertOk()
            ->assertSee('XYZ123')
            ->assertSee('Ana Pérez')
            ->assertSee('DNI 87654321');
    }

    private function usuarioConPermiso(): User
    {
        Permission::firstOrCreate(['name' => 'acceso-reportes', 'guard_name' => 'web']);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $usuario = User::factory()->create();
        $usuario->givePermissionTo('acceso-reportes');

        return $usuario->fresh();
    }
}
