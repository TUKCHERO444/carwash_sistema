<?php

namespace Tests\Feature;

use App\Models\MetodoPago;
use App\Models\Servicio;
use App\Models\TipoVehiculo;
use App\Models\Trabajador;
use App\Models\User;
use App\Services\IA\DatasetEta;
use App\Services\IA\RegresionLineal;
use Database\Seeders\HistorialIaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Fase 1.2: el modelo debe recuperar los coeficientes inyectados por el
 * generador de historia sintética.
 *
 * Es la prueba de que la señal es aprendible y no está hardcodeada: si el
 * generador cambia, el test falla.
 */
class IaSenalSinteticaTest extends TestCase
{
    use RefreshDatabase;

    public function test_recupera_los_coeficientes_inyectados_por_el_generador(): void
    {
        config([
            'ia.demo.dias' => 90,
            'ia.demo.base_diaria' => 8,
            'ia.demo.clientes_minimos' => 50,
            'ia.demo.semilla' => 20261125,
        ]);

        $this->prepararCatalogo();

        $this->seed(HistorialIaSeeder::class);

        $dataset = (new DatasetEta((float) config('ia.eta.percentil_recorte', 0.99)))->construir();

        $this->assertGreaterThanOrEqual(250, count($dataset['y']));
        $this->assertCount(count($dataset['y']), $dataset['x']);

        $regresion = new RegresionLineal;

        $modelo = $regresion->entrenar(
            $dataset['x'],
            $dataset['y'],
            (float) config('ia.eta.lambda', 1.0),
            (array) config('ia.eta.restricciones_signo', []),
            $dataset['columnas'],
        );

        $beta = array_combine($dataset['columnas'], $modelo['beta']);

        $this->assertArrayHasKey('n_servicios', $beta);
        $this->assertArrayHasKey('cola', $beta);

        // Coeficientes inyectados: 5.5 minutos por servicio y 8.0 por orden en cola.
        $this->assertGreaterThanOrEqual(4.4, $beta['n_servicios']);
        $this->assertLessThanOrEqual(6.6, $beta['n_servicios']);
        $this->assertGreaterThanOrEqual(6.4, $beta['cola']);
        $this->assertLessThanOrEqual(9.6, $beta['cola']);

        // La suciedad ahora es una feature observada: debe aprenderse.
        $this->assertArrayHasKey('suciedad_normal', $beta);
        $this->assertArrayHasKey('suciedad_muy_sucio', $beta);
        $this->assertGreaterThanOrEqual(0.0, $beta['suciedad_normal']);
        $this->assertGreaterThan($beta['suciedad_normal'], $beta['suciedad_muy_sucio']);

        $metricas = $regresion->evaluar($modelo, $dataset['x'], $dataset['y']);

        $this->assertGreaterThan(0.5, $metricas['r2']);
        $this->assertLessThan(20.0, $metricas['mae']);
    }

    private function prepararCatalogo(): void
    {
        User::factory()->create();

        // Precios fijos y bien diferenciados: evita colinealidad artificial
        // entre `precio` y `n_servicios` y hace la prueba reproducible.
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

        // Las migraciones ya crean los métodos base.
        MetodoPago::firstOrCreate(
            ['codigo' => 'efectivo'],
            ['nombre' => 'Efectivo', 'activo' => true, 'es_efectivo' => true, 'orden' => 1]
        );
        MetodoPago::firstOrCreate(
            ['codigo' => 'yape'],
            ['nombre' => 'Yape', 'activo' => true, 'es_efectivo' => false, 'orden' => 2]
        );

        Trabajador::factory()->count(5)->create();
    }
}
