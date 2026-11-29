<?php

namespace Tests\Feature;

use App\Models\Lavado;
use App\Models\MetodoPago;
use App\Models\MovimientoKardex;
use App\Models\Producto;
use App\Models\Trabajador;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Regresión de N+1 en los listados con más relaciones.
 *
 * Feature: filtros-busqueda-listados, Requirement 30.6
 */
class ListadoConsultasTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['acceso-ventas', 'acceso-auditoria'] as $permiso) {
            Permission::firstOrCreate(['name' => $permiso, 'guard_name' => 'web']);
        }

        $this->user = User::factory()->create();
        $this->user->givePermissionTo(['acceso-ventas', 'acceso-auditoria']);
        $this->actingAs($this->user);
    }

    /**
     * Ejecuta la petición y devuelve cuántas consultas SQL ejecutó.
     */
    private function consultasDe(callable $peticion): int
    {
        $contador = 0;

        DB::listen(function () use (&$contador) {
            $contador++;
        });

        $peticion();

        return $contador;
    }

    public function test_ventas_no_tiene_n_mas_uno_con_diez_filas(): void
    {
        $metodo = MetodoPago::firstOrCreate(
            ['codigo' => 'efectivo'],
            ['nombre' => 'Efectivo', 'activo' => true, 'es_efectivo' => true, 'orden' => 0]
        );

        foreach (range(1, 10) as $i) {
            $venta = Venta::create([
                'correlativo' => 'VTAC-'.str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                'subtotal' => 10,
                'total' => 10,
                'user_id' => $this->user->id,
            ]);
            $venta->pagos()->create([
                'metodo_pago_id' => $metodo->id,
                'monto' => 10,
                'user_id' => $this->user->id,
            ]);
        }

        $consultas = $this->consultasDe(fn () => $this->get(route('ventas.index'))->assertOk());

        $this->assertLessThanOrEqual(25, $consultas, "Ventas ejecutó {$consultas} consultas para 10 filas.");
    }

    public function test_lavados_no_tiene_n_mas_uno_con_diez_filas(): void
    {
        $trabajador = Trabajador::factory()->create();
        $metodo = MetodoPago::firstOrCreate(
            ['codigo' => 'efectivo'],
            ['nombre' => 'Efectivo', 'activo' => true, 'es_efectivo' => true, 'orden' => 0]
        );

        foreach (range(1, 10) as $i) {
            $lavado = Lavado::factory()->create();
            $lavado->trabajadores()->attach($trabajador->id);
            $lavado->pagos()->create([
                'metodo_pago_id' => $metodo->id,
                'monto' => 10,
                'user_id' => $this->user->id,
            ]);
        }

        $consultas = $this->consultasDe(fn () => $this->get(route('lavados.index'))->assertOk());

        $this->assertLessThanOrEqual(30, $consultas, "Lavados ejecutó {$consultas} consultas para 10 filas.");
    }

    public function test_kardex_no_tiene_n_mas_uno_con_diez_filas(): void
    {
        $producto = Producto::factory()->conExistencias(10)->create();

        foreach (range(1, 10) as $i) {
            MovimientoKardex::create([
                'producto_id' => $producto->id,
                'tipo' => 'entrada',
                'fuente' => 'compra',
                'origen_id' => 'CMP-'.str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                'cantidad' => 1,
                'stock_antes' => $i,
                'stock_despues' => $i + 1,
                'usuario_id' => $this->user->id,
                'fecha_movimiento' => now(),
            ]);
        }

        $consultas = $this->consultasDe(fn () => $this->get(route('kardex.index'))->assertOk());

        $this->assertLessThanOrEqual(20, $consultas, "Kardex ejecutó {$consultas} consultas para 10 filas.");
    }
}
