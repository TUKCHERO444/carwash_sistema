<?php

namespace Tests\Feature;

use App\Models\Caja;
use App\Models\Compra;
use App\Models\DetalleCompra;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Destino de la mercadería comprada, marcado por línea de detalle.
 *
 * Feature: compras-destino-por-linea
 */
class CompraDestinoTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Proveedor $proveedor;

    private Producto $producto;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::firstOrCreate(['name' => 'acceso-compras', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'acceso-caja', 'guard_name' => 'web']);

        $this->user = User::factory()->create();
        $this->user->givePermissionTo(['acceso-compras', 'acceso-caja']);
        $this->actingAs($this->user);

        $this->proveedor = Proveedor::factory()->create(['estado' => '1']);
        $this->producto = Producto::factory()->conExistencias(0)->create([
            'precio_compra' => 0,
            'precio_venta' => 100,
            'destino' => 'comercial',
        ]);
    }

    private function payload(array $linea = []): array
    {
        return [
            'proveedor_id' => $this->proveedor->id,
            'fecha' => now()->format('Y-m-d'),
            'tipo_documento' => 'Factura',
            'numero_documento' => 'F001-001',
            'detalle' => [array_merge([
                'producto_id' => $this->producto->id,
                'cantidad' => 5,
                'costo_unitario' => 20,
            ], $linea)],
        ];
    }

    private function compraBorrador(?string $destinoLinea): Compra
    {
        $compra = Compra::factory()->borrador()->create([
            'proveedor_id' => $this->proveedor->id,
            'subtotal' => 100,
            'total' => 100,
        ]);

        DetalleCompra::create([
            'compra_id' => $compra->id,
            'producto_id' => $this->producto->id,
            'cantidad' => 5,
            'costo_unitario' => 20,
            'subtotal' => 100,
            'destino' => $destinoLinea,
        ]);

        return $compra;
    }

    public function test_store_usa_comercial_por_defecto(): void
    {
        $this->post(route('compras.store'), $this->payload())
            ->assertRedirect();

        $detalle = DetalleCompra::first();

        $this->assertSame('comercial', $detalle->destino);
    }

    public function test_store_guarda_el_destino_marcado_en_cada_linea(): void
    {
        $insumo = Producto::factory()->conExistencias(0)->create([
            'precio_compra' => 0,
            'precio_venta' => 0,
        ]);

        $payload = $this->payload(['destino' => 'consumo_interno']);
        $payload['detalle'][] = [
            'producto_id' => $insumo->id,
            'cantidad' => 2,
            'costo_unitario' => 15,
            'destino' => 'comercial',
        ];

        $this->post(route('compras.store'), $payload)->assertRedirect();

        $this->assertDatabaseHas('detalle_compras', [
            'producto_id' => $this->producto->id,
            'destino' => 'consumo_interno',
        ]);
        $this->assertDatabaseHas('detalle_compras', [
            'producto_id' => $insumo->id,
            'destino' => 'comercial',
        ]);
    }

    public function test_store_rechaza_un_destino_invalido(): void
    {
        $this->post(route('compras.store'), $this->payload(['destino' => 'inventado']))
            ->assertSessionHasErrors('detalle.0.destino');

        $this->assertDatabaseCount('compras', 0);
    }

    public function test_update_guarda_el_destino_de_las_lineas(): void
    {
        $compra = $this->compraBorrador(null);

        $this->put(route('compras.update', $compra), $this->payload([
            'destino' => 'consumo_interno',
        ]))->assertRedirect(route('compras.show', $compra));

        $this->assertSame(
            'consumo_interno',
            DetalleCompra::where('compra_id', $compra->id)->first()->destino
        );
    }

    public function test_create_expone_el_catalogo_de_destinos_al_formulario(): void
    {
        $this->get(route('compras.create'))
            ->assertOk()
            ->assertSee('Destino')
            ->assertSee('window.destinos', false)
            ->assertSee('consumo_interno')
            ->assertSee('comercial');
    }

    public function test_edit_muestra_el_destino_guardado_de_cada_linea(): void
    {
        $compra = $this->compraBorrador('consumo_interno');

        $this->get(route('compras.edit', $compra))
            ->assertOk()
            ->assertSee('window.destinos', false)
            ->assertSee('name="detalle[0][destino]"', false)
            ->assertSee('value="consumo_interno"', false);
    }

    public function test_show_muestra_la_columna_destino(): void
    {
        $compra = $this->compraBorrador('consumo_interno');

        $this->get(route('compras.show', $compra))
            ->assertOk()
            ->assertSee('Destino')
            ->assertSee('Consumo interno');
    }

    public function test_recibir_aplica_el_destino_de_la_linea_al_producto(): void
    {
        Caja::create([
            'user_id' => $this->user->id,
            'estado' => 'abierta',
            'monto_inicial' => 500,
            'fecha_apertura' => now(),
        ]);

        $compra = $this->compraBorrador('consumo_interno');

        $this->post(route('compras.recibir', $compra))
            ->assertRedirect(route('compras.show', $compra))
            ->assertSessionHas('success');

        $this->assertSame('consumo_interno', $this->producto->fresh()->destino);
    }

    public function test_recibir_no_reescribe_el_destino_de_lineas_historicas(): void
    {
        Caja::create([
            'user_id' => $this->user->id,
            'estado' => 'abierta',
            'monto_inicial' => 500,
            'fecha_apertura' => now(),
        ]);

        $this->producto->update(['destino' => 'consumo_interno']);

        // Línea antigua: sin destino registrado (null).
        $compra = $this->compraBorrador(null);

        $this->post(route('compras.recibir', $compra))
            ->assertSessionHas('success');

        $this->assertSame('consumo_interno', $this->producto->fresh()->destino);
    }
}
