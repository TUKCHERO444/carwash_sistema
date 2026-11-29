<?php

namespace Tests\Feature;

use App\Models\DevolucionVenta;
use App\Models\User;
use App\Models\Venta;
use Faker\Factory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Propiedad de combinación de filtros del listado de ventas.
 *
 * Feature: filtros-busqueda-listados
 */
class VentaFiltrosPropertyTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private User $otroUsuario;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::firstOrCreate(['name' => 'acceso-ventas', 'guard_name' => 'web']);

        $this->user = User::factory()->create();
        $this->user->givePermissionTo('acceso-ventas');
        $this->actingAs($this->user);

        $this->otroUsuario = User::factory()->create();
    }

    public function test_agregar_filtros_nunca_aumenta_el_total(): void
    {
        $faker = Factory::create();
        $faker->seed(20261128);

        foreach (range(1, 18) as $i) {
            $venta = Venta::create([
                'correlativo' => 'VTA-PROP-'.$i,
                'subtotal' => $i * 10,
                'total' => $i * 10,
                'user_id' => $i % 2 === 0 ? $this->user->id : $this->otroUsuario->id,
            ]);

            if ($i % 3 === 0) {
                DevolucionVenta::create([
                    'correlativo' => 'DEV-PROP-'.$i,
                    'venta_id' => $venta->id,
                    'tipo' => 'devolucion',
                    'motivo' => 'Propiedad',
                    'total_devuelto' => 5,
                    'user_id' => $this->user->id,
                ]);
            }
        }

        $base = $this->getJson(route('ventas.buscar'))->assertOk()->json('total');

        for ($i = 0; $i < 30; $i++) {
            $filtros = [];

            if ($faker->boolean()) {
                $filtros['usuario_id'] = $faker->boolean() ? $this->user->id : $this->otroUsuario->id;
            }

            if ($faker->boolean()) {
                $filtros['total_min'] = $faker->numberBetween(0, 200);
                $filtros['total_max'] = $filtros['total_min'] + $faker->numberBetween(0, 100);
            }

            if ($faker->boolean()) {
                $filtros['con'] = $faker->boolean() ? 'devolucion' : 'sin_devolucion';
            }

            $total = $this->getJson(route('ventas.buscar', $filtros))
                ->assertOk()
                ->json('total');

            $this->assertLessThanOrEqual(
                $base,
                $total,
                'Un subconjunto de filtros no puede devolver más registros que el listado base.'
            );
        }
    }
}
