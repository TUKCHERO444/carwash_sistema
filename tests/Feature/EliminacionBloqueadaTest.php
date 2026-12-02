<?php

namespace Tests\Feature;

use App\Models\Compra;
use App\Models\DetalleVenta;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\User;
use App\Models\Venta;
use App\Support\EliminacionBloqueada;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PDOException;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Aviso global de eliminación bloqueada por datos vinculados.
 *
 * Cuando una FK `restrict` impide borrar un registro, el sistema debe
 * redirigir con el flash que consume `resources/js/eliminacion-bloqueada.js`
 * (modal de advertencia) en lugar de mostrar la excepción de Laravel.
 */
class EliminacionBloqueadaTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['acceso-inventario', 'acceso-proveedores', 'acceso-usuarios'] as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        $this->admin = User::factory()->create();
        $this->admin->givePermissionTo(['acceso-inventario', 'acceso-proveedores', 'acceso-usuarios']);

        $this->actingAs($this->admin);
    }

    /** @test */
    public function el_producto_con_ventas_asociadas_no_se_elimina_y_avisa_con_el_modal(): void
    {
        $producto = Producto::factory()->create(['nombre' => 'Aceite 20W50']);

        $venta = Venta::create([
            'correlativo' => 'VTA-0001',
            'total' => 50,
            'user_id' => $this->admin->id,
        ]);

        DetalleVenta::create([
            'venta_id' => $venta->id,
            'producto_id' => $producto->id,
            'cantidad' => 1,
            'precio_unitario' => 50,
            'subtotal' => 50,
        ]);

        $this->from(route('productos.index'))
            ->delete(route('productos.destroy', $producto))
            ->assertRedirect(route('productos.index'))
            ->assertSessionHas(EliminacionBloqueada::FLASH_KEY, function ($aviso) {
                return str_contains($aviso['mensaje'], 'No se puede eliminar el producto')
                    && str_contains($aviso['mensaje'], 'Aceite 20W50');
            })
            ->assertSessionHas('error');

        $this->assertDatabaseHas('productos', ['id' => $producto->id]);
    }

    /** @test */
    public function el_proveedor_con_compras_asociadas_no_se_elimina_y_avisa_con_el_modal(): void
    {
        $proveedor = Proveedor::factory()->create();

        Compra::factory()->create([
            'proveedor_id' => $proveedor->id,
            'user_id' => $this->admin->id,
        ]);

        $this->from(route('proveedores.index'))
            ->delete(route('proveedores.destroy', $proveedor))
            ->assertRedirect(route('proveedores.index'))
            ->assertSessionHas(EliminacionBloqueada::FLASH_KEY, function ($aviso) {
                return str_contains($aviso['mensaje'], 'compras registradas');
            });

        $this->assertDatabaseHas('proveedores', ['id' => $proveedor->id]);
    }

    /** @test */
    public function el_usuario_con_operaciones_registradas_no_se_elimina_y_avisa_con_el_modal(): void
    {
        $objetivo = User::factory()->create();

        Venta::create([
            'correlativo' => 'VTA-0002',
            'total' => 30,
            'user_id' => $objetivo->id,
        ]);

        $this->from(route('users.index'))
            ->delete(route('users.destroy', $objetivo))
            ->assertRedirect(route('users.index'))
            ->assertSessionHas(EliminacionBloqueada::FLASH_KEY, function ($aviso) {
                return str_contains($aviso['mensaje'], 'No se puede eliminar el usuario');
            });

        $this->assertDatabaseHas('users', ['id' => $objetivo->id]);
    }

    /** @test */
    public function un_producto_sin_vinculos_si_se_elimina(): void
    {
        $producto = Producto::factory()->create();

        $this->delete(route('productos.destroy', $producto))
            ->assertRedirect(route('productos.index'))
            ->assertSessionMissing(EliminacionBloqueada::FLASH_KEY)
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('productos', ['id' => $producto->id]);
    }

    /** @test */
    public function detecta_la_violacion_de_clave_foranea_en_sqlite_y_mysql(): void
    {
        foreach ([
            'SQLSTATE[23000]: Integrity constraint violation: 19 FOREIGN KEY constraint failed',
            'SQLSTATE[23000]: Integrity constraint violation: 1451 Cannot delete or update a parent row: a foreign key constraint fails',
        ] as $mensaje) {
            $excepcion = new QueryException(
                'sqlite',
                'delete from "productos" where "id" = ?',
                [1],
                new PDOException($mensaje, 23000),
            );

            $this->assertTrue(EliminacionBloqueada::esViolacionDeVinculos($excepcion), $mensaje);
        }
    }

    /** @test */
    public function no_confunde_otros_errores_de_integridad_con_una_clave_foranea(): void
    {
        $excepcion = new QueryException(
            'sqlite',
            'insert into "productos" default values',
            [],
            new PDOException('SQLSTATE[23000]: Integrity constraint violation: 19 NOT NULL constraint failed: productos.nombre', 23000),
        );

        $this->assertFalse(EliminacionBloqueada::esViolacionDeVinculos($excepcion));
    }
}
