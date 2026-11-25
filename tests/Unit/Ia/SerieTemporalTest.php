<?php

namespace Tests\Unit\Ia;

use App\Services\IA\SerieTemporal;
use InvalidArgumentException;
use Tests\TestCase;

class SerieTemporalTest extends TestCase
{
    public function test_reproduce_el_patron_semanal(): void
    {
        $temporal = new SerieTemporal;
        $modelo = $temporal->entrenar($this->serieSemanal(), 7);
        $pronostico = $temporal->pronosticar($modelo, 7);

        $this->assertCount(7, $pronostico);

        // El sábado (índice 5 del pronóstico) debe superar al miércoles (2).
        $this->assertGreaterThan($pronostico[2]['punto'], $pronostico[5]['punto']);

        foreach ($pronostico as $dia) {
            $this->assertGreaterThanOrEqual(0.0, $dia['punto']);
            $this->assertLessThanOrEqual($dia['sup80'], $dia['punto']);
            $this->assertGreaterThanOrEqual($dia['inf80'], $dia['punto']);
            $this->assertLessThanOrEqual($dia['sup95'], $dia['sup80']);
            $this->assertGreaterThanOrEqual($dia['inf95'], $dia['inf80']);
        }
    }

    public function test_los_parametros_quedan_en_rango(): void
    {
        $modelo = (new SerieTemporal)->entrenar($this->serieSemanal(), 7);

        foreach (['alpha', 'beta', 'gamma'] as $parametro) {
            $this->assertGreaterThanOrEqual(0.10, $modelo[$parametro]);
            $this->assertLessThanOrEqual(0.90, $modelo[$parametro]);
        }

        $this->assertGreaterThanOrEqual(0.80, $modelo['phi']);
        $this->assertLessThanOrEqual(1.00, $modelo['phi']);
        $this->assertCount(7, $modelo['estacional']);
    }

    public function test_backtest_reporta_metricas_y_compara_con_baselines(): void
    {
        $resultado = (new SerieTemporal)->backtest($this->serieSemanal(), 7, 7);

        $this->assertArrayHasKey('mae', $resultado);
        $this->assertArrayHasKey('mape', $resultado);
        $this->assertArrayHasKey('naive_mape', $resultado);
        $this->assertArrayHasKey('media_movil_mape', $resultado);
        $this->assertGreaterThan(0, $resultado['observaciones']);
        $this->assertGreaterThanOrEqual(0.0, $resultado['mape']);
        $this->assertGreaterThanOrEqual(0.0, $resultado['naive_mape']);
    }

    public function test_naive_estacional_repite_el_valor_de_hace_siete_dias(): void
    {
        $serie = $this->serieSemanal();
        $pronostico = (new SerieTemporal)->predecirNaiveEstacional($serie, 3, 7);

        $this->assertCount(3, $pronostico);
        $this->assertEqualsWithDelta($serie[count($serie) - 7], $pronostico[0], 1e-9);
    }

    public function test_media_movil_devuelve_un_valor_plausible(): void
    {
        $pronostico = (new SerieTemporal)->predecirMediaMovil($this->serieSemanal(), 5, 7);

        $this->assertCount(5, $pronostico);

        foreach ($pronostico as $valor) {
            $this->assertGreaterThan(0.0, $valor);
        }
    }

    public function test_rechaza_series_demasiado_cortas(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new SerieTemporal)->entrenar([1.0, 2.0, 3.0], 7);
    }

    /**
     * Serie con tendencia suave y patrón semanal marcado.
     *
     * @return array<int, float>
     */
    private function serieSemanal(): array
    {
        $patron = [0.0, 5.0, -3.0, 2.0, 8.0, 20.0, 10.0];
        $serie = [];

        for ($t = 0; $t < 140; $t++) {
            $serie[] = 50.0 + 0.05 * $t + $patron[$t % 7];
        }

        return $serie;
    }
}
