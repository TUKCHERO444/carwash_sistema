<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\DetalleServicio;
use App\Models\IaEntrenamiento;
use App\Models\Lavado;
use App\Models\MetodoPago;
use App\Models\Pago;
use App\Models\Servicio;
use App\Models\TipoVehiculo;
use App\Models\Trabajador;
use App\Models\User;
use App\Services\IA\TiempoEstimadoService;
use Database\Seeders\HistorialIaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Fase 3: servicio de tiempo de atención.
 *
 * Cubre el contrato del endpoint, el entrenamiento con persistencia de
 * métricas, la política de fallback y el cálculo en lote de la cola.
 */
class IaTiempoEstimadoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'ia.demo.dias' => 30,
            'ia.demo.base_diaria' => 8,
            'ia.demo.clientes_minimos' => 30,
            'ia.demo.semilla' => 20261125,
        ]);
    }

    public function test_sin_datos_devuelve_estimacion_base_sin_romper(): void
    {
        $datos = $this->getJson('/tiempo-estimado')->assertOk()->json();

        $this->assertSame('estimación base', $datos['origen']);
        $this->assertSame(0, $datos['n_muestra']);
        $this->assertSame(0, $datos['minutos_estimados'] % 5);
        $this->assertLessThanOrEqual($datos['minutos_estimados'], $datos['rango'][0]);
        $this->assertGreaterThanOrEqual($datos['minutos_estimados'], $datos['rango'][1]);
    }

    public function test_entrena_y_usa_el_modelo_con_historia_suficiente(): void
    {
        $this->prepararCatalogoYHistoria();

        $servicios = Servicio::query()->orderBy('id')->pluck('id')->take(2)->all();
        $tipo = TipoVehiculo::query()->orderBy('id')->value('id');

        $url = '/tiempo-estimado?tipo_vehiculo='.$tipo
            .'&servicios[]='.$servicios[0]
            .'&servicios[]='.$servicios[1];

        $respuesta = $this->getJson($url)
            ->assertOk()
            ->assertHeader('Cache-Control', 'max-age=60, public');

        $datos = $respuesta->json();

        $this->assertSame('modelo', $datos['origen']);
        $this->assertGreaterThanOrEqual(200, $datos['n_muestra']);
        $this->assertSame(0, $datos['minutos_estimados'] % 5);
        $this->assertLessThanOrEqual($datos['minutos_estimados'], $datos['rango'][0]);
        $this->assertGreaterThanOrEqual($datos['minutos_estimados'], $datos['rango'][1]);
    }

    public function test_persiste_metricas_y_el_hash_es_reproducible(): void
    {
        $this->prepararCatalogoYHistoria();

        $servicio = app(TiempoEstimadoService::class);

        $primera = $servicio->entrenarYGuardar();
        $this->travel(61)->minutes();
        $segunda = $servicio->entrenarYGuardar();

        $this->assertNotNull($primera);
        $this->assertNotNull($segunda);
        $this->assertSame($primera->hash, $segunda->hash);
        $this->assertSame(64, strlen($primera->hash));
        $this->assertGreaterThan(0, $primera->n);
        $this->assertGreaterThan(0.0, $primera->mae);

        $this->assertSame(
            2,
            IaEntrenamiento::query()->where('modelo', 'eta')->count()
        );
    }

    public function test_politica_de_fallback_en_escalera(): void
    {
        $servicio = app(TiempoEstimadoService::class);

        $this->assertSame('estimación base', $servicio->estrategia(0, 0.5));
        $this->assertSame('estimación base', $servicio->estrategia(14, 0.5));
        $this->assertSame('media histórica', $servicio->estrategia(30, 0.5));
        $this->assertSame('media histórica', $servicio->estrategia(250, -0.01));
        $this->assertSame('modelo (muestra limitada)', $servicio->estrategia(100, 0.2));
        $this->assertSame('modelo', $servicio->estrategia(250, 0.2));
    }

    public function test_el_endpoint_publico_no_modifica_datos_de_negocio(): void
    {
        $this->prepararCatalogoYHistoria();

        $lavados = Lavado::query()->count();
        $pagos = Pago::query()->count();
        $servicios = DetalleServicio::query()->count();

        $this->getJson('/tiempo-estimado')->assertOk();

        $this->assertSame($lavados, Lavado::query()->count());
        $this->assertSame($pagos, Pago::query()->count());
        $this->assertSame($servicios, DetalleServicio::query()->count());
    }

    public function test_estima_en_lote_para_la_cola_del_panel(): void
    {
        $this->prepararCatalogoYHistoria();

        $cliente = Cliente::query()->with('vehiculos')->firstOrFail();
        $vehiculo = $cliente->vehiculos->firstOrFail();

        $lavado = Lavado::create([
            'cliente_id' => $cliente->id,
            'vehiculo_id' => $vehiculo->placa,
            'tipo_vehiculo_id' => TipoVehiculo::query()->value('id'),
            'fecha' => now()->toDateString(),
            'estado' => 'pendiente',
            'precio' => 150,
            'total' => 150,
            'user_id' => User::query()->value('id'),
            'atencion_inicio_at' => now(),
        ]);

        $lavado->loadCount('servicios');

        $resultado = app(TiempoEstimadoService::class)->estimarLote(collect([$lavado]));

        $this->assertArrayHasKey($lavado->id, $resultado);
        $this->assertSame(0, $resultado[$lavado->id]->minutos % 5);
    }

    private function prepararCatalogoYHistoria(): void
    {
        User::factory()->create();

        TipoVehiculo::create(['nombre' => 'Auto', 'descripcion' => null, 'precio' => 30]);
        TipoVehiculo::create(['nombre' => 'Camioneta', 'descripcion' => null, 'precio' => 45]);

        foreach ([60, 150, 240, 320] as $indice => $precio) {
            Servicio::create([
                'nombre' => 'Servicio '.$indice,
                'descripcion' => null,
                'precio' => $precio,
                'activo' => true,
                'orden' => $indice,
            ]);
        }

        MetodoPago::firstOrCreate(
            ['codigo' => 'efectivo'],
            ['nombre' => 'Efectivo', 'activo' => true, 'es_efectivo' => true, 'orden' => 1]
        );
        MetodoPago::firstOrCreate(
            ['codigo' => 'yape'],
            ['nombre' => 'Yape', 'activo' => true, 'es_efectivo' => false, 'orden' => 2]
        );

        Trabajador::factory()->count(5)->create();

        $this->seed(HistorialIaSeeder::class);
    }
}
