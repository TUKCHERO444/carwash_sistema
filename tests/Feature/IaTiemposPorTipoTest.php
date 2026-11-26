<?php

namespace Tests\Feature;

use App\Models\MetodoPago;
use App\Models\Servicio;
use App\Models\Trabajador;
use App\Models\User;
use Database\Seeders\HistorialIaSeeder;
use Database\Seeders\TipoVehiculoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Fase 1.3: el estándar de tiempos por carrocería.
 *
 * Verifica que la historia sintética respete el orden esperado (moto <
 * hatchback < SUV grande) y que exista variabilidad real: un vehículo chico
 * muy sucio puede superar a uno grande limpio.
 */
class IaTiemposPorTipoTest extends TestCase
{
    use RefreshDatabase;

    public function test_los_tiempos_promedio_crecen_con_el_tamano_del_vehiculo(): void
    {
        $this->prepararHistoria();

        $filas = $this->promediosPorTipo();

        $this->assertArrayHasKey('Moto Lineal', $filas);
        $this->assertArrayHasKey('Hatchback', $filas);
        $this->assertArrayHasKey('Sedan Compacto', $filas);
        $this->assertArrayHasKey('Pickup Doble Cabina', $filas);
        $this->assertArrayHasKey('SUV Grande', $filas);

        $moto = (float) $filas['Moto Lineal']->promedio;
        $hatchback = (float) $filas['Hatchback']->promedio;
        $sedan = (float) $filas['Sedan Compacto']->promedio;
        $pickup = (float) $filas['Pickup Doble Cabina']->promedio;
        $suvGrande = (float) $filas['SUV Grande']->promedio;

        $this->assertLessThan($hatchback, $moto);
        $this->assertLessThan($pickup, $hatchback);
        $this->assertGreaterThan($sedan, $suvGrande);
    }

    public function test_la_suciedad_genera_variabilidad_y_rompe_la_regla_a_veces(): void
    {
        $this->prepararHistoria();

        $filas = $this->promediosPorTipo();

        $hatchback = $filas['Hatchback'];
        $pickup = $filas['Pickup Doble Cabina'];

        // Variabilidad dentro del mismo tipo.
        $this->assertGreaterThanOrEqual(
            15.0,
            (float) $hatchback->maximo - (float) $hatchback->minimo
        );

        // Un hatchback muy sucio puede tardar más que un pickup limpio.
        $this->assertGreaterThan((float) $pickup->minimo, (float) $hatchback->maximo);
    }

    /**
     * @return Collection<string, object>
     */
    private function promediosPorTipo()
    {
        return DB::table('lavados')
            ->join('tipos_vehiculo', 'tipos_vehiculo.id', '=', 'lavados.tipo_vehiculo_id')
            ->where('lavados.estado', 'confirmado')
            ->groupBy('tipos_vehiculo.nombre')
            ->selectRaw('
                tipos_vehiculo.nombre,
                COUNT(*) as n,
                AVG(lavados.tiempo_atencion_minutos) as promedio,
                MIN(lavados.tiempo_atencion_minutos) as minimo,
                MAX(lavados.tiempo_atencion_minutos) as maximo
            ')
            ->get()
            ->keyBy('nombre');
    }

    private function prepararHistoria(): void
    {
        config([
            'ia.demo.dias' => 60,
            'ia.demo.base_diaria' => 8,
            'ia.demo.clientes_minimos' => 80,
            'ia.demo.semilla' => 20261125,
        ]);

        $this->seed(TipoVehiculoSeeder::class);

        User::factory()->create();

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

        Trabajador::factory()->count(6)->create();

        $this->seed(HistorialIaSeeder::class);
    }
}
