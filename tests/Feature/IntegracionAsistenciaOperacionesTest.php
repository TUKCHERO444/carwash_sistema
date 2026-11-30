<?php

namespace Tests\Feature;

use App\Models\Caja;
use App\Models\CambioAceite;
use App\Models\Cliente;
use App\Models\Lavado;
use App\Models\Producto;
use App\Models\Servicio;
use App\Models\TipoVehiculo;
use App\Models\Trabajador;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\Concerns\RegistraAsistencia;
use Tests\TestCase;

/**
 * Feature: asistencia-trabajadores-lavados-cambio-aceite
 * Requisitos 3-8: selectores, validación backend y conservación histórica.
 */
class IntegracionAsistenciaOperacionesTest extends TestCase
{
    use RefreshDatabase;
    use RegistraAsistencia;

    private User $user;

    private TipoVehiculo $tipoVehiculo;

    private Servicio $servicio;

    private Producto $producto;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::firstOrCreate(['name' => 'acceso-ventas', 'guard_name' => 'web']);
        $this->user = User::factory()->create();
        $this->user->givePermissionTo('acceso-ventas');

        $this->tipoVehiculo = TipoVehiculo::factory()->create(['precio' => 50]);
        $this->servicio = Servicio::factory()->create(['precio' => 20]);
        $this->producto = Producto::factory()->create([
            'nombre' => 'Aceite 10W40',
            'precio_compra' => 20.00,
            'precio_venta' => 35.00,
            'stock' => 10,
            'inventario' => 10,
            'activo' => true,
        ]);
    }

    // ─── Helpers ────────────────────────────────────────────────────────────

    private function payloadLavado(array $trabajadores, array $overrides = []): array
    {
        return array_merge([
            'tipo_vehiculo_id' => $this->tipoVehiculo->id,
            'placa' => 'ABC123',
            'nombre' => 'Cliente Prueba',
            'fecha' => now()->toDateString(),
            'trabajadores_ids' => $trabajadores,
        ], $overrides);
    }

    private function payloadLavadoPago(array $trabajadores, array $overrides = []): array
    {
        return $this->payloadLavado($trabajadores, array_merge([
            'precio' => 50.00,
            'total' => 50.00,
            'metodo_pago' => 'efectivo',
        ], $overrides));
    }

    private function payloadCambio(array $trabajadores, array $overrides = []): array
    {
        return array_merge([
            'placa' => 'ABC123',
            'nombre' => 'Cliente Prueba',
            'fecha' => now()->toDateString(),
            'trabajadores_ids' => $trabajadores,
            'productos' => [
                [
                    'producto_id' => $this->producto->id,
                    'cantidad' => 1,
                    'precio' => 35.00,
                    'total' => 35.00,
                ],
            ],
        ], $overrides);
    }

    private function payloadCambioPago(array $trabajadores, array $overrides = []): array
    {
        return $this->payloadCambio($trabajadores, array_merge([
            'precio' => 35.00,
            'total' => 35.00,
            'metodo_pago' => 'efectivo',
        ], $overrides));
    }

    private function lavadoPendiente(Trabajador ...$trabajadores): Lavado
    {
        $lavado = Lavado::factory()->create([
            'tipo_vehiculo_id' => $this->tipoVehiculo->id,
            'user_id' => $this->user->id,
            'fecha' => now()->toDateString(),
            'precio' => 50.00,
            'total' => 50.00,
            'estado' => 'pendiente',
        ]);

        if ($trabajadores !== []) {
            $lavado->trabajadores()->sync(collect($trabajadores)->pluck('id')->all());
        }

        return $lavado;
    }

    private function cambioPendiente(Trabajador ...$trabajadores): CambioAceite
    {
        $cliente = Cliente::create(['placa' => 'ABC123', 'nombre' => 'Juan']);

        $cambio = CambioAceite::create([
            'cliente_id' => $cliente->id,
            'user_id' => $this->user->id,
            'fecha' => now()->toDateString(),
            'precio' => 35.00,
            'total' => 35.00,
            'estado' => 'pendiente',
        ]);

        $cambio->productos()->attach($this->producto->id, [
            'cantidad' => 1,
            'precio' => 35.00,
            'total' => 35.00,
        ]);

        if ($trabajadores !== []) {
            $cambio->trabajadores()->sync(collect($trabajadores)->pluck('id')->all());
        }

        return $cambio;
    }

    // ─── Vistas create ──────────────────────────────────────────────────────

    public function test_create_lavado_lista_solo_asistentes(): void
    {
        $asistente = Trabajador::factory()->create(['nombre' => 'AsistenteLavado']);
        $sinAsistencia = Trabajador::factory()->create(['nombre' => 'SinAsistenciaLavado']);
        $inactivo = Trabajador::factory()->create(['nombre' => 'InactivoLavado', 'estado' => false]);

        $this->marcarAsistenciaHoy($asistente, $inactivo);

        $response = $this->withoutVite()->actingAs($this->user)->get(route('lavados.create'));

        $response->assertOk();
        $response->assertSee('AsistenteLavado');
        $response->assertDontSee('SinAsistenciaLavado');
        $response->assertDontSee('InactivoLavado');
    }

    public function test_create_cambio_aceite_lista_solo_asistentes(): void
    {
        $asistente = Trabajador::factory()->create(['nombre' => 'AsistenteCambio']);
        $sinAsistencia = Trabajador::factory()->create(['nombre' => 'SinAsistenciaCambio']);
        $inactivo = Trabajador::factory()->create(['nombre' => 'InactivoCambio', 'estado' => false]);

        $this->marcarAsistenciaHoy($asistente, $inactivo);

        $response = $this->withoutVite()->actingAs($this->user)->get(route('cambio-aceite.create'));

        $response->assertOk();
        $response->assertSee('AsistenteCambio');
        $response->assertDontSee('SinAsistenciaCambio');
        $response->assertDontSee('InactivoCambio');
    }

    public function test_create_muestra_estado_vacio_sin_asistencias(): void
    {
        Trabajador::factory()->create(['nombre' => 'SinMarcaHoy']);

        $response = $this->withoutVite()->actingAs($this->user)->get(route('lavados.create'));

        $response->assertOk();
        $response->assertSee('No hay trabajadores con asistencia registrada hoy.');
        $response->assertDontSee('SinMarcaHoy');
    }

    public function test_estado_vacio_sin_permiso_no_ofrece_enlace_al_panel(): void
    {
        Trabajador::factory()->create();

        $this->withoutVite()->actingAs($this->user)
            ->get(route('lavados.create'))
            ->assertOk()
            ->assertDontSee('Registrar asistencia')
            ->assertDontSee(route('asistencia.index'));
    }

    public function test_estado_vacio_con_permiso_ofrece_enlace_al_panel(): void
    {
        Permission::firstOrCreate(['name' => 'acceso-asistencia', 'guard_name' => 'web']);
        $this->user->givePermissionTo('acceso-asistencia');
        Trabajador::factory()->create();

        $this->withoutVite()->actingAs($this->user)
            ->get(route('lavados.create'))
            ->assertOk()
            ->assertSee('Registrar asistencia')
            ->assertSee(route('asistencia.index'));
    }

    // ─── Store ──────────────────────────────────────────────────────────────

    public function test_store_lavado_acepta_un_asistente(): void
    {
        $asistente = Trabajador::factory()->create();
        $this->marcarAsistenciaHoy($asistente);

        $this->actingAs($this->user)
            ->post(route('lavados.store'), $this->payloadLavado([$asistente->id]))
            ->assertRedirect(route('lavados.index'));

        $this->assertDatabaseHas('lavado_trabajadores', [
            'trabajador_id' => $asistente->id,
        ]);
    }

    public function test_store_lavado_rechaza_un_no_asistente(): void
    {
        $noAsistente = Trabajador::factory()->create();

        $response = $this->actingAs($this->user)
            ->post(route('lavados.store'), $this->payloadLavado([$noAsistente->id]));

        $response->assertSessionHasErrors('trabajadores_ids');
        $this->assertDatabaseCount('lavados', 0);
        $this->assertDatabaseCount('lavado_trabajadores', 0);
    }

    public function test_store_lavado_rechaza_un_inactivo_con_marca(): void
    {
        $inactivo = Trabajador::factory()->create(['estado' => false]);
        $this->marcarAsistenciaHoy($inactivo);

        $response = $this->actingAs($this->user)
            ->post(route('lavados.store'), $this->payloadLavado([$inactivo->id]));

        $response->assertSessionHasErrors('trabajadores_ids');
        $this->assertDatabaseCount('lavados', 0);
    }

    public function test_store_cambio_aceite_rechaza_un_no_asistente(): void
    {
        $noAsistente = Trabajador::factory()->create();

        $response = $this->actingAs($this->user)
            ->post(route('cambio-aceite.store'), $this->payloadCambio([$noAsistente->id]));

        $response->assertSessionHasErrors('trabajadores_ids');
        $this->assertDatabaseCount('cambio_aceites', 0);
    }

    // ─── Update: conservación histórica ─────────────────────────────────────

    public function test_update_lavado_conserva_un_asignado_sin_asistencia(): void
    {
        $conservado = Trabajador::factory()->create(['nombre' => 'ConservadoLavado']);
        $lavado = $this->lavadoPendiente($conservado);

        $response = $this->actingAs($this->user)
            ->put(route('lavados.update', $lavado), $this->payloadLavadoPago([$conservado->id]));

        $response->assertRedirect(route('lavados.confirmar', $lavado));
        $this->assertSame(
            [$conservado->id],
            $lavado->fresh()->trabajadores->pluck('id')->all()
        );
    }

    public function test_update_lavado_rechaza_un_no_asistente_nuevo(): void
    {
        $conservado = Trabajador::factory()->create();
        $nuevo = Trabajador::factory()->create();
        $lavado = $this->lavadoPendiente($conservado);

        $response = $this->actingAs($this->user)
            ->put(route('lavados.update', $lavado), $this->payloadLavadoPago([$nuevo->id]));

        $response->assertSessionHasErrors('trabajadores_ids');
        $this->assertSame(
            [$conservado->id],
            $lavado->fresh()->trabajadores->pluck('id')->all()
        );
    }

    public function test_update_lavado_permite_quitar_un_conservado(): void
    {
        $conservado = Trabajador::factory()->create();
        $asistente = Trabajador::factory()->create();
        $this->marcarAsistenciaHoy($asistente);
        $lavado = $this->lavadoPendiente($conservado);

        $response = $this->actingAs($this->user)
            ->put(route('lavados.update', $lavado), $this->payloadLavadoPago([$asistente->id]));

        $response->assertRedirect(route('lavados.confirmar', $lavado));
        $this->assertSame(
            [$asistente->id],
            $lavado->fresh()->trabajadores->pluck('id')->all()
        );
    }

    public function test_edit_y_confirmar_muestran_el_conservado_con_su_etiqueta(): void
    {
        $conservado = Trabajador::factory()->create(['nombre' => 'ConservadoEtiqueta']);
        $inactivo = Trabajador::factory()->create(['nombre' => 'InactivoEtiqueta', 'estado' => false]);
        $lavado = $this->lavadoPendiente($conservado, $inactivo);

        $this->withoutVite()->actingAs($this->user)
            ->get(route('lavados.edit', $lavado))
            ->assertOk()
            ->assertSee('ConservadoEtiqueta')
            ->assertSee('Sin asistencia hoy');

        $this->withoutVite()->actingAs($this->user)
            ->get(route('lavados.confirmar', $lavado))
            ->assertOk()
            ->assertSee('InactivoEtiqueta')
            ->assertSee('Inactivo');
    }

    // ─── Confirmar lavado ───────────────────────────────────────────────────

    public function test_procesar_confirmacion_lavado_conserva_un_asignado_sin_asistencia(): void
    {
        Caja::factory()->abierta()->create();
        $conservado = Trabajador::factory()->create();
        $lavado = $this->lavadoPendiente($conservado);

        $this->actingAs($this->user)
            ->post(route('lavados.procesarConfirmacion', $lavado), $this->payloadLavadoPago([$conservado->id]))
            ->assertRedirect(route('lavados.index'));

        $this->assertSame('confirmado', $lavado->fresh()->estado);
        $this->assertSame([$conservado->id], $lavado->fresh()->trabajadores->pluck('id')->all());
    }

    public function test_procesar_confirmacion_lavado_rechaza_un_no_asistente_nuevo(): void
    {
        Caja::factory()->abierta()->create();
        $conservado = Trabajador::factory()->create();
        $nuevo = Trabajador::factory()->create();
        $lavado = $this->lavadoPendiente($conservado);

        $response = $this->actingAs($this->user)
            ->post(route('lavados.procesarConfirmacion', $lavado), $this->payloadLavadoPago([$nuevo->id]));

        $response->assertSessionHasErrors('trabajadores_ids');
        $this->assertSame('pendiente', $lavado->fresh()->estado);
    }

    // ─── Cambio de aceite: vistas ───────────────────────────────────────────

    public function test_edit_cambio_aceite_muestra_conservados_con_su_etiqueta(): void
    {
        $conservado = Trabajador::factory()->create(['nombre' => 'ConservadoCambio']);
        $inactivo = Trabajador::factory()->create(['nombre' => 'InactivoCambio', 'estado' => false]);
        $cambio = $this->cambioPendiente($conservado, $inactivo);

        $this->withoutVite()->actingAs($this->user)
            ->get(route('cambio-aceite.edit', $cambio))
            ->assertOk()
            ->assertSee('ConservadoCambio')
            ->assertSee('Sin asistencia hoy')
            ->assertSee('InactivoCambio')
            ->assertSeeInOrder(['InactivoCambio', 'Inactivo']);
    }

    public function test_confirmar_cambio_aceite_muestra_conservados_con_su_etiqueta(): void
    {
        $conservado = Trabajador::factory()->create(['nombre' => 'ConservadoConfirmar']);
        $cambio = $this->cambioPendiente($conservado);

        $this->withoutVite()->actingAs($this->user)
            ->get(route('cambio-aceite.confirmar', $cambio))
            ->assertOk()
            ->assertSee('ConservadoConfirmar')
            ->assertSee('Sin asistencia hoy');
    }

    // ─── Cambio de aceite: actualizar ticket y confirmar ────────────────────
    public function test_actualizar_ticket_conserva_un_asignado_sin_asistencia(): void
    {
        $conservado = Trabajador::factory()->create();
        $cambio = $this->cambioPendiente($conservado);

        $response = $this->actingAs($this->user)
            ->put(route('cambio-aceite.actualizarTicket', $cambio), $this->payloadCambio([$conservado->id]));

        $response->assertRedirect(route('cambio-aceite.confirmar', $cambio));
        $this->assertSame(
            [$conservado->id],
            $cambio->fresh()->trabajadores->pluck('id')->all()
        );
    }

    public function test_actualizar_ticket_rechaza_un_no_asistente_nuevo(): void
    {
        $conservado = Trabajador::factory()->create();
        $nuevo = Trabajador::factory()->create();
        $cambio = $this->cambioPendiente($conservado);

        $response = $this->actingAs($this->user)
            ->put(route('cambio-aceite.actualizarTicket', $cambio), $this->payloadCambio([$nuevo->id]));

        $response->assertSessionHasErrors('trabajadores_ids');
        $this->assertSame(
            [$conservado->id],
            $cambio->fresh()->trabajadores->pluck('id')->all()
        );
    }

    public function test_procesar_confirmacion_cambio_conserva_un_asignado_sin_asistencia(): void
    {
        Caja::factory()->abierta()->create();
        $conservado = Trabajador::factory()->create();
        $cambio = $this->cambioPendiente($conservado);

        $this->actingAs($this->user)
            ->post(route('cambio-aceite.procesarConfirmacion', $cambio), $this->payloadCambioPago([$conservado->id]))
            ->assertRedirect(route('cambio-aceite.index'));

        $this->assertSame('confirmado', $cambio->fresh()->estado);
        $this->assertSame([$conservado->id], $cambio->fresh()->trabajadores->pluck('id')->all());
    }
}
