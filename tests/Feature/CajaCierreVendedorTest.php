<?php

namespace Tests\Feature;

use App\Models\Caja;
use App\Models\MetodoPago;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\Support\Pagos;
use Tests\TestCase;

/**
 * Cierre de caja por el vendedor con conteo ciego.
 *
 * Feature: caja-conciliacion-arqueo-ciego (Requisitos 1 y 2).
 */
class CajaCierreVendedorTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $vendedor;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['acceso-caja', 'gestionar-caja', 'cerrar-caja', 'ver-resumen-caja', 'registrar-egresos-caja'] as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        MetodoPago::firstOrCreate(
            ['codigo' => 'efectivo'],
            ['nombre' => 'Efectivo', 'activo' => true, 'es_efectivo' => true, 'orden' => 1]
        );
        MetodoPago::firstOrCreate(
            ['codigo' => 'yape'],
            ['nombre' => 'Yape', 'activo' => true, 'es_efectivo' => false, 'orden' => 2]
        );

        $this->admin = User::factory()->create();
        $this->admin->givePermissionTo(['acceso-caja', 'gestionar-caja', 'cerrar-caja', 'ver-resumen-caja']);

        $this->vendedor = User::factory()->create();
        $this->vendedor->givePermissionTo(['acceso-caja', 'cerrar-caja', 'registrar-egresos-caja']);
    }

    private function cajaAbierta(float $inicial = 100): Caja
    {
        return Caja::create([
            'user_id' => $this->admin->id,
            'estado' => 'abierta',
            'monto_inicial' => $inicial,
            'fecha_apertura' => now(),
        ]);
    }

    private function venta(Caja $caja, float $total, string $metodo = 'efectivo'): Venta
    {
        $venta = Venta::create([
            'correlativo' => 'VTA-'.str_pad((Venta::max('id') ?? 0) + 1, 4, '0', STR_PAD_LEFT),
            'subtotal' => $total,
            'total' => $total,
            'user_id' => $this->admin->id,
            'caja_id' => $caja->id,
        ]);
        Pagos::linea($venta, $metodo, $total);

        return $venta;
    }

    public function test_vendedor_cierra_y_admin_abre(): void
    {
        $this->actingAs($this->admin)
            ->post(route('caja.abrir'), ['monto_inicial' => 100])
            ->assertRedirect(route('caja.index'));

        $this->actingAs($this->vendedor)
            ->get(route('caja.index'))
            ->assertOk()
            ->assertSee('Cerrar caja');

        $this->actingAs($this->vendedor)
            ->post(route('caja.cerrar'), ['efectivo_contado' => 100])
            ->assertRedirect(route('caja.index'))
            ->assertSessionHas('success', 'Caja cerrada correctamente.');

        $caja = Caja::firstOrFail();
        $this->assertSame('cerrada', $caja->estado);
        $this->assertSame($this->admin->id, $caja->user_id);
        $this->assertSame($this->vendedor->id, $caja->arqueo_user_id);
        $this->assertSame($this->vendedor->id, $caja->conteo_user_id);
    }

    public function test_vendedor_no_ve_esperado_totales_ni_diferencia(): void
    {
        $caja = $this->cajaAbierta(100);
        $this->venta($caja, 100, 'efectivo');

        // Esperado = 100 + 100 = 200. El vendedor no debe verlo.
        $this->actingAs($this->vendedor)
            ->get(route('caja.cerrar.form'))
            ->assertOk()
            ->assertSee('Cuenta el efectivo físico')
            ->assertDontSee('Esperado')
            ->assertDontSee('Según el sistema')
            ->assertDontSee('data-esperado', false)
            ->assertDontSee('S/ 200.00')
            ->assertDontSee('Total Ingresos')
            ->assertDontSee('Diferencia');
    }

    public function test_conteo_se_congela_y_no_se_reescribe(): void
    {
        $caja = $this->cajaAbierta(100);

        $this->actingAs($this->vendedor)
            ->post(route('caja.cerrar'), ['efectivo_contado' => 150])
            ->assertRedirect(route('caja.cerrar.form'))
            ->assertSessionHas('caja_observacion_requerida');

        $caja->refresh();
        $this->assertSame('abierta', $caja->estado);
        $this->assertEqualsWithDelta(150, (float) $caja->conteo_declarado, 0.01);

        // Un segundo envío con otro monto no puede cambiar el conteo congelado.
        $this->actingAs($this->vendedor)
            ->post(route('caja.cerrar'), [
                'efectivo_contado' => 50,
                'observacion_arqueo' => 'Sobrante de prueba',
            ])
            ->assertRedirect(route('caja.index'));

        $caja->refresh();
        $this->assertSame('cerrada', $caja->estado);
        $this->assertEqualsWithDelta(150, (float) $caja->conteo_declarado, 0.01);
        $this->assertEqualsWithDelta(150, (float) $caja->efectivo_contado, 0.01);
        $this->assertEqualsWithDelta(50, (float) $caja->diferencia, 0.01);
    }

    public function test_diferencia_sin_observacion_pide_observacion_sin_montos(): void
    {
        $caja = $this->cajaAbierta(100);

        $this->actingAs($this->vendedor)
            ->post(route('caja.cerrar'), ['efectivo_contado' => 80])
            ->assertRedirect(route('caja.cerrar.form'))
            ->assertSessionHas('caja_observacion_requerida');

        $caja->refresh();
        $this->assertSame('abierta', $caja->estado);
        $this->assertEqualsWithDelta(80, (float) $caja->conteo_declarado, 0.01);

        // La pantalla pide observación sin revelar esperado ni diferencia.
        $this->actingAs($this->vendedor)
            ->get(route('caja.cerrar.form'))
            ->assertOk()
            ->assertSee('El conteo no coincide con el sistema')
            ->assertDontSee('S/ 100.00')
            ->assertDontSee('Faltante')
            ->assertDontSee('Sobrante')
            ->assertDontSee('Diferencia');
    }

    public function test_observacion_cierra_sin_revelar_diferencia(): void
    {
        $this->cajaAbierta(100);

        $this->actingAs($this->vendedor)
            ->post(route('caja.cerrar'), ['efectivo_contado' => 80]);

        $this->actingAs($this->vendedor)
            ->post(route('caja.cerrar'), ['observacion_arqueo' => 'Faltante por vuelto'])
            ->assertRedirect(route('caja.index'))
            ->assertSessionHas('success', 'Caja cerrada correctamente.');

        $caja = Caja::firstOrFail();
        $this->assertSame('cerrada', $caja->estado);
        $this->assertEqualsWithDelta(-20, (float) $caja->diferencia, 0.01);
        $this->assertSame('Faltante por vuelto', $caja->observacion_arqueo);
    }

    public function test_admin_sigue_viendo_esperado_y_diferencia(): void
    {
        $caja = $this->cajaAbierta(100);
        $this->venta($caja, 100, 'efectivo');

        $this->actingAs($this->admin)
            ->get(route('caja.cerrar.form'))
            ->assertOk()
            ->assertSee('Esperado')
            ->assertSee('S/ 200.00')
            ->assertSee('data-esperado', false);
    }

    public function test_vendedor_no_puede_abrir_caja(): void
    {
        $this->actingAs($this->vendedor)
            ->post(route('caja.abrir'), ['monto_inicial' => 50])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('cajas', 0);
    }
}
