<?php

namespace Tests\Feature\CambioAceite;

use App\Models\CambioAceite;
use App\Models\Cliente;
use App\Models\Producto;
use App\Models\Trabajador;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\Concerns\RegistraAsistencia;
use Tests\TestCase;

/**
 * Regresión: la edición de un cambio de aceite no debe perder los productos
 * que el usuario acababa de modificar cuando el servidor rechaza el envío.
 */
class EdicionOldInputTest extends TestCase
{
    use RefreshDatabase;
    use RegistraAsistencia;

    private User $user;

    private Trabajador $trabajador;

    private Producto $producto;

    private CambioAceite $cambioAceite;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::firstOrCreate(['name' => 'acceso-ventas', 'guard_name' => 'web']);
        $this->user = User::factory()->create();
        $this->user->givePermissionTo('acceso-ventas');

        $this->trabajador = Trabajador::create(['nombre' => 'Mecánico Test', 'estado' => true]);
        $this->marcarAsistenciaHoy($this->trabajador);

        $this->producto = Producto::factory()->create([
            'nombre' => 'Aceite 10W40',
            'precio_compra' => 20.00,
            'precio_venta' => 35.00,
            'stock' => 10,
            'inventario' => 10,
            'activo' => true,
        ]);
    }

    private function crearPendiente(): void
    {
        $cliente = Cliente::create(['placa' => 'ABC123', 'nombre' => 'Juan']);

        $this->cambioAceite = CambioAceite::create([
            'cliente_id' => $cliente->id,
            'user_id' => $this->user->id,
            'fecha' => now()->toDateString(),
            'precio' => 70.00,
            'total' => 70.00,
            'estado' => 'pendiente',
        ]);

        $this->cambioAceite->productos()->attach($this->producto->id, [
            'cantidad' => 2,
            'precio' => 35.00,
            'total' => 70.00,
        ]);
    }

    public function test_edit_rehidrata_los_productos_desde_old_tras_un_error_de_validacion(): void
    {
        $this->crearPendiente();

        // `total` en 0 fuerza el error; la tabla debe conservar lo enviado.
        $response = $this->actingAs($this->user)
            ->from(route('cambio-aceite.edit', $this->cambioAceite))
            ->followingRedirects()
            ->put(route('cambio-aceite.update', $this->cambioAceite), [
                'placa' => 'ABC123',
                'nombre' => 'Juan',
                'trabajadores_ids' => [$this->trabajador->id],
                'fecha' => now()->toDateString(),
                'precio' => 105.00,
                'total' => 0,
                'metodo_pago' => 'efectivo',
                'productos' => [
                    [
                        'producto_id' => $this->producto->id,
                        'cantidad' => 3,
                        'precio' => 35.00,
                        'total' => 105.00,
                    ],
                ],
            ]);

        $response->assertOk()->assertViewIs('cambio-aceite.edit');

        $productos = $response->viewData('productosExistentes');

        $this->assertSame([$this->producto->id], array_column($productos, 'id'));
        $this->assertSame(3, $productos[0]['cantidad']);
    }
}
