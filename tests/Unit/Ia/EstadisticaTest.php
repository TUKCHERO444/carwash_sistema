<?php

namespace Tests\Unit\Ia;

use App\Services\IA\Estadistica;
use Tests\TestCase;

class EstadisticaTest extends TestCase
{
    public function test_media_y_desviacion(): void
    {
        $datos = [2.0, 4.0, 4.0, 4.0, 5.0, 5.0, 7.0, 9.0];

        $this->assertSame(5.0, Estadistica::media($datos));
        $this->assertEqualsWithDelta(2.138, Estadistica::desviacion($datos), 0.001);
        $this->assertEqualsWithDelta(2.0, Estadistica::desviacion($datos, false), 0.001);
    }

    public function test_percentiles_con_interpolacion_lineal(): void
    {
        $datos = range(1, 10);

        $this->assertEqualsWithDelta(5.5, Estadistica::percentil($datos, 0.5), 1e-9);
        $this->assertEqualsWithDelta(3.25, Estadistica::percentil($datos, 0.25), 1e-9);
        $this->assertEqualsWithDelta(9.91, Estadistica::percentil($datos, 0.99), 1e-9);
        $this->assertSame(1.0, Estadistica::percentil($datos, 0.0));
        $this->assertSame(10.0, Estadistica::percentil($datos, 1.0));
    }

    public function test_metricas_de_error(): void
    {
        $y = [10.0, 20.0, 30.0];
        $yHat = [12.0, 18.0, 30.0];

        $this->assertEqualsWithDelta(4 / 3, Estadistica::mae($y, $yHat), 1e-9);
        $this->assertEqualsWithDelta(sqrt(8 / 3), Estadistica::rmse($y, $yHat), 1e-9);
        $this->assertEqualsWithDelta(10.0, Estadistica::mape($y, $yHat), 1e-9);
        $this->assertEqualsWithDelta(0.96, Estadistica::r2($y, $yHat), 1e-9);
    }

    public function test_mape_ignora_observaciones_en_cero(): void
    {
        $this->assertEqualsWithDelta(
            20.0,
            Estadistica::mape([0.0, 10.0], [5.0, 12.0]),
            1e-9
        );
    }

    public function test_r2_ajustado_penaliza_variables(): void
    {
        $ajustado = Estadistica::r2Ajustado(0.8, 100, 5);

        $this->assertLessThan(0.8, $ajustado);
        $this->assertEqualsWithDelta(1 - (0.2 * 99 / 94), $ajustado, 1e-9);
    }

    public function test_entradas_vacias_no_producen_nan_ni_inf(): void
    {
        foreach ([
            Estadistica::media([]),
            Estadistica::desviacion([]),
            Estadistica::percentil([], 0.5),
            Estadistica::mae([], []),
            Estadistica::rmse([], []),
            Estadistica::mape([], []),
            Estadistica::r2([], []),
        ] as $valor) {
            $this->assertIsFloat($valor);
            $this->assertSame(0.0, $valor);
            $this->assertFalse(is_nan($valor));
            $this->assertFalse(is_infinite($valor));
        }
    }
}
