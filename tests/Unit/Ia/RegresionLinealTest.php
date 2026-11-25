<?php

namespace Tests\Unit\Ia;

use App\Services\IA\RegresionLineal;
use InvalidArgumentException;
use Tests\TestCase;

class RegresionLinealTest extends TestCase
{
    public function test_recupera_coeficientes_exactos_sin_ruido(): void
    {
        [$x, $y] = $this->datosLineales(3.0, -2.0);

        $modelo = (new RegresionLineal)->entrenar($x, $y, 1e-9, [], ['a', 'b']);

        $this->assertEqualsWithDelta(10.0, $modelo['beta0'], 1e-6);
        $this->assertEqualsWithDelta(3.0, $modelo['beta'][0], 1e-6);
        $this->assertEqualsWithDelta(-2.0, $modelo['beta'][1], 1e-6);
        $this->assertSame(['a', 'b'], $modelo['columnas']);
        $this->assertCount(2, $modelo['se']);
    }

    public function test_predice_con_los_coeficientes_aprendidos(): void
    {
        [$x, $y] = $this->datosLineales(3.0, -2.0);
        $modelo = (new RegresionLineal)->entrenar($x, $y, 1e-9, [], ['a', 'b']);

        $this->assertEqualsWithDelta(15.0, (new RegresionLineal)->predecir($modelo, [3.0, 2.0]), 1e-6);
    }

    public function test_aplica_restricciones_de_signo_y_recalibra_el_intercepto(): void
    {
        [$x, $y] = $this->datosLineales(3.0, 2.0);

        $modelo = (new RegresionLineal)->entrenar($x, $y, 1e-9, ['b' => -1], ['a', 'b']);

        $this->assertSame(0.0, $modelo['beta'][1]);
        $this->assertGreaterThan(0.0, $modelo['beta'][0]);

        // La predicción media se mantiene cerca de la media real.
        $predicciones = array_map(fn (array $fila) => (new RegresionLineal)->predecir($modelo, $fila), $x);
        $mediaReal = array_sum($y) / count($y);
        $mediaPredicha = array_sum($predicciones) / count($predicciones);

        $this->assertEqualsWithDelta($mediaReal, $mediaPredicha, 1e-6);
    }

    public function test_la_prediccion_crece_con_una_variable_de_coeficiente_positivo(): void
    {
        [$x, $y] = $this->datosLineales(3.0, -2.0);
        $modelo = (new RegresionLineal)->entrenar($x, $y, 1e-9, [], ['a', 'b']);
        $regresion = new RegresionLineal;

        $this->assertGreaterThan(
            $regresion->predecir($modelo, [2.0, 1.0]),
            $regresion->predecir($modelo, [3.0, 1.0])
        );
    }

    public function test_evalua_sin_error_sobre_los_mismos_datos(): void
    {
        [$x, $y] = $this->datosLineales(3.0, -2.0);
        $regresion = new RegresionLineal;
        $modelo = $regresion->entrenar($x, $y, 1e-9, [], ['a', 'b']);

        $metricas = $regresion->evaluar($modelo, $x, $y);

        $this->assertEqualsWithDelta(0.0, $metricas['mae'], 1e-6);
        $this->assertEqualsWithDelta(1.0, $metricas['r2'], 1e-6);
    }

    public function test_bootstrap_es_determinista_y_contiene_la_mejora(): void
    {
        $regresion = new RegresionLineal;
        $erroresModelo = [1.0, 1.0, 1.0, 1.0];
        $erroresBase = [2.0, 2.0, 2.0, 2.0];

        $primero = $regresion->bootstrapMejora($erroresModelo, $erroresBase, 123);
        $segundo = $regresion->bootstrapMejora($erroresModelo, $erroresBase, 123);

        $this->assertSame($primero, $segundo);
        $this->assertEqualsWithDelta(0.5, $primero['mejora'], 1e-9);
        $this->assertEqualsWithDelta(0.5, $primero['inf'], 1e-9);
        $this->assertEqualsWithDelta(0.5, $primero['sup'], 1e-9);
    }

    public function test_rechaza_filas_inconsistentes(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new RegresionLineal)->entrenar([[1.0], [2.0, 3.0]], [1.0, 2.0]);
    }

    /**
     * @return array{0: array<int, array<int, float>>, 1: array<int, float>}
     */
    private function datosLineales(float $pendienteA, float $pendienteB): array
    {
        $x = [];
        $y = [];

        for ($i = 0; $i < 50; $i++) {
            $a = (float) ($i % 7);
            $b = (float) (intdiv($i, 7) % 5);

            $x[] = [$a, $b];
            $y[] = 10.0 + $pendienteA * $a + $pendienteB * $b;
        }

        return [$x, $y];
    }
}
