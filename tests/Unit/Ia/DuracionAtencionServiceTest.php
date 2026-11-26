<?php

namespace Tests\Unit\Ia;

use App\Models\CambioAceite;
use App\Models\Cliente;
use App\Models\Lavado;
use App\Models\User;
use App\Services\IA\DuracionAtencionService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * Duración compartida entre el pronóstico de demanda y la dotación.
 */
class DuracionAtencionServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    public function test_promedia_lavados_y_cambios_confirmados(): void
    {
        $fecha = CarbonImmutable::today()->toDateString();
        $cliente = Cliente::factory()->create();
        $user = User::factory()->create();

        foreach ([60, 60, 60, 60] as $minutos) {
            Lavado::factory()->confirmado()->create([
                'fecha' => $fecha,
                'tiempo_atencion_minutos' => $minutos,
            ]);
        }

        foreach ([90, 90, 90, 90] as $minutos) {
            CambioAceite::create([
                'cliente_id' => $cliente->id,
                'user_id' => $user->id,
                'fecha' => $fecha,
                'precio' => 100,
                'total' => 100,
                'estado' => 'confirmado',
                'tiempo_atencion_minutos' => $minutos,
            ]);
        }

        $this->assertSame(75.0, app(DuracionAtencionService::class)->promedio());
    }

    public function test_usa_la_base_si_no_hay_tickets(): void
    {
        $this->assertSame(60.0, app(DuracionAtencionService::class)->promedio());
    }
}
