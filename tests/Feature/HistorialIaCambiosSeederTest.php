<?php

namespace Tests\Feature;

use App\Models\CambioAceite;
use App\Models\CambioProducto;
use App\Models\Cliente;
use App\Models\MetodoPago;
use App\Models\Producto;
use App\Models\Trabajador;
use App\Models\User;
use App\Models\Vehiculo;
use App\Services\Reportes\ReporteOperativoService;
use Carbon\CarbonImmutable;
use Database\Seeders\HistorialIaCambiosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

/**
 * Seeder de historia de cambios de aceite para la demo de IA.
 */
class HistorialIaCambiosSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'ia.demo.dias' => 20,
            'ia.demo.cambios_base_diaria' => 3,
            'ia.demo.semilla' => 20261125,
        ]);
    }

    public function test_genera_cambios_confirmados_con_tiempo_productos_y_trabajadores(): void
    {
        $this->prepararCatalogo();

        $this->seed(HistorialIaCambiosSeeder::class);

        $confirmados = CambioAceite::query()->where('estado', 'confirmado');

        $this->assertGreaterThan(20, $confirmados->count());
        $this->assertSame(0, (clone $confirmados)->whereNull('tiempo_atencion_minutos')->count());
        $this->assertSame(0, (clone $confirmados)->whereNull('atencion_inicio_at')->count());
        $this->assertSame(0, (clone $confirmados)->whereNull('atencion_fin_at')->count());

        $this->assertGreaterThan(0, CambioProducto::query()->count());
        $this->assertGreaterThan(0, DB::table('cambio_aceite_trabajadores')->count());

        // Promesa simulada para la tarjeta de salud del modelo de cambios.
        $this->assertSame(0, (clone $confirmados)->whereNull('eta_estimado_minutos')->count());
        $this->assertSame(
            (clone $confirmados)->count(),
            (clone $confirmados)->where('eta_origen', 'demo')->count()
        );

        // Cada cambio debe tener 1 o 2 trabajadores como máximo.
        $conteos = DB::table('cambio_aceite_trabajadores')
            ->selectRaw('cambio_aceite_id, COUNT(*) as total')
            ->groupBy('cambio_aceite_id')
            ->pluck('total');

        $this->assertTrue($conteos->every(fn ($total) => $total >= 1 && $total <= 2));

        $muestra = (clone $confirmados)->inRandomOrder()->take(10)->get();

        foreach ($muestra as $cambio) {
            $this->assertGreaterThanOrEqual(20, $cambio->tiempo_atencion_minutos);
            $this->assertLessThanOrEqual(180, $cambio->tiempo_atencion_minutos);
            $this->assertEqualsWithDelta(
                (float) $cambio->total,
                (float) $cambio->pagos()->sum('monto'),
                0.01
            );
        }

        // El reporte operativo ya debe poder calcular el tiempo de cambios.
        $tiempos = app(ReporteOperativoService::class)->tiempos(
            CarbonImmutable::today()->subDays(30),
            CarbonImmutable::today()
        );

        $this->assertNotNull($tiempos['cambios']);
    }

    public function test_no_se_ejecuta_en_produccion(): void
    {
        $this->prepararCatalogo();
        $this->app['env'] = 'production';

        $seeder = new HistorialIaCambiosSeeder;
        $seeder->setContainer($this->app);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('solo para local/testing');

        $seeder->run();
    }

    public function test_puede_reemplazar_sin_duplicar(): void
    {
        $this->prepararCatalogo();
        $this->seed(HistorialIaCambiosSeeder::class);

        $total = CambioAceite::query()->count();

        $_ENV['IA_SEED_REEMPLAZAR'] = 'true';
        $_SERVER['IA_SEED_REEMPLAZAR'] = 'true';

        try {
            $this->seed(HistorialIaCambiosSeeder::class);
        } finally {
            unset($_ENV['IA_SEED_REEMPLAZAR'], $_SERVER['IA_SEED_REEMPLAZAR']);
        }

        $this->assertSame($total, CambioAceite::query()->count());
    }

    private function prepararCatalogo(): void
    {
        User::factory()->create();

        $cliente = Cliente::factory()->create();
        Vehiculo::create([
            'placa' => 'XYZ123',
            'cliente_id' => $cliente->id,
        ]);

        Producto::factory()->count(4)->create([
            'destino' => 'comercial',
            'activo' => true,
            'precio_venta' => 30,
            'stock' => 100,
            'inventario' => 100,
        ]);

        MetodoPago::firstOrCreate(
            ['codigo' => 'efectivo'],
            ['nombre' => 'Efectivo', 'activo' => true, 'es_efectivo' => true, 'orden' => 1]
        );

        Trabajador::factory()->count(6)->create();
    }
}
