<?php

namespace Tests\Feature;

use App\Models\AjusteInventario;
use App\Models\Producto;
use App\Models\User;
use App\Services\KardexService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ConsumoInternoTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['acceso-ajustes', 'acceso-inventario'] as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        $this->user = User::factory()->create();
        $this->user->givePermissionTo(['acceso-ajustes', 'acceso-inventario']);
        $this->actingAs($this->user);
    }

    private function producto(int $stock = 10, string $destino = 'consumo_interno'): Producto
    {
        return Producto::factory()->conExistencias($stock)->create([
            'nombre' => 'Shampoo industrial',
            'destino' => $destino,
        ]);
    }

    /**
     * @param  int  $stockFinal  Stock que debe quedar tras el ajuste (modelo de reemplazo).
     */
    private function payload(Producto $producto, int $stockFinal, ?string $motivo = 'Consumo interno para servicios de lavado.'): array
    {
        return [
            'tipo' => 'consumo_interno',
            'motivo' => $motivo,
            'lineas' => [
                ['producto_id' => $producto->id, 'cantidad' => $stockFinal],
            ],
        ];
    }

    public function test_consumo_interno_descuenta_con_kardex_y_trazabilidad(): void
    {
        // Feature: consumo-interno-insumos, Property 1: salida controlada y trazable.
        $producto = $this->producto(10);

        // El formulario declara el stock final (8), no la cantidad consumida.
        $this->post(route('ajustes.store'), $this->payload($producto, 8))
            ->assertRedirect()
            ->assertSessionHas('success');

        $ajuste = AjusteInventario::first();
        $this->assertSame('consumo_interno', $ajuste->tipo);

        $this->assertSame(8, $producto->fresh()->stock);
        $this->assertDatabaseHas('movimientos_kardex', [
            'producto_id' => $producto->id,
            'tipo' => 'salida',
            'fuente' => 'consumo_interno',
            'origen_id' => $ajuste->correlativo,
            'cantidad' => 2,
            'stock_antes' => 10,
            'stock_despues' => 8,
            'usuario_id' => $this->user->id,
        ]);
        $this->assertDatabaseHas('detalle_ajustes_inventario', [
            'ajuste_id' => $ajuste->id,
            'producto_id' => $producto->id,
            'cantidad' => -2,
        ]);
        $this->assertDatabaseHas('registros_auditoria', [
            'modulo' => 'ajustes',
            'accion' => 'crear ajuste',
            'usuario_id' => $this->user->id,
        ]);
    }

    public function test_consumo_interno_tambien_reemplaza_el_stock(): void
    {
        $producto = $this->producto(10);

        // El consumo interno sigue el mismo modelo que el resto: stock final.
        $this->post(route('ajustes.store'), $this->payload($producto, 7))
            ->assertRedirect();

        $this->assertSame(7, $producto->fresh()->stock);
        $this->assertDatabaseHas('movimientos_kardex', [
            'producto_id' => $producto->id,
            'tipo' => 'salida',
            'fuente' => 'consumo_interno',
            'cantidad' => 3,
        ]);
    }

    public function test_motivo_obligatorio_y_cantidad_no_negativa(): void
    {
        $producto = $this->producto(2);

        $this->post(route('ajustes.store'), $this->payload($producto, 1, ''))
            ->assertSessionHasErrors('motivo');
        $this->assertSame(0, AjusteInventario::count());

        // El stock final es absoluto: un valor negativo no es un descuento.
        $this->post(route('ajustes.store'), $this->payload($producto, -1))
            ->assertSessionHasErrors('lineas.0.cantidad');
        $this->assertSame(0, AjusteInventario::count());
        $this->assertSame(2, $producto->fresh()->stock);
    }

    public function test_dano_es_el_unico_tipo_de_perdida(): void
    {
        // Feature: consumo-interno-insumos, Property 2: pérdida y consumo diferenciados.
        $this->assertContains('consumo_interno', KardexService::fuentesValidas());
        $this->assertArrayHasKey('consumo_interno', AjusteInventario::TIPOS);
        $this->assertArrayHasKey('daño', AjusteInventario::TIPOS);

        // `merma` se fusionó en `daño` (migración 2026_11_13_000002).
        $this->assertArrayNotHasKey('merma', AjusteInventario::TIPOS);
        $this->assertNotContains('merma', KardexService::fuentesValidas());

        $producto = $this->producto(10);
        $payload = $this->payload($producto, 9, 'Rotura de frasco durante el lavado.');
        $payload['tipo'] = 'daño';

        $this->post(route('ajustes.store'), $payload)->assertRedirect();

        $this->assertSame(9, $producto->fresh()->stock);
        $this->assertDatabaseHas('movimientos_kardex', [
            'producto_id' => $producto->id,
            'tipo' => 'salida',
            'fuente' => 'daño',
            'cantidad' => 1,
        ]);
    }

    public function test_tipo_merma_ya_no_es_valido(): void
    {
        $producto = $this->producto(10);

        $payload = $this->payload($producto, 5, 'Intento con el tipo retirado.');
        $payload['tipo'] = 'merma';

        $this->post(route('ajustes.store'), $payload)
            ->assertSessionHasErrors('tipo');

        $this->assertSame(0, AjusteInventario::count());
        $this->assertSame(10, $producto->fresh()->stock);
    }

    public function test_consumo_interno_solo_admite_productos_de_consumo_interno(): void
    {
        // El formulario y el servidor limitan este tipo de ajuste a los
        // insumos marcados con destino `consumo_interno`.
        $producto = $this->producto(10, 'comercial');

        $this->post(route('ajustes.store'), $this->payload($producto, 8))
            ->assertSessionHasErrors('lineas');

        $this->assertSame(0, AjusteInventario::count());
        $this->assertSame(10, $producto->fresh()->stock);
        $this->assertSame('comercial', $producto->fresh()->destino);
    }

    public function test_create_expone_el_destino_y_la_ayuda_de_consumo_interno(): void
    {
        $this->producto(10);

        $this->get(route('ajustes.create'))
            ->assertOk()
            ->assertSee('ayuda-productos-consumo')
            ->assertSee('"destino":"consumo_interno"', false)
            ->assertSee('Solo se muestran los productos marcados con destino');
    }

    public function test_producto_destino_por_defecto_y_edicion(): void
    {
        $producto = Producto::factory()->conExistencias(5)->create();

        $this->assertSame('comercial', $producto->fresh()->destino);

        $this->put(route('productos.update', $producto), [
            'nombre' => $producto->nombre,
            'categoria_id' => $producto->categoria_id,
            'marca_id' => $producto->marca_id,
            'precio_compra' => 10,
            'precio_venta' => 20,
            'destino' => 'consumo_interno',
        ])->assertRedirect();

        $this->assertSame('consumo_interno', $producto->fresh()->destino);
        $this->assertSame('Consumo interno', Producto::etiquetaDestino('consumo_interno'));

        $this->get(route('productos.index'))
            ->assertOk()
            ->assertSee('Consumo interno');
    }

    public function test_index_ajustes_filtra_y_muestra_consumo(): void
    {
        $producto = $this->producto(10);
        $this->post(route('ajustes.store'), $this->payload($producto, 9));

        $this->get(route('ajustes.index', ['tipo' => 'consumo_interno']))
            ->assertOk()
            ->assertSee('Consumo Interno');
    }
}
