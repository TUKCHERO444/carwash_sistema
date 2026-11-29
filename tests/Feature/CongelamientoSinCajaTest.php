<?php

namespace Tests\Feature;

use App\Models\Caja;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Con caja cerrada, los módulos de ventas, lavados y cambio de aceite deben
 * mostrar sus acciones congeladas (`data-requiere-caja`) y, en los listados,
 * un aviso grande de "No hay caja abierta".
 *
 * Con caja abierta no se muestra el aviso.
 */
class CongelamientoSinCajaTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['acceso-ventas', 'acceso-caja'] as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        $this->user = User::factory()->create();
        $this->user->givePermissionTo(['acceso-ventas', 'acceso-caja']);
        $this->actingAs($this->user);
    }

    private function venta(): Venta
    {
        return Venta::create([
            'correlativo' => 'VTA-0001',
            'subtotal' => 35,
            'total' => 35,
            'metodo_pago' => 'efectivo',
            'user_id' => $this->user->id,
        ]);
    }

    public function test_ventas_con_caja_cerrada_congela_acciones_y_muestra_aviso(): void
    {
        $this->venta();

        $response = $this->get(route('ventas.index'))->assertOk();

        $response->assertSee('data-caja-activa="0"', false)
            ->assertSee('No hay caja abierta')
            ->assertSee('data-requiere-caja', false);

        // "Nueva venta" y "Eliminar" están congeladas. El listado renderiza la
        // acción dos veces (tabla de escritorio + tarjeta móvil), así que se
        // verifica el mínimo esperado y no un conteo exacto.
        $this->assertGreaterThanOrEqual(2, substr_count($response->getContent(), 'data-requiere-caja'));
    }

    public function test_ventas_mantiene_habilitados_ver_detalle_y_ticket(): void
    {
        $this->venta();

        $html = $this->get(route('ventas.index'))->assertOk()->getContent();

        preg_match('/<a href="[^"]*\/ventas\/1"[^>]*>/', $html, $ver);
        preg_match('/<a href="[^"]*\/ventas\/1\/ticket"[^>]*>/', $html, $ticket);

        $this->assertNotEmpty($ver, 'No se encontró el enlace "Ver detalle".');
        $this->assertNotEmpty($ticket, 'No se encontró el enlace "Ticket".');
        $this->assertStringNotContainsString('data-requiere-caja', $ver[0]);
        $this->assertStringNotContainsString('data-requiere-caja', $ticket[0]);
    }

    public function test_ventas_con_caja_abierta_no_muestra_el_aviso(): void
    {
        Caja::factory()->abierta()->create();
        $this->venta();

        $this->get(route('ventas.index'))
            ->assertOk()
            ->assertSee('data-caja-activa="1"', false)
            ->assertDontSee('No hay caja abierta');
    }

    public function test_formulario_de_venta_congela_el_registro_sin_caja(): void
    {
        $this->get(route('ventas.create'))
            ->assertOk()
            ->assertSee('data-caja-activa="0"', false)
            ->assertSee('data-requiere-caja', false);
    }

    public function test_lavados_congela_acciones_y_muestra_aviso_en_sus_listados(): void
    {
        $this->get(route('lavados.index'))
            ->assertOk()
            ->assertSee('data-caja-activa="0"', false)
            ->assertSee('No hay caja abierta')
            ->assertSee('data-requiere-caja', false);

        $this->get(route('lavados.confirmados'))
            ->assertOk()
            ->assertSee('No hay caja abierta');
    }

    public function test_cambio_aceite_congela_acciones_y_muestra_aviso_en_sus_listados(): void
    {
        $this->get(route('cambio-aceite.index'))
            ->assertOk()
            ->assertSee('data-caja-activa="0"', false)
            ->assertSee('No hay caja abierta')
            ->assertSee('data-requiere-caja', false);

        $this->get(route('cambio-aceite.confirmados'))
            ->assertOk()
            ->assertSee('No hay caja abierta');
    }

    public function test_lavados_con_caja_abierta_no_muestra_el_aviso(): void
    {
        Caja::factory()->abierta()->create();

        $this->get(route('lavados.index'))
            ->assertOk()
            ->assertSee('data-caja-activa="1"', false)
            ->assertDontSee('No hay caja abierta');
    }

    public function test_cambio_aceite_con_caja_abierta_no_muestra_el_aviso(): void
    {
        Caja::factory()->abierta()->create();

        $this->get(route('cambio-aceite.index'))
            ->assertOk()
            ->assertSee('data-caja-activa="1"', false)
            ->assertDontSee('No hay caja abierta');
    }
}
