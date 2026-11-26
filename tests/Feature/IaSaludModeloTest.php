<?php

namespace Tests\Feature;

use App\Models\IaEntrenamiento;
use App\Models\Lavado;
use App\Services\IA\SaludModeloService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Deriva real del modelo ETA: promesa vs. tiempo de cierre.
 */
class IaSaludModeloTest extends TestCase
{
    use RefreshDatabase;

    public function test_sin_tickets_medidos_no_hay_metrica(): void
    {
        $salud = app(SaludModeloService::class)->eta(30);

        $this->assertFalse($salud['disponible']);
        $this->assertSame(0, $salud['n']);
        $this->assertNull($salud['mae']);
    }

    public function test_calcula_el_mae_vivo_y_detecta_deriva(): void
    {
        config([
            'ia.eta.min_muestras_error' => 2,
            'ia.eta.umbral_deriva' => 0.20,
        ]);

        $this->entrenamiento(3.0);

        // errores: 5, 0 y 10 => MAE = 5
        $this->lavado(40, 45);
        $this->lavado(50, 50);
        $this->lavado(30, 20);

        $salud = app(SaludModeloService::class)->eta(30);

        $this->assertTrue($salud['disponible']);
        $this->assertTrue($salud['confiable']);
        $this->assertSame(3, $salud['n']);
        $this->assertSame(5.0, $salud['mae']);
        $this->assertSame(3.0, $salud['mae_entrenamiento']);
        $this->assertSame(3.6, $salud['umbral']);
        $this->assertTrue($salud['alerta']);
    }

    public function test_no_alerta_si_el_error_real_es_similar_al_de_entrenamiento(): void
    {
        config([
            'ia.eta.min_muestras_error' => 2,
            'ia.eta.umbral_deriva' => 0.20,
        ]);

        $this->entrenamiento(10.0);

        $this->lavado(40, 42);
        $this->lavado(50, 55);

        $salud = app(SaludModeloService::class)->eta(30);

        $this->assertSame(3.5, $salud['mae']);
        $this->assertFalse($salud['alerta']);
    }

    public function test_marca_provisional_si_no_hay_suficientes_tickets(): void
    {
        config(['ia.eta.min_muestras_error' => 10]);

        $this->lavado(40, 45);

        $salud = app(SaludModeloService::class)->eta(30);

        $this->assertTrue($salud['disponible']);
        $this->assertFalse($salud['confiable']);
        $this->assertFalse($salud['alerta']);
    }

    private function lavado(int $estimado, int $real): void
    {
        Lavado::factory()->confirmado()->create([
            'eta_estimado_minutos' => $estimado,
            'tiempo_atencion_minutos' => $real,
        ]);
    }

    private function entrenamiento(float $mae): void
    {
        IaEntrenamiento::create([
            'modelo' => 'eta',
            'ejecutado_at' => now(),
            'n_muestras' => 100,
            'mae' => $mae,
            'rmse' => $mae * 1.2,
            'r2' => 0.8,
            'mape' => 10,
            'mejora_baseline' => 0.5,
            'parametros' => [],
            'version_hash' => str_repeat('a', 64),
        ]);
    }
}
