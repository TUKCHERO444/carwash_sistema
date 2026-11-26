<?php

namespace Tests\Feature;

use App\Models\Asistencia;
use App\Models\Lavado;
use App\Models\Servicio;
use App\Models\Trabajador;
use App\Services\IA\DatasetEta;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Features de personal del dataset de lavados.
 *
 * Valida que el trabajador por ticket y la carga por trabajador lleguen al
 * vector que entrena el modelo.
 */
class DatasetEtaTrabajadoresTest extends TestCase
{
    use RefreshDatabase;

    public function test_incluye_trabajadores_asignados_y_carga_por_trabajador(): void
    {
        $trabajadores = Trabajador::factory()->count(2)->create(['estado' => true]);
        $servicio = Servicio::factory()->create(['precio' => 30, 'activo' => true]);
        $hoy = CarbonImmutable::today();

        foreach ($trabajadores as $trabajador) {
            Asistencia::create([
                'trabajador_id' => $trabajador->id,
                'fecha' => $hoy->toDateString(),
                'hora_entrada' => '08:00',
            ]);
        }

        $lavado = Lavado::factory()->confirmado()->create([
            'fecha' => $hoy->toDateString(),
            'precio' => 100,
            'nivel_suciedad' => 'normal',
        ]);

        $lavado->servicios()->attach($servicio->id, ['cantidad' => 1]);
        $lavado->trabajadores()->attach($trabajadores->pluck('id')->all());

        $dataset = app(DatasetEta::class)->construir();
        $columnas = $dataset['columnas'];

        $this->assertContains('trabajadores_asignados', $columnas);
        $this->assertContains('carga_por_trabajador', $columnas);
        $this->assertCount(1, $dataset['y']);

        $idxAsignados = array_search('trabajadores_asignados', $columnas, true);
        $idxCarga = array_search('carga_por_trabajador', $columnas, true);

        $this->assertSame(2.0, $dataset['x'][0][$idxAsignados]);
        $this->assertSame(0.5, $dataset['x'][0][$idxCarga]); // cola 1 / 2 asistentes
    }
}
