<?php

namespace Tests\Feature\Lavado;

use App\Models\Lavado;
use App\Models\Servicio;
use App\Models\TipoVehiculo;
use App\Models\Trabajador;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\Concerns\RegistraAsistencia;
use Tests\TestCase;

/**
 * Servicios cobrados por unidad (p. ej. pulido de faros): la cantidad solo
 * se respeta en servicios marcados `por_unidad`; en el resto se fuerza a 1
 * aunque el formulario envíe otro valor.
 */
class ServicioCantidadTest extends TestCase
{
    use RefreshDatabase;
    use RegistraAsistencia;

    private User $user;

    private TipoVehiculo $tipoVehiculo;

    private Trabajador $trabajador;

    private Servicio $porUnidad;

    private Servicio $normal;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::firstOrCreate(['name' => 'acceso-ventas', 'guard_name' => 'web']);
        $this->user = User::factory()->create();
        $this->user->givePermissionTo('acceso-ventas');

        $this->tipoVehiculo = TipoVehiculo::factory()->create(['precio' => 50]);
        $this->trabajador = Trabajador::factory()->create();
        $this->marcarAsistenciaHoy($this->trabajador);

        $this->porUnidad = Servicio::factory()->create([
            'nombre' => 'Pulido de Faros',
            'precio' => 15,
            'por_unidad' => true,
        ]);
        $this->normal = Servicio::factory()->create([
            'nombre' => 'Encerado de Carroceria',
            'precio' => 10,
            'por_unidad' => false,
        ]);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'tipo_vehiculo_id' => $this->tipoVehiculo->id,
            'placa' => 'ABC123',
            'nombre' => 'Cliente Prueba',
            'fecha' => now()->toDateString(),
            'trabajadores_ids' => [$this->trabajador->id],
        ], $overrides);
    }

    public function test_store_multiplica_solo_los_servicios_por_unidad(): void
    {
        $response = $this->actingAs($this->user)->post(route('lavados.store'), $this->payload([
            'servicios' => [
                ['servicio_id' => $this->porUnidad->id, 'cantidad' => 2],
                ['servicio_id' => $this->normal->id, 'cantidad' => 5],
            ],
        ]));

        $response->assertRedirect(route('lavados.index'));

        $lavado = Lavado::where('vehiculo_id', 'ABC123')->firstOrFail();

        // 50 base + (15 × 2) + (10 × 1, cantidad forzada) = 90.
        $this->assertSame(90.0, (float) $lavado->precio);

        $this->assertDatabaseHas('detalle_servicios', [
            'lavado_id' => $lavado->id,
            'servicio_id' => $this->porUnidad->id,
            'cantidad' => 2,
        ]);
        $this->assertDatabaseHas('detalle_servicios', [
            'lavado_id' => $lavado->id,
            'servicio_id' => $this->normal->id,
            'cantidad' => 1,
        ]);

        // Las vistas que muestran servicios soportan la cantidad del pivote.
        $this->get(route('lavados.show', $lavado))->assertOk();
        $this->get(route('lavados.edit', $lavado))->assertOk();
        $this->get(route('lavados.confirmar', $lavado))->assertOk();
        $this->get(route('lavados.ticket', $lavado))->assertOk()->assertSee('x2');
    }

    public function test_update_guarda_la_cantidad_de_los_servicios_por_unidad(): void
    {
        $lavado = Lavado::factory()->create([
            'tipo_vehiculo_id' => $this->tipoVehiculo->id,
            'user_id' => $this->user->id,
            'fecha' => now()->toDateString(),
            'precio' => 50,
            'total' => 50,
            'estado' => 'pendiente',
        ]);

        $response = $this->actingAs($this->user)->put(route('lavados.update', $lavado), $this->payload([
            'precio' => 105,
            'total' => 105,
            'metodo_pago' => 'efectivo',
            'servicios' => [
                ['servicio_id' => $this->porUnidad->id, 'cantidad' => 3],
                ['servicio_id' => $this->normal->id, 'cantidad' => 9],
            ],
        ]));

        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('detalle_servicios', [
            'lavado_id' => $lavado->id,
            'servicio_id' => $this->porUnidad->id,
            'cantidad' => 3,
        ]);
        $this->assertDatabaseHas('detalle_servicios', [
            'lavado_id' => $lavado->id,
            'servicio_id' => $this->normal->id,
            'cantidad' => 1,
        ]);
    }

    public function test_edit_rehidrata_los_servicios_desde_old_tras_un_error_de_validacion(): void
    {
        $lavado = Lavado::factory()->create([
            'tipo_vehiculo_id' => $this->tipoVehiculo->id,
            'user_id' => $this->user->id,
            'fecha' => now()->toDateString(),
            'precio' => 50,
            'total' => 50,
            'estado' => 'pendiente',
        ]);

        // `total` en 0 fuerza el error de validación; la tabla de servicios
        // debe volver con lo que el usuario había dejado (no con la BD).
        $response = $this->actingAs($this->user)
            ->from(route('lavados.edit', $lavado))
            ->followingRedirects()
            ->put(route('lavados.update', $lavado), $this->payload([
                'precio' => 65,
                'total' => 0,
                'metodo_pago' => 'efectivo',
                'servicios' => [
                    ['servicio_id' => $this->porUnidad->id, 'cantidad' => 4],
                ],
            ]));

        $response->assertOk()->assertViewIs('lavados.edit');

        $servicios = $response->viewData('serviciosExistentes');

        $this->assertSame([$this->porUnidad->id], array_column($servicios, 'id'));
        $this->assertSame(4, $servicios[0]['cantidad']);
    }

    public function test_update_ignora_precio_base_manipulado_si_no_cambian_las_lineas(): void
    {
        $lavado = Lavado::factory()->create([
            'tipo_vehiculo_id' => $this->tipoVehiculo->id,
            'user_id' => $this->user->id,
            'fecha' => now()->toDateString(),
            'precio' => 50,
            'total' => 50,
            'estado' => 'pendiente',
        ]);

        $this->actingAs($this->user)->put(route('lavados.update', $lavado), $this->payload([
            'precio' => 1,
            'total' => 40,
            'metodo_pago' => 'efectivo',
        ]))->assertSessionHasNoErrors();

        $this->assertSame(50.0, (float) $lavado->fresh()->precio);
        $this->assertSame(40.0, (float) $lavado->fresh()->total);
    }

    public function test_update_rechaza_precio_base_manipulado_al_cambiar_servicios(): void
    {
        $lavado = Lavado::factory()->create([
            'tipo_vehiculo_id' => $this->tipoVehiculo->id,
            'user_id' => $this->user->id,
            'fecha' => now()->toDateString(),
            'precio' => 50,
            'total' => 50,
            'estado' => 'pendiente',
        ]);

        $response = $this->actingAs($this->user)->put(route('lavados.update', $lavado), $this->payload([
            'precio' => 1,
            'total' => 1,
            'metodo_pago' => 'efectivo',
            'servicios' => [
                ['servicio_id' => $this->porUnidad->id, 'cantidad' => 1],
            ],
        ]));

        $response->assertSessionHasErrors('precio');
        $this->assertSame(50.0, (float) $lavado->fresh()->precio);
    }

    public function test_update_acepta_descuento_dentro_del_tope(): void
    {
        $lavado = Lavado::factory()->create([
            'tipo_vehiculo_id' => $this->tipoVehiculo->id,
            'user_id' => $this->user->id,
            'fecha' => now()->toDateString(),
            'precio' => 50,
            'total' => 50,
            'estado' => 'pendiente',
        ]);

        $this->actingAs($this->user)->put(route('lavados.update', $lavado), $this->payload([
            'precio' => 50,
            'total' => 40,
            'metodo_pago' => 'efectivo',
        ]))->assertSessionHasNoErrors();

        $this->assertSame(50.0, (float) $lavado->fresh()->precio);
        $this->assertSame(40.0, (float) $lavado->fresh()->total);
    }

    public function test_update_conserva_el_precio_cotizado_si_el_catalogo_cambia(): void
    {
        $lavado = Lavado::factory()->create([
            'tipo_vehiculo_id' => $this->tipoVehiculo->id,
            'user_id' => $this->user->id,
            'fecha' => now()->toDateString(),
            'precio' => 65,
            'total' => 65,
            'estado' => 'pendiente',
        ]);
        $lavado->servicios()->attach($this->porUnidad->id, ['cantidad' => 1]);

        // El catálogo sube de 15 a 20, pero el ticket ya estaba cotizado a 65.
        $this->porUnidad->update(['precio' => 20]);

        $this->actingAs($this->user)->put(route('lavados.update', $lavado), $this->payload([
            'precio' => 70,
            'total' => 65,
            'metodo_pago' => 'efectivo',
            'servicios' => [
                ['servicio_id' => $this->porUnidad->id, 'cantidad' => 1],
            ],
        ]))->assertSessionHasNoErrors();

        $this->assertSame(65.0, (float) $lavado->fresh()->precio);
        $this->assertSame(65.0, (float) $lavado->fresh()->total);
    }
}
