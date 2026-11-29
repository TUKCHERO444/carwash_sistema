<?php

namespace Tests\Feature;

use App\Models\Servicio;
use Database\Seeders\ServicioSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Contrato del catálogo de servicios adicionales.
 *
 * Cada servicio debe llegar a la web pública con una descripción coherente y
 * que cumpla las mismas reglas que valida ServicioController (alfanumérica,
 * máximo 100 caracteres), porque ese texto se muestra en la ficha del servicio,
 * en la búsqueda y en el contexto del chatbot.
 */
class ServicioSeederTest extends TestCase
{
    use RefreshDatabase;

    private const PATRON_DESCRIPCION = '/^[A-Za-z0-9ÁÉÍÓÚÜÑáéíóúüñ ]+$/u';

    public function test_todos_los_servicios_tienen_descripcion_valida(): void
    {
        $this->seed(ServicioSeeder::class);

        $servicios = Servicio::all();

        $this->assertCount(15, $servicios);

        foreach ($servicios as $servicio) {
            $descripcion = (string) $servicio->descripcion;

            $this->assertNotSame('', trim($descripcion), "El servicio {$servicio->nombre} debe tener descripción.");
            $this->assertLessThanOrEqual(
                100,
                mb_strlen($descripcion),
                "La descripción de {$servicio->nombre} supera los 100 caracteres."
            );
            $this->assertMatchesRegularExpression(
                self::PATRON_DESCRIPCION,
                $descripcion,
                "La descripción de {$servicio->nombre} no cumple el estándar alfanumérico."
            );
        }
    }

    public function test_la_descripcion_distingue_servicios_con_precios_o_tecnicas_similares(): void
    {
        $this->seed(ServicioSeeder::class);

        $descripciones = Servicio::pluck('descripcion');

        $this->assertSame(
            $descripciones->count(),
            $descripciones->unique()->count(),
            'Cada servicio debe tener una descripción propia.'
        );
    }

    public function test_ressembrar_no_duplica_servicios_y_actualiza_la_descripcion(): void
    {
        $this->seed(ServicioSeeder::class);
        $primero = Servicio::where('nombre', 'Encerado de Carrocería')->firstOrFail();

        $primero->update(['descripcion' => 'Texto legado sin coherencia']);
        $this->seed(ServicioSeeder::class);

        $this->assertSame(15, Servicio::count());
        $this->assertNotSame(
            'Texto legado sin coherencia',
            Servicio::where('nombre', 'Encerado de Carrocería')->value('descripcion')
        );
    }
}
