<?php

namespace Tests\Feature\Asistencia;

use App\Models\Asistencia;
use App\Models\CambioAceite;
use App\Models\Lavado;
use App\Models\Producto;
use App\Models\Servicio;
use App\Models\TipoVehiculo;
use App\Models\Trabajador;
use App\Models\User;
use App\Services\AsistenciaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Feature: asistencia-trabajadores-lavados-cambio-aceite
 * Properties 1-6 del documento de diseño.
 */
class AsistenciaOperacionesPropertyTest extends TestCase
{
    use RefreshDatabase;

    private const ITERACIONES = 100;

    private User $user;

    private TipoVehiculo $tipoVehiculo;

    private Servicio $servicio;

    private Producto $producto;

    /** @var array<int, Trabajador> */
    private array $activos = [];

    /** @var array<int, Trabajador> */
    private array $inactivos = [];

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
            'stock' => 100,
            'inventario' => 100,
            'activo' => true,
        ]);

        foreach (range(1, 4) as $i) {
            $this->activos[] = Trabajador::factory()->create(['nombre' => "Activo{$i}"]);
        }

        foreach (range(1, 2) as $i) {
            $this->inactivos[] = Trabajador::factory()->create([
                'nombre' => "Inactivo{$i}",
                'estado' => false,
            ]);
        }
    }

    private function servicioAsistencia(): AsistenciaService
    {
        return app(AsistenciaService::class);
    }

    private function horaAleatoria(): string
    {
        return sprintf('%02d:%02d', mt_rand(0, 23), mt_rand(0, 59));
    }

    private function marcar(Trabajador $trabajador, ?string $fecha = null, ?string $hora = null): Asistencia
    {
        return Asistencia::create([
            'trabajador_id' => $trabajador->id,
            'fecha' => $fecha ?? now()->toDateString(),
            'hora_entrada' => $hora ?? $this->horaAleatoria(),
        ]);
    }

    private function limpiarOperaciones(): void
    {
        Asistencia::query()->delete();
        Lavado::query()->delete();
        CambioAceite::query()->delete();
    }

    private function payloadLavado(array $trabajadores, array $overrides = []): array
    {
        return array_merge([
            'tipo_vehiculo_id' => $this->tipoVehiculo->id,
            'placa' => 'ABC123',
            'nombre' => 'Cliente Prueba',
            'fecha' => now()->toDateString(),
            'trabajadores_ids' => $trabajadores,
            'precio' => 50.00,
            'total' => 50.00,
            'metodo_pago' => 'efectivo',
        ], $overrides);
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

    /**
     * Property 1 — Listado exacto: solo activos marcados, sin duplicados,
     * ordenados por hora de entrada, nombre e id.
     */
    public function test_property_1_listado_exacto_de_asistentes(): void
    {
        $servicio = $this->servicioAsistencia();

        for ($i = 0; $i < self::ITERACIONES; $i++) {
            $this->limpiarOperaciones();

            $esperados = [];

            foreach ($this->activos as $trabajador) {
                if (mt_rand(0, 1) === 0) {
                    continue;
                }

                $hora = $this->horaAleatoria();
                $this->marcar($trabajador, null, $hora);
                $esperados[] = [
                    'id' => $trabajador->id,
                    'hora' => $hora,
                    'nombre' => $trabajador->nombre,
                ];
            }

            // Un inactivo marcado nunca debe aparecer.
            $this->marcar($this->inactivos[array_rand($this->inactivos)]);

            usort($esperados, function (array $a, array $b): int {
                return strcmp($a['hora'], $b['hora'])
                    ?: strcmp($a['nombre'], $b['nombre'])
                    ?: $a['id'] <=> $b['id'];
            });

            $this->assertSame(
                array_column($esperados, 'id'),
                $servicio->trabajadoresAsistentes()->pluck('id')->all(),
                "Iteración {$i}: el listado no coincide con los asistentes activos."
            );
        }
    }

    /**
     * Property 2 — Rechazo de no asistentes: un activo sin marca de hoy no
     * puede usarse como selección nueva en store.
     */
    public function test_property_2_store_rechaza_no_asistentes(): void
    {
        for ($i = 0; $i < self::ITERACIONES; $i++) {
            $this->limpiarOperaciones();

            $trabajador = $this->activos[array_rand($this->activos)];
            $endpoint = mt_rand(0, 1) === 0 ? 'lavados.store' : 'cambio-aceite.store';
            $payload = $endpoint === 'lavados.store'
                ? $this->payloadLavado([$trabajador->id])
                : $this->payloadCambio([$trabajador->id]);

            $response = $this->actingAs($this->user)->post(route($endpoint), $payload);

            $response->assertSessionHasErrors('trabajadores_ids');
            $this->assertDatabaseCount('lavados', 0);
            $this->assertDatabaseCount('cambio_aceites', 0);
        }
    }

    /**
     * Property 3 — Conservación histórica: reenviar el mismo conjunto de
     * asignados en update conserva exactamente el pivote.
     */
    public function test_property_3_update_conserva_los_asignados(): void
    {
        for ($i = 0; $i < self::ITERACIONES; $i++) {
            $this->limpiarOperaciones();

            $asignados = collect($this->activos)
                ->filter(fn () => mt_rand(0, 1) === 1)
                ->values();

            if ($asignados->isEmpty()) {
                $asignados = collect([$this->activos[0]]);
            }

            $lavado = $this->lavadoPendiente(...$asignados->all());

            $response = $this->actingAs($this->user)
                ->put(route('lavados.update', $lavado), $this->payloadLavado(
                    $asignados->pluck('id')->all()
                ));

            $response->assertSessionHasNoErrors();
            $this->assertSame(
                $asignados->pluck('id')->sort()->values()->all(),
                $lavado->fresh()->trabajadores->pluck('id')->sort()->values()->all(),
                "Iteración {$i}: se perdió o alteró el pivote histórico."
            );
        }
    }

    /**
     * Property 4 — Aislamiento por fecha: una marca de otra fecha no habilita
     * al trabajador en el día operativo.
     */
    public function test_property_4_marcas_de_otra_fecha_no_habilitan(): void
    {
        $servicio = $this->servicioAsistencia();

        for ($i = 0; $i < self::ITERACIONES; $i++) {
            $this->limpiarOperaciones();

            $trabajador = $this->activos[array_rand($this->activos)];
            $dias = mt_rand(1, 365) * (mt_rand(0, 1) === 1 ? 1 : -1);
            $fecha = now()->addDays($dias)->toDateString();

            $this->marcar($trabajador, $fecha);

            $this->assertNotContains(
                $trabajador->id,
                $servicio->idsAsistentes(),
                "Iteración {$i}: una marca de {$fecha} habilitó al trabajador hoy."
            );
        }
    }

    /**
     * Property 5 — Cambio de día: un formulario armado con las asistencias de
     * ayer deja de ser válido al enviar hoy.
     */
    public function test_property_5_cambio_de_dia_invalida_los_ids(): void
    {
        $hoy = now()->copy();
        $servicio = $this->servicioAsistencia();

        try {
            for ($i = 0; $i < self::ITERACIONES; $i++) {
                $this->limpiarOperaciones();

                $trabajador = $this->activos[array_rand($this->activos)];
                $ayer = $hoy->copy()->subDays(mt_rand(1, 30));

                Carbon::setTestNow($ayer);
                $this->marcar($trabajador);

                Carbon::setTestNow($hoy);

                $this->assertNotContains(
                    $trabajador->id,
                    $servicio->idsAsistentes(),
                    "Iteración {$i}: la marca de ayer sigue habilitando hoy."
                );

                $response = $this->actingAs($this->user)
                    ->post(route('lavados.store'), $this->payloadLavado([$trabajador->id]));

                $response->assertSessionHasErrors('trabajadores_ids');
                $this->assertDatabaseCount('lavados', 0);
            }
        } finally {
            Carbon::setTestNow();
        }
    }

    /**
     * Property 6 — Inactivos: nunca aparecen como opción nueva, pero sí se
     * aceptan como asignación conservada del mismo registro.
     */
    public function test_property_6_inactivos_solo_se_aceptan_conservados(): void
    {
        $servicio = $this->servicioAsistencia();

        for ($i = 0; $i < self::ITERACIONES; $i++) {
            $this->limpiarOperaciones();

            $inactivo = $this->inactivos[array_rand($this->inactivos)];
            $this->marcar($inactivo);

            $this->assertNotContains(
                $inactivo->id,
                $servicio->idsAsistentes(),
                "Iteración {$i}: un inactivo apareció como opción nueva."
            );

            $response = $this->actingAs($this->user)
                ->post(route('lavados.store'), $this->payloadLavado([$inactivo->id]));

            $response->assertSessionHasErrors('trabajadores_ids');
            $this->assertDatabaseCount('lavados', 0);

            $lavado = $this->lavadoPendiente($inactivo);

            $this->actingAs($this->user)
                ->put(route('lavados.update', $lavado), $this->payloadLavado([$inactivo->id]))
                ->assertSessionHasNoErrors();

            $this->assertSame(
                [$inactivo->id],
                $lavado->fresh()->trabajadores->pluck('id')->all(),
                "Iteración {$i}: no se conservó el inactivo ya asignado."
            );
        }
    }
}
