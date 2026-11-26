<?php

namespace Tests\Feature;

use App\Models\Asistencia;
use App\Models\IaDotacion;
use App\Models\Lavado;
use App\Models\Trabajador;
use App\Services\IA\DotacionTrabajadoresService;
use App\Services\IA\Dto\PronosticoDia;
use App\Services\IA\PronosticoDemandaService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Mockery\MockInterface;
use Tests\TestCase;

/**
 * Servicio de dotación diaria de trabajadores (fases 0–2).
 */
class DotacionTrabajadoresTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        config(['ia.activo' => true]);
    }

    public function test_promesas_cubren_siete_dias_desde_manana(): void
    {
        $this->mockPronostico();

        $promesas = app(DotacionTrabajadoresService::class)->promesas(7);

        $this->assertCount(7, $promesas);
        $this->assertSame(
            CarbonImmutable::today()->addDay()->toDateString(),
            $promesas->first()->fecha->toDateString(),
        );
        $this->assertSame(
            CarbonImmutable::today()->addDays(7)->toDateString(),
            $promesas->last()->fecha->toDateString(),
        );
    }

    public function test_sin_historia_usa_la_dotacion_base(): void
    {
        $this->mockPronostico();

        $promesas = app(DotacionTrabajadoresService::class)->promesas(7);

        $this->assertCount(7, $promesas);
        $this->assertSame('estimación base', $promesas->first()->origen);
        $this->assertSame(2, $promesas->first()->recomendado);
        $this->assertSame(1, $promesas->first()->minimo);
        $this->assertSame(3, $promesas->first()->maximo);
        $this->assertSame(7, IaDotacion::count());
    }

    public function test_usa_el_pronostico_de_demanda(): void
    {
        $manana = CarbonImmutable::today()->addDay();
        $this->mockPronostico([$this->diaPronostico($manana, 18.0)]);

        $dia = app(DotacionTrabajadoresService::class)->calcular($manana);

        $this->assertSame('pronóstico', $dia->origen);
        $this->assertSame('Holt-Winters', $dia->metodo);
        $this->assertSame(2, $dia->recomendado); // 18 × 60 / 540 = 2.
        $this->assertSame(18.0, $dia->atenciones);
    }

    public function test_sin_pronostico_usa_la_media_del_mismo_dia(): void
    {
        $this->mockPronostico();

        $trabajador = Trabajador::factory()->create(['estado' => true]);
        $manana = CarbonImmutable::today()->addDay();

        for ($semana = 1; $semana <= 4; $semana++) {
            $fecha = $manana->subWeeks($semana);

            Asistencia::create([
                'trabajador_id' => $trabajador->id,
                'fecha' => $fecha->toDateString(),
                'hora_entrada' => '08:00',
            ]);

            Lavado::factory()->count(9)->confirmado()->create([
                'fecha' => $fecha->toDateString(),
                'tiempo_atencion_minutos' => 120,
            ]);
        }

        $dia = app(DotacionTrabajadoresService::class)->calcular($manana);

        $this->assertSame('media histórica', $dia->origen);
        $this->assertSame(9.0, $dia->atenciones);
        $this->assertSame(120.0, $dia->duracion);
        $this->assertSame(2, $dia->recomendado); // 9 × 120 / 540 = 2.
    }

    public function test_la_promesa_no_se_sobrescribe(): void
    {
        $this->mockPronostico();

        $manana = CarbonImmutable::today()->addDay();
        $servicio = app(DotacionTrabajadoresService::class);
        $primera = $servicio->promesa($manana);

        config(['ia.personal.dotacion_base' => 8]);
        $segunda = $servicio->promesa($manana);

        $this->assertSame($primera->id, $segunda->id);
        $this->assertSame(2, $segunda->recomendado);
        $this->assertSame(1, IaDotacion::count());
    }

    public function test_calcula_el_faltante_contra_los_activos(): void
    {
        $manana = CarbonImmutable::today()->addDay();
        $this->mockPronostico([$this->diaPronostico($manana, 27.0)]);
        Trabajador::factory()->count(2)->create(['estado' => true]);

        $dia = app(DotacionTrabajadoresService::class)->calcular($manana);

        $this->assertSame(3, $dia->recomendado); // 27 × 60 / 540 = 3.
        $this->assertSame(1, $dia->faltante);
    }

    public function test_con_ia_desactivada_no_guarda_promesas(): void
    {
        config(['ia.activo' => false]);
        $this->mockPronostico();

        $promesas = app(DotacionTrabajadoresService::class)->promesas(7);

        $this->assertCount(0, $promesas);
        $this->assertSame(0, IaDotacion::count());
    }

    public function test_marca_las_promesas_con_datos_demo(): void
    {
        $this->mockPronostico();

        Lavado::factory()->confirmado()->create([
            'fecha' => CarbonImmutable::today()->subDay()->toDateString(),
            'eta_origen' => 'demo',
        ]);

        $dia = app(DotacionTrabajadoresService::class)->calcular(CarbonImmutable::today()->addDay());

        $this->assertTrue($dia->demo);
    }

    public function test_duracion_media_usa_tickets_confirmados(): void
    {
        Lavado::factory()->count(2)->confirmado()->create([
            'fecha' => CarbonImmutable::today()->toDateString(),
            'tiempo_atencion_minutos' => 60,
        ]);

        $this->assertSame(60.0, app(DotacionTrabajadoresService::class)->duracionMedia());
    }

    /**
     * @param  array<int, array<string, mixed>>  $dias
     */
    private function mockPronostico(array $dias = [], string $metodo = 'Holt-Winters'): void
    {
        $diasDto = array_map(fn (array $dia) => new PronosticoDia(
            fecha: $dia['fecha'],
            diaSemana: $dia['dia_semana'],
            atenciones: $dia['atenciones'],
            minimo: $dia['minimo'],
            maximo: $dia['maximo'],
            personal: $dia['personal'],
            feriado: $dia['feriado'],
        ), $dias);

        $this->mock(PronosticoDemandaService::class, function (MockInterface $mock) use ($diasDto, $metodo) {
            $mock->shouldReceive('pronostico')->andReturn([
                'dias' => $diasDto,
                'metodo' => $metodo,
                'metricas' => null,
                'parametros' => [],
                'serie' => ['fechas' => [], 'valores' => []],
            ]);
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function diaPronostico(CarbonImmutable $fecha, float $atenciones): array
    {
        return [
            'fecha' => $fecha->toDateString(),
            'dia_semana' => ucfirst($fecha->locale('es')->isoFormat('dddd')),
            'atenciones' => $atenciones,
            'minimo' => $atenciones * 0.8,
            'maximo' => $atenciones * 1.2,
            'personal' => 1,
            'feriado' => false,
        ];
    }
}
