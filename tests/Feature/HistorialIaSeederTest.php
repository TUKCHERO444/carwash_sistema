<?php

namespace Tests\Feature;

use App\Models\Asistencia;
use App\Models\Cliente;
use App\Models\Lavado;
use App\Models\MetodoPago;
use App\Models\Servicio;
use App\Models\TipoVehiculo;
use App\Models\Trabajador;
use App\Models\User;
use App\Models\Vehiculo;
use Database\Seeders\HistorialIaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

/**
 * Fase 1: seeder de historia para la demo de IA.
 *
 * Se usa un volumen reducido (20 días) para que la prueba sea rápida; la
 * verificación de volumen completo (9-12 meses) se hace al ejecutar el
 * seeder en el entorno de demostración.
 */
class HistorialIaSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'ia.demo.dias' => 20,
            'ia.demo.base_diaria' => 4,
            'ia.demo.clientes_minimos' => 25,
            'ia.demo.semilla' => 20261125,
        ]);
    }

    public function test_genera_historia_confirmada_y_coherente(): void
    {
        $this->prepararCatalogo();

        $this->seed(HistorialIaSeeder::class);

        $confirmados = Lavado::query()->where('estado', 'confirmado');

        $this->assertGreaterThan(40, $confirmados->count());
        $this->assertSame(0, (clone $confirmados)->whereNull('tiempo_atencion_minutos')->count());
        $this->assertSame(0, (clone $confirmados)->whereNull('atencion_inicio_at')->count());
        $this->assertSame(0, (clone $confirmados)->whereNull('atencion_fin_at')->count());

        // Ninguna orden puede quedar sin servicios.
        $this->assertSame(0, Lavado::query()->doesntHave('servicios')->count());

        // Toda la historia es anterior a hoy.
        $this->assertSame(
            0,
            (clone $confirmados)->where('fecha', '>=', now()->toDateString())->count()
        );

        $muestra = (clone $confirmados)->inRandomOrder()->take(15)->get();

        foreach ($muestra as $lavado) {
            $this->assertSame(
                (int) $lavado->atencion_inicio_at->diffInMinutes($lavado->atencion_fin_at),
                $lavado->tiempo_atencion_minutos
            );

            $this->assertGreaterThanOrEqual(10, $lavado->tiempo_atencion_minutos);
            $this->assertLessThanOrEqual(180, $lavado->tiempo_atencion_minutos);

            $this->assertEqualsWithDelta(
                (float) $lavado->total,
                (float) $lavado->pagos()->sum('monto'),
                0.01
            );
        }

        // Cartera suficiente para una distribución Pareto.
        $this->assertGreaterThanOrEqual(25, Cliente::query()->count());
        $this->assertSame(0, Cliente::query()->doesntHave('vehiculos')->count());
        $this->assertGreaterThan(0, Vehiculo::query()->count());

        // Asistencias para que el feature `personal` tenga señal.
        $this->assertGreaterThan(0, Asistencia::query()->count());

        // Nivel de suciedad capturado en toda la historia.
        $this->assertSame(0, Lavado::query()->whereNull('nivel_suciedad')->count());
        $this->assertGreaterThan(0, Lavado::query()->where('nivel_suciedad', 'muy_sucio')->count());
        $this->assertGreaterThan(0, Lavado::query()->where('nivel_suciedad', 'limpio')->count());

        // Promesa simulada para poder mostrar la salud del modelo en la demo.
        $this->assertSame(0, Lavado::query()->whereNull('eta_estimado_minutos')->count());
        $this->assertSame(
            Lavado::query()->where('estado', 'confirmado')->count(),
            Lavado::query()->where('eta_origen', 'demo')->count()
        );

        // Participaciones para que el reporte por trabajador no salga vacío.
        $this->assertGreaterThan(0, DB::table('lavado_trabajadores')->count());
    }

    public function test_no_se_ejecuta_en_produccion(): void
    {
        $this->prepararCatalogo();

        $this->app['env'] = 'production';

        // Se instancia directamente para no pasar por `db:seed`, que en
        // producción pide confirmación interactiva antes de ejecutar.
        $seeder = new HistorialIaSeeder;
        $seeder->setContainer($this->app);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('solo para local/testing');

        $seeder->run();
    }

    public function test_no_duplica_una_historia_existente(): void
    {
        $this->prepararCatalogo();
        $this->seed(HistorialIaSeeder::class);

        $total = Lavado::query()->count();

        try {
            $this->seed(HistorialIaSeeder::class);
            $this->fail('Se esperaba RuntimeException al ejecutar dos veces el seeder.');
        } catch (RuntimeException) {
            // Esperado: protege la historia ya generada.
        }

        $this->assertSame($total, Lavado::query()->count());
    }

    public function test_exige_catalogos_antes_de_generar(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Faltan catálogos');

        $this->seed(HistorialIaSeeder::class);
    }

    public function test_puede_reemplazar_la_historia_demo_sin_duplicarla(): void
    {
        $this->prepararCatalogo();
        $this->seed(HistorialIaSeeder::class);

        $primera = Lavado::query()->where('estado', 'confirmado')->count();
        $ultimoId = (int) Lavado::query()->max('id');

        $_ENV['IA_SEED_REEMPLAZAR'] = 'true';
        $_SERVER['IA_SEED_REEMPLAZAR'] = 'true';

        try {
            $this->seed(HistorialIaSeeder::class);
        } finally {
            unset($_ENV['IA_SEED_REEMPLAZAR'], $_SERVER['IA_SEED_REEMPLAZAR']);
        }

        $segunda = Lavado::query()->where('estado', 'confirmado')->count();

        // Se regenera, no se duplica.
        $this->assertSame($primera, $segunda);
        $this->assertGreaterThan($ultimoId, (int) Lavado::query()->max('id'));
    }

    public function test_completa_vehiculos_de_clientes_preexistentes(): void
    {
        $this->prepararCatalogo();

        // Cliente creado antes del seeder, sin vehículo (caso de migrate:fresh --seed).
        $cliente = Cliente::factory()->create();

        $this->seed(HistorialIaSeeder::class);

        $this->assertGreaterThan(0, $cliente->vehiculos()->count());
    }

    private function prepararCatalogo(): void
    {
        User::factory()->create();

        // Catálogo fijo: el seeder debe ser reproducible también en pruebas.
        TipoVehiculo::create(['nombre' => 'Auto', 'descripcion' => null, 'precio' => 30]);
        TipoVehiculo::create(['nombre' => 'Camioneta', 'descripcion' => null, 'precio' => 45]);

        foreach ([60, 150, 240, 320] as $indice => $precio) {
            Servicio::create([
                'nombre' => 'Servicio '.$indice,
                'descripcion' => null,
                'precio' => $precio,
                'activo' => true,
                'orden' => $indice,
            ]);
        }

        // Las migraciones ya crean los métodos base (efectivo/yape/izipay).
        MetodoPago::firstOrCreate(
            ['codigo' => 'efectivo'],
            ['nombre' => 'Efectivo', 'activo' => true, 'es_efectivo' => true, 'orden' => 1]
        );
        MetodoPago::firstOrCreate(
            ['codigo' => 'yape'],
            ['nombre' => 'Yape', 'activo' => true, 'es_efectivo' => false, 'orden' => 2]
        );

        Trabajador::factory()->count(5)->create();
    }
}
