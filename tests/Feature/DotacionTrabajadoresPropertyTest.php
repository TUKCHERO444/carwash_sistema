<?php

namespace Tests\Feature;

use App\Models\Asistencia;
use App\Models\IaDotacion;
use App\Models\Lavado;
use App\Models\Trabajador;
use App\Services\IA\CalculoDotacion;
use App\Services\IA\DotacionTrabajadoresService;
use App\Services\IA\SaludModeloService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * Propiedades de la dotación diaria de trabajadores.
 *
 * Cada propiedad corre con combinaciones aleatorias y verifica invariantes del
 * dominio, no valores exactos.
 */
class DotacionTrabajadoresPropertyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        mt_srand(20261127);
        Cache::flush();
        config(['ia.activo' => true]);
    }

    public function test_propiedad_1_recomendacion_minima(): void
    {
        $calculo = app(CalculoDotacion::class);

        // Feature: ia-dotacion-trabajadores, Property 1: la recomendación es ≥ 1 en día operativo.
        for ($i = 0; $i < 100; $i++) {
            $recomendado = $calculo->calcular($this->aleatorio(0, 500), $this->aleatorio(1, 240));

            $this->assertGreaterThanOrEqual(1, $recomendado);
        }
    }

    public function test_propiedad_2_recomendacion_entera_y_acotada(): void
    {
        $calculo = app(CalculoDotacion::class);

        // Feature: ia-dotacion-trabajadores, Property 2: la recomendación es un entero en [1, 99].
        for ($i = 0; $i < 100; $i++) {
            $recomendado = $calculo->calcular($this->aleatorio(0, 10_000), $this->aleatorio(1, 240));

            $this->assertIsInt($recomendado);
            $this->assertLessThanOrEqual(99, $recomendado);
        }
    }

    public function test_propiedad_3_rango_contiene_y_mide_dos(): void
    {
        $calculo = app(CalculoDotacion::class);

        // Feature: ia-dotacion-trabajadores, Property 3: el rango contiene al punto y mide ±1.
        for ($i = 0; $i < 100; $i++) {
            $recomendado = mt_rand(1, 99);
            $rango = $calculo->rango($recomendado);

            $this->assertLessThanOrEqual($recomendado, $rango['minimo']);
            $this->assertGreaterThanOrEqual($recomendado, $rango['maximo']);
            $this->assertSame(
                $recomendado === 99 ? 1 : 2,
                $rango['maximo'] - $rango['minimo'],
            );
        }
    }

    public function test_propiedad_4_mas_atenciones_no_reducen(): void
    {
        $calculo = app(CalculoDotacion::class);

        // Feature: ia-dotacion-trabajadores, Property 4: más atenciones nunca reducen la recomendación.
        for ($i = 0; $i < 100; $i++) {
            $menor = $this->aleatorio(0, 30);
            $mayor = $menor + $this->aleatorio(0, 30);
            $duracion = $this->aleatorio(1, 180);

            $this->assertLessThanOrEqual(
                $calculo->calcular($mayor, $duracion),
                $calculo->calcular($menor, $duracion),
            );
        }
    }

    public function test_propiedad_5_mas_activos_no_aumentan_el_faltante(): void
    {
        // Feature: ia-dotacion-trabajadores, Property 5: más activos no aumentan el faltante.
        $sin = [];
        $recomendados = [];

        for ($i = 0; $i < 100; $i++) {
            $recomendados[$i] = mt_rand(1, 30);
            $sin[$i] = app(DotacionTrabajadoresService::class)->faltante($recomendados[$i]);
            $this->assertSame($recomendados[$i], $sin[$i]);
        }

        Trabajador::factory()->count(10)->create(['estado' => true]);

        for ($i = 0; $i < 100; $i++) {
            $con = app(DotacionTrabajadoresService::class)->faltante($recomendados[$i]);

            $this->assertLessThanOrEqual($sin[$i], $con);
            $this->assertSame(max(0, $recomendados[$i] - 10), $con);
        }
    }

    public function test_propiedad_6_determinismo(): void
    {
        $calculo = app(CalculoDotacion::class);

        // Feature: ia-dotacion-trabajadores, Property 6: mismos insumos, misma recomendación.
        for ($i = 0; $i < 100; $i++) {
            $atenciones = $this->aleatorio(0, 100);
            $duracion = $this->aleatorio(1, 180);

            $this->assertSame(
                $calculo->calcular($atenciones, $duracion),
                $calculo->calcular($atenciones, $duracion),
            );
        }
    }

    public function test_propiedad_7_dias_sin_asistencia_no_entran_al_mae(): void
    {
        $trabajador = Trabajador::factory()->create(['estado' => true]);
        $hoy = CarbonImmutable::today();

        // Feature: ia-dotacion-trabajadores, Property 7: los días sin asistencia no entran al MAE.
        for ($i = 0; $i < 100; $i++) {
            IaDotacion::query()->delete();
            Asistencia::query()->delete();

            $conAsistencia = mt_rand(0, 3);

            for ($dia = 1; $dia <= 3; $dia++) {
                $this->crearPromesa($hoy->subDays($dia)->toDateString(), mt_rand(1, 4));

                if ($dia <= $conAsistencia) {
                    Asistencia::create([
                        'trabajador_id' => $trabajador->id,
                        'fecha' => $hoy->subDays($dia)->toDateString(),
                        'hora_entrada' => '08:00',
                    ]);
                }
            }

            $salud = app(SaludModeloService::class)->dotacion(28);

            $this->assertSame($conAsistencia, $salud['n']);
            $this->assertSame(3 - $conAsistencia, $salud['excluidos']);
        }
    }

    public function test_propiedad_8_dias_incompletos_se_marcan(): void
    {
        $hoy = CarbonImmutable::today();

        // Feature: ia-dotacion-trabajadores, Property 8: atenciones sin asistencia = dato incompleto.
        for ($i = 0; $i < 100; $i++) {
            IaDotacion::query()->delete();
            Lavado::query()->delete();

            $fecha = $hoy->subDays(mt_rand(1, 27))->toDateString();
            $this->crearPromesa($fecha, mt_rand(1, 4));
            Lavado::factory()->confirmado()->create([
                'fecha' => $fecha,
                'tiempo_atencion_minutos' => 60,
            ]);

            $historico = app(DotacionTrabajadoresService::class)->historico(28);
            $fila = $historico->firstWhere('fecha', $fecha);

            $this->assertNotNull($fila);
            $this->assertTrue($fila['incompleto']);
            $this->assertFalse($fila['valido']);
            $this->assertNull($fila['error']);
        }
    }

    public function test_propiedad_9_sin_historia_usa_la_base(): void
    {
        // Feature: ia-dotacion-trabajadores, Property 9: sin historia no hay excepción y se usa la base.
        for ($i = 0; $i < 100; $i++) {
            $fecha = CarbonImmutable::today()->addDays(mt_rand(1, 14));
            $dia = app(DotacionTrabajadoresService::class)->calcular($fecha);

            $this->assertSame('estimación base', $dia->origen);
            $this->assertSame((int) config('ia.personal.dotacion_base'), $dia->recomendado);
        }
    }

    public function test_propiedad_10_segunda_promesa_no_cambia(): void
    {
        // Feature: ia-dotacion-trabajadores, Property 10: la promesa guardada no se sobrescribe.
        for ($i = 0; $i < 100; $i++) {
            $fecha = CarbonImmutable::today()->addDays($i + 1);

            $primera = app(DotacionTrabajadoresService::class)->promesa($fecha);
            config(['ia.personal.dotacion_base' => mt_rand(3, 9)]);
            $segunda = app(DotacionTrabajadoresService::class)->promesa($fecha);

            $this->assertSame($primera->id, $segunda->id);
            $this->assertSame($primera->recomendado, $segunda->recomendado);

            config(['ia.personal.dotacion_base' => 2]);
        }
    }

    private function crearPromesa(string $fecha, int $recomendado): IaDotacion
    {
        return IaDotacion::create([
            'fecha' => $fecha,
            'recomendado' => $recomendado,
            'minimo' => max(0, $recomendado - 1),
            'maximo' => $recomendado + 1,
            'origen' => 'pronóstico',
            'metodo' => 'Holt-Winters',
            'atenciones' => 10,
            'duracion_media' => 60,
            'demo' => false,
            'parametros' => [],
        ]);
    }

    private function aleatorio(float $minimo, float $maximo): float
    {
        return $minimo + ($maximo - $minimo) * (mt_rand() / mt_getrandmax());
    }
}
