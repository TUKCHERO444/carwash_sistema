<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\IaEntrenamiento;
use App\Models\MetodoPago;
use App\Models\Producto;
use App\Models\Trabajador;
use App\Models\User;
use App\Models\Vehiculo;
use App\Services\IA\DatasetCambioAceite;
use App\Services\IA\TiempoCambioAceiteService;
use Database\Seeders\HistorialIaCambiosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Motor propio de cambios de aceite.
 */
class TiempoCambioAceiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'ia.demo.dias' => 60,
            'ia.demo.cambios_base_diaria' => 4,
            'ia.demo.semilla' => 20261125,
        ]);
    }

    public function test_sin_datos_usa_la_tabla_base(): void
    {
        $servicio = app(TiempoCambioAceiteService::class);

        $estimacion = $servicio->estimar(2, 100);
        $this->assertSame('estimación base', $estimacion->origen);
        $this->assertSame(0, $estimacion->nMuestra);
        $this->assertSame(0, $estimacion->minutos % 5);
        $this->assertNull($servicio->entrenarYGuardar());
    }

    public function test_entrena_con_productos_y_estima_con_el_modelo(): void
    {
        $this->prepararHistoria();

        $dataset = app(DatasetCambioAceite::class)->construir();

        $this->assertGreaterThanOrEqual(150, count($dataset['y']));
        $this->assertContains('n_productos', $dataset['columnas']);
        $this->assertContains('total', $dataset['columnas']);
        $this->assertContains('cola', $dataset['columnas']);
        $this->assertContains('trabajadores_asignados', $dataset['columnas']);
        $this->assertContains('carga_por_trabajador', $dataset['columnas']);

        $idxAsignados = array_search('trabajadores_asignados', $dataset['columnas'], true);
        $idxCarga = array_search('carga_por_trabajador', $dataset['columnas'], true);

        $this->assertGreaterThanOrEqual(1.0, $dataset['x'][0][$idxAsignados]);
        $this->assertGreaterThan(0.0, $dataset['x'][0][$idxCarga]);

        $servicio = app(TiempoCambioAceiteService::class);
        $estimacion = $servicio->estimar(2, 120);

        $this->assertStringStartsWith('modelo', $estimacion->origen);
        $this->assertGreaterThanOrEqual(15, $estimacion->minutos);
        $this->assertLessThanOrEqual(240, $estimacion->minutos);
        $this->assertLessThanOrEqual($estimacion->minutos, $estimacion->minimo);
        $this->assertGreaterThanOrEqual($estimacion->minutos, $estimacion->maximo);

        $metricas = $servicio->entrenarYGuardar();

        $this->assertNotNull($metricas);
        $this->assertSame('eta_cambio', $metricas->modelo);
        $this->assertTrue(IaEntrenamiento::query()->where('modelo', 'eta_cambio')->exists());
    }

    private function prepararHistoria(): void
    {
        User::factory()->create();

        $cliente = Cliente::factory()->create();
        Vehiculo::create([
            'placa' => 'XYZ123',
            'cliente_id' => $cliente->id,
        ]);

        Producto::factory()->count(4)->create([
            'destino' => 'comercial',
            'activo' => true,
            'precio_venta' => 30,
            'stock' => 100,
            'inventario' => 100,
        ]);

        MetodoPago::firstOrCreate(
            ['codigo' => 'efectivo'],
            ['nombre' => 'Efectivo', 'activo' => true, 'es_efectivo' => true, 'orden' => 1]
        );

        Trabajador::factory()->count(6)->create();

        $this->seed(HistorialIaCambiosSeeder::class);
    }
}
