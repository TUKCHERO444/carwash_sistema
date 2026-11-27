<?php

namespace Tests\Feature;

use App\Models\Asistencia;
use App\Models\IaDotacion;
use App\Models\Lavado;
use App\Models\Trabajador;
use App\Services\IA\DotacionTrabajadoresService;
use App\Services\IA\Dto\PronosticoDia;
use App\Services\IA\PronosticoDemandaService;
use App\Services\IA\SaludModeloService;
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

    public function test_personal_sugerido_usa_la_formula_unica(): void
    {
        $demanda = app(PronosticoDemandaService::class);

        $this->assertSame(3, $demanda->personalSugerido(18, 76));
        $this->assertSame(1, $demanda->personalSugerido(0, 60));
    }

    public function test_historico_deriva_asistentes_y_error(): void
    {
        $hoy = CarbonImmutable::today();
        $fechaValida = $hoy->subDay()->toDateString();
        $fechaIncompleta = $hoy->subDays(2)->toDateString();
        $fechaCerrada = $hoy->subDays(3)->toDateString();

        $this->crearPromesa($fechaValida, 3);
        $this->crearPromesa($fechaIncompleta, 2);
        $this->crearPromesa($fechaCerrada, 2);

        $this->marcarAsistencia($fechaValida, 2);
        Lavado::factory()->confirmado()->create([
            'fecha' => $fechaIncompleta,
            'tiempo_atencion_minutos' => 60,
        ]);

        $historico = app(DotacionTrabajadoresService::class)->historico(28);

        $valida = $historico->firstWhere('fecha', $fechaValida);
        $this->assertSame(2, $valida['asistentes']);
        $this->assertSame(1, $valida['error']);
        $this->assertTrue($valida['valido']);
        $this->assertFalse($valida['incompleto']);

        $incompleta = $historico->firstWhere('fecha', $fechaIncompleta);
        $this->assertSame(0, $incompleta['asistentes']);
        $this->assertNull($incompleta['error']);
        $this->assertFalse($incompleta['valido']);
        $this->assertTrue($incompleta['incompleto']);

        $cerrada = $historico->firstWhere('fecha', $fechaCerrada);
        $this->assertFalse($cerrada['valido']);
        $this->assertFalse($cerrada['incompleto']);
    }

    public function test_salud_es_provisional_con_pocos_dias(): void
    {
        $hoy = CarbonImmutable::today();

        for ($i = 1; $i <= 5; $i++) {
            $fecha = $hoy->subDays($i)->toDateString();
            $this->crearPromesa($fecha, 2);
            $this->marcarAsistencia($fecha, 2);
        }

        $salud = app(SaludModeloService::class)->dotacion(28);

        $this->assertTrue($salud['disponible']);
        $this->assertFalse($salud['confiable']);
        $this->assertSame(5, $salud['n']);
        $this->assertSame('Provisional', $salud['estado']);
    }

    public function test_salud_cumple_con_mae_bajo(): void
    {
        $hoy = CarbonImmutable::today();
        $trabajadores = Trabajador::factory()->count(2)->create(['estado' => true]);

        for ($i = 1; $i <= 28; $i++) {
            $fecha = $hoy->subDays($i)->toDateString();
            $this->crearPromesa($fecha, 2);

            foreach ($trabajadores as $trabajador) {
                Asistencia::create([
                    'trabajador_id' => $trabajador->id,
                    'fecha' => $fecha,
                    'hora_entrada' => '08:00',
                ]);
            }
        }

        $salud = app(SaludModeloService::class)->dotacion(28);

        $this->assertTrue($salud['confiable']);
        $this->assertTrue($salud['cumple']);
        $this->assertSame(28, $salud['n']);
        $this->assertSame(0.0, $salud['mae']);
        $this->assertSame('Cumple', $salud['estado']);
    }

    public function test_salud_revisar_con_mae_alto(): void
    {
        $hoy = CarbonImmutable::today();

        for ($i = 1; $i <= 28; $i++) {
            $fecha = $hoy->subDays($i)->toDateString();
            $this->crearPromesa($fecha, 4);
            $this->marcarAsistencia($fecha, 1);
        }

        $salud = app(SaludModeloService::class)->dotacion(28);

        $this->assertTrue($salud['confiable']);
        $this->assertFalse($salud['cumple']);
        $this->assertSame(3.0, $salud['mae']);
        $this->assertSame('Revisar', $salud['estado']);
    }

    public function test_el_comando_guarda_las_promesas_y_es_idempotente(): void
    {
        $this->mockPronostico();

        $this->artisan('ia:dotacion')
            ->expectsOutputToContain('Dotación: 7 días')
            ->assertExitCode(0);

        $this->assertSame(7, IaDotacion::count());

        $this->artisan('ia:dotacion')
            ->expectsOutputToContain('0 nuevas')
            ->assertExitCode(0);

        $this->assertSame(7, IaDotacion::count());
    }

    public function test_el_comando_respeta_ia_desactivada(): void
    {
        config(['ia.activo' => false]);
        $this->mockPronostico();

        $this->artisan('ia:dotacion')
            ->expectsOutputToContain('desactivado')
            ->assertExitCode(0);

        $this->assertSame(0, IaDotacion::count());
    }

    public function test_el_comando_reemplaza_las_promesas_futuras(): void
    {
        $this->mockPronostico();

        $this->artisan('ia:dotacion')->assertExitCode(0);
        $this->assertSame(7, IaDotacion::count());

        config(['ia.personal.dotacion_base' => 5]);

        $this->artisan('ia:dotacion', ['--reemplazar' => true])
            ->expectsOutputToContain('Promesas futuras eliminadas: 7')
            ->assertExitCode(0);

        $this->assertSame(7, IaDotacion::count());
        $this->assertSame(0, IaDotacion::where('recomendado', '!=', 5)->count());
    }

    private function crearPromesa(string $fecha, int $recomendado = 2, bool $demo = false): IaDotacion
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
            'demo' => $demo,
            'parametros' => [],
        ]);
    }

    private function marcarAsistencia(string $fecha, int $cantidad = 1): void
    {
        $trabajadores = Trabajador::factory()->count($cantidad)->create(['estado' => true]);

        foreach ($trabajadores as $trabajador) {
            Asistencia::create([
                'trabajador_id' => $trabajador->id,
                'fecha' => $fecha,
                'hora_entrada' => '08:00',
            ]);
        }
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
