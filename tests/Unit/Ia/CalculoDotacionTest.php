<?php

namespace Tests\Unit\Ia;

use App\Services\IA\CalculoDotacion;
use Tests\TestCase;

/**
 * Fórmula única de dotación de trabajadores.
 */
class CalculoDotacionTest extends TestCase
{
    public function test_capacidad_por_defecto(): void
    {
        $this->assertSame(540.0, app(CalculoDotacion::class)->capacidad());
    }

    public function test_calcula_con_demanda_y_duracion(): void
    {
        // 18 atenciones × 76 min = 1368 min; 1368 / 540 = 2.53 -> 3.
        $this->assertSame(3, app(CalculoDotacion::class)->calcular(18, 76));
    }

    public function test_redondea_al_entero_mas_cercano(): void
    {
        $calculo = app(CalculoDotacion::class);

        // 21.6 × 60 / 540 = 2.4 -> 2.
        $this->assertSame(2, $calculo->calcular(21.6, 60));

        // 22.5 × 60 / 540 = 2.5 -> 3.
        $this->assertSame(3, $calculo->calcular(22.5, 60));
    }

    public function test_nunca_baja_del_minimo(): void
    {
        $this->assertSame(1, app(CalculoDotacion::class)->calcular(0, 60));
    }

    public function test_respeta_el_tope_maximo(): void
    {
        $this->assertSame(99, app(CalculoDotacion::class)->calcular(1_000_000, 240));
    }

    public function test_rango_visible(): void
    {
        $calculo = app(CalculoDotacion::class);

        $this->assertSame(['minimo' => 2, 'maximo' => 4], $calculo->rango(3));
        $this->assertSame(['minimo' => 0, 'maximo' => 2], $calculo->rango(1));
        $this->assertSame(['minimo' => 98, 'maximo' => 99], $calculo->rango(99));
    }

    public function test_respeta_la_configuracion(): void
    {
        config([
            'ia.personal.horas_jornada' => 8,
            'ia.personal.utilizacion' => 1.0,
        ]);

        $calculo = app(CalculoDotacion::class);

        $this->assertSame(480.0, $calculo->capacidad());
        $this->assertSame(1, $calculo->calcular(8, 60));
    }
}
