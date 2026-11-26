<?php

namespace Tests\Feature;

use App\Models\Lavado;
use App\Models\MetodoPago;
use App\Models\Pago;
use App\Models\Servicio;
use App\Models\TipoVehiculo;
use App\Models\Trabajador;
use App\Models\User;
use App\Services\IA\DatasetEta;
use App\Services\IA\TiempoEstimadoService;
use Carbon\CarbonImmutable;
use Database\Seeders\HistorialIaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * Propiedades del Motor A (tiempo de atención).
 *
 * Cada propiedad se ejecuta con combinaciones aleatorias sobre la historia
 * sintética; no buscan valores exactos sino invariantes del dominio.
 */
class IaOperativaPropertyTest extends TestCase
{
    use RefreshDatabase;

    private CarbonImmutable $ahora;

    /** @var array<int, int> */
    private array $tipos = [];

    /** @var array<int, int> */
    private array $servicios = [];

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'ia.demo.dias' => 30,
            'ia.demo.base_diaria' => 8,
            'ia.demo.clientes_minimos' => 30,
            'ia.demo.semilla' => 20261125,
            'ia.eta.cache_segundos' => 600,
        ]);

        $this->prepararCatalogoYHistoria();

        $this->ahora = CarbonImmutable::parse('2026-11-24 10:30:00');
        $this->tipos = TipoVehiculo::query()->pluck('id')->map(fn ($id) => (int) $id)->all();
        $this->servicios = Servicio::query()->pluck('id')->map(fn ($id) => (int) $id)->all();

        mt_srand(20261125);
        Cache::flush();
    }

    public function test_propiedad_1_estimacion_no_negativa_y_acotada(): void
    {
        $servicio = app(TiempoEstimadoService::class);

        // Feature: ia-operativa, Property 1: toda estimación es no negativa y acotada.
        for ($i = 0; $i < 50; $i++) {
            $estimacion = $servicio->estimar($this->tipoAleatorio(), $this->subsetAleatorio(), $this->ahora);

            $this->assertGreaterThanOrEqual(15, $estimacion->minutos);
            $this->assertLessThanOrEqual(240, $estimacion->minutos);
            $this->assertGreaterThanOrEqual(0, $estimacion->minimo);
            $this->assertLessThanOrEqual(240, $estimacion->maximo);
        }
    }

    public function test_propiedad_2_agregar_un_servicio_no_reduce_la_estimacion(): void
    {
        $servicio = app(TiempoEstimadoService::class);

        // Feature: ia-operativa, Property 2: agregar un servicio no reduce el tiempo estimado.
        for ($i = 0; $i < 20; $i++) {
            $base = $this->subsetAleatorio();
            $disponibles = array_values(array_diff($this->servicios, $base));

            if ($disponibles === []) {
                continue;
            }

            $extra = $disponibles[array_rand($disponibles)];
            $tipo = $this->tipoAleatorio();

            $sinExtra = $servicio->estimar($tipo, $base, $this->ahora);
            $conExtra = $servicio->estimar($tipo, [...$base, $extra], $this->ahora);

            $this->assertGreaterThanOrEqual($sinExtra->minutos, $conExtra->minutos);
        }
    }

    public function test_propiedad_3_y_4_rango_contiene_al_punto_y_redondeo(): void
    {
        $servicio = app(TiempoEstimadoService::class);

        // Feature: ia-operativa, Property 3: el rango contiene al punto estimado.
        // Feature: ia-operativa, Property 4: la estimación se redondea a múltiplos de 5.
        for ($i = 0; $i < 30; $i++) {
            $estimacion = $servicio->estimar($this->tipoAleatorio(), $this->subsetAleatorio(), $this->ahora);

            $this->assertLessThanOrEqual($estimacion->minutos, $estimacion->minimo);
            $this->assertGreaterThanOrEqual($estimacion->minutos, $estimacion->maximo);
            $this->assertSame(0, $estimacion->minutos % 5);
        }
    }

    public function test_propiedad_5_la_estimacion_es_determinista(): void
    {
        $servicio = app(TiempoEstimadoService::class);
        $tipo = $this->tipos[0];
        $ids = array_slice($this->servicios, 0, 2);

        // Feature: ia-operativa, Property 5: misma entrada y modelo producen la misma salida.
        $primera = $servicio->estimar($tipo, $ids, $this->ahora);
        $segunda = $servicio->estimar($tipo, $ids, $this->ahora);

        $this->assertSame($primera->toArray(), $segunda->toArray());
    }

    public function test_propiedad_9_el_dataset_no_usa_informacion_futura(): void
    {
        $dataset = app(DatasetEta::class)->construir();

        // Feature: ia-operativa, Property 9: las features no incluyen campos calculados al cerrar la orden.
        foreach (['tiempo_atencion_minutos', 'atencion_fin_at', 'total', 'updated_at'] as $prohibida) {
            $this->assertNotContains($prohibida, $dataset['columnas']);
        }

        $this->assertContains('cola', $dataset['columnas']);
        $this->assertContains('personal', $dataset['columnas']);
        $this->assertContains('suciedad_normal', $dataset['columnas']);
        $this->assertContains('suciedad_muy_sucio', $dataset['columnas']);
    }

    public function test_propiedad_11_la_suciedad_no_reduce_la_estimacion(): void
    {
        $servicio = app(TiempoEstimadoService::class);
        $tipo = $this->tipos[0];
        $ids = array_slice($this->servicios, 0, 2);

        // Feature: ia-operativa, Property 11: a igual orden, más suciedad no reduce el tiempo.
        $limpio = $servicio->estimar($tipo, $ids, $this->ahora, 'limpio');
        $normal = $servicio->estimar($tipo, $ids, $this->ahora, 'normal');
        $muySucio = $servicio->estimar($tipo, $ids, $this->ahora, 'muy_sucio');

        $this->assertGreaterThanOrEqual($limpio->minutos, $normal->minutos);
        $this->assertGreaterThanOrEqual($normal->minutos, $muySucio->minutos);
    }

    public function test_propiedad_10_degradacion_sin_datos(): void
    {
        Pago::query()->where('pagable_type', Lavado::class)->delete();
        Lavado::query()->delete();
        Cache::flush();

        $estimacion = app(TiempoEstimadoService::class)
            ->estimar(null, [$this->servicios[0]], $this->ahora);

        // Feature: ia-operativa, Property 10: sin datos se usa la base y no se lanza excepción.
        $this->assertSame('estimación base', $estimacion->origen);
        $this->assertSame(0, $estimacion->nMuestra);
        $this->assertGreaterThan(0, $estimacion->minutos);
    }

    private function tipoAleatorio(): ?int
    {
        return mt_rand(0, 4) === 0 ? null : $this->tipos[array_rand($this->tipos)];
    }

    /**
     * @return array<int, int>
     */
    private function subsetAleatorio(): array
    {
        $maximo = min(4, count($this->servicios));
        $cantidad = mt_rand(0, $maximo);

        if ($cantidad === 0) {
            return [];
        }

        $claves = (array) array_rand($this->servicios, $cantidad);

        return array_map(fn (int $clave) => $this->servicios[$clave], $claves);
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
