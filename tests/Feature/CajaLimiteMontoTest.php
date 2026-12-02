<?php

namespace Tests\Feature;

use App\Models\Caja;
use App\Models\User;
use App\Services\CajaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Límite de dinero dentro de caja: monto inicial de apertura y efectivo
 * contado del arqueo no pueden superar CajaService::LIMITE_MONTO_CAJA.
 */
class CajaLimiteMontoTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['acceso-caja', 'gestionar-caja', 'cerrar-caja'] as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        $this->user = User::factory()->create();
        $this->user->givePermissionTo(['acceso-caja', 'gestionar-caja', 'cerrar-caja']);
        $this->actingAs($this->user);
    }

    private function cajaAbierta(float $inicial = 100): Caja
    {
        return Caja::create([
            'user_id' => $this->user->id,
            'estado' => 'abierta',
            'monto_inicial' => $inicial,
            'fecha_apertura' => now(),
        ]);
    }

    public function test_abrir_rechaza_monto_inicial_mayor_al_limite(): void
    {
        $this->post(route('caja.abrir'), [
            'monto_inicial' => CajaService::LIMITE_MONTO_CAJA + 0.01,
        ])->assertSessionHasErrors('monto_inicial');

        $this->assertDatabaseCount('cajas', 0);
    }

    public function test_abrir_permite_monto_inicial_igual_al_limite(): void
    {
        $this->post(route('caja.abrir'), [
            'monto_inicial' => CajaService::LIMITE_MONTO_CAJA,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('cajas', 1);
        $this->assertEqualsWithDelta(
            CajaService::LIMITE_MONTO_CAJA,
            (float) Caja::first()->monto_inicial,
            0.01
        );
    }

    public function test_cerrar_rechaza_efectivo_contado_mayor_al_limite(): void
    {
        $caja = $this->cajaAbierta();

        $this->post(route('caja.cerrar'), [
            'efectivo_contado' => CajaService::LIMITE_MONTO_CAJA + 0.01,
        ])->assertSessionHasErrors('efectivo_contado');

        $this->assertEquals('abierta', $caja->fresh()->estado);
        $this->assertNull($caja->fresh()->efectivo_contado);
    }

    public function test_cerrar_permite_efectivo_contado_igual_al_limite(): void
    {
        $this->cajaAbierta();

        $this->post(route('caja.cerrar'), [
            'efectivo_contado' => CajaService::LIMITE_MONTO_CAJA,
            'observacion_arqueo' => 'Arqueo dentro del límite permitido.',
        ])->assertSessionHasNoErrors();

        $this->assertEquals('cerrada', Caja::first()->estado);
    }

    public function test_servicio_abrir_caja_rechaza_monto_inicial_mayor_al_limite(): void
    {
        $this->expectException(\RuntimeException::class);

        app(CajaService::class)->abrirCaja(CajaService::LIMITE_MONTO_CAJA + 1, $this->user->id);
    }

    public function test_servicio_cerrar_con_arqueo_rechaza_contado_mayor_al_limite(): void
    {
        $caja = $this->cajaAbierta();

        $this->expectException(\RuntimeException::class);

        app(CajaService::class)->cerrarConArqueo(
            $caja,
            CajaService::LIMITE_MONTO_CAJA + 1,
            'Intento fuera de límite.',
            $this->user->id
        );
    }

    public function test_vista_expone_el_limite_para_el_recorte_en_vivo(): void
    {
        Permission::firstOrCreate(['name' => 'ver-resumen-caja', 'guard_name' => 'web']);

        $user = User::factory()->create();
        $user->givePermissionTo(['acceso-caja', 'gestionar-caja', 'cerrar-caja', 'ver-resumen-caja']);

        $this->actingAs($user)
            ->get(route('caja.index'))
            ->assertOk()
            ->assertSee('data-limite-monto="10000"', false)
            ->assertSee('max="10000"', false);
    }
}
