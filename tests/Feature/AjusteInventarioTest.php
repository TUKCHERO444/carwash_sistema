<?php

namespace Tests\Feature;

use App\Models\AjusteInventario;
use App\Models\DetalleAjusteInventario;
use App\Models\MovimientoKardex;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Ajustes de inventario bajo el modelo de "stock final": la cantidad que
 * declara el usuario es el stock que debe quedar, y el servicio calcula la
 * diferencia contra el stock real bloqueado.
 */
class AjusteInventarioTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['acceso-ajustes', 'acceso-inventario', 'acceso-auditoria'] as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        $this->user = User::factory()->create();
        $this->user->givePermissionTo(['acceso-ajustes', 'acceso-inventario', 'acceso-auditoria']);
        $this->actingAs($this->user);
    }

    private function producto(int $stock = 10, bool $activo = true): Producto
    {
        return Producto::factory()->conExistencias($stock)->create(['activo' => $activo]);
    }

    /**
     * @param  array<int, array{producto: Producto, cantidad: int}>  $lineas
     */
    private function payload(string $tipo, array $lineas, ?string $motivo = 'Motivo de prueba suficientemente largo.'): array
    {
        return [
            'tipo' => $tipo,
            'motivo' => $motivo,
            'lineas' => array_map(fn ($linea) => [
                'producto_id' => $linea['producto']->id,
                'cantidad' => $linea['cantidad'],
            ], $lineas),
        ];
    }

    public function test_stock_final_menor_genera_salida_y_reemplaza_el_stock(): void
    {
        $producto = $this->producto(10);

        $this->post(route('ajustes.store'), $this->payload('negativo', [
            ['producto' => $producto, 'cantidad' => 7],
        ]))->assertRedirect()->assertSessionHas('success');

        $ajuste = AjusteInventario::firstOrFail();

        $this->assertSame(7, $producto->fresh()->stock);
        $this->assertSame(7, $producto->fresh()->inventario);
        $this->assertDatabaseHas('detalle_ajustes_inventario', [
            'ajuste_id' => $ajuste->id,
            'producto_id' => $producto->id,
            'cantidad' => -3,
            'stock_antes' => 10,
            'stock_despues' => 7,
        ]);
        $this->assertDatabaseHas('movimientos_kardex', [
            'producto_id' => $producto->id,
            'tipo' => 'salida',
            'fuente' => 'ajuste_negativo',
            'origen_id' => $ajuste->correlativo,
            'cantidad' => 3,
            'stock_antes' => 10,
            'stock_despues' => 7,
        ]);
    }

    public function test_stock_final_mayor_genera_entrada(): void
    {
        $producto = $this->producto(5);

        $this->post(route('ajustes.store'), $this->payload('positivo', [
            ['producto' => $producto, 'cantidad' => 9],
        ]))->assertRedirect();

        $ajuste = AjusteInventario::firstOrFail();

        $this->assertSame(9, $producto->fresh()->stock);
        $this->assertDatabaseHas('movimientos_kardex', [
            'producto_id' => $producto->id,
            'tipo' => 'entrada',
            'fuente' => 'ajuste_positivo',
            'origen_id' => $ajuste->correlativo,
            'cantidad' => 4,
            'stock_despues' => 9,
        ]);
    }

    public function test_tipo_dano_rechaza_aumento_de_stock_y_sugiere_positivo(): void
    {
        $producto = $this->producto(5);

        $this->post(route('ajustes.store'), $this->payload('daño', [
            ['producto' => $producto, 'cantidad' => 9],
        ]))->assertRedirect()->assertSessionHas('error');

        $this->assertStringContainsString('Ajuste Positivo', (string) session('error'));
        $this->assertSame(0, AjusteInventario::count());
        $this->assertSame(5, $producto->fresh()->stock);
        $this->assertSame(0, MovimientoKardex::count());
    }

    public function test_tipo_negativo_rechaza_aumento_de_stock(): void
    {
        $producto = $this->producto(10);

        $this->post(route('ajustes.store'), $this->payload('negativo', [
            ['producto' => $producto, 'cantidad' => 12],
        ]))->assertRedirect()->assertSessionHas('error');

        $this->assertSame(0, AjusteInventario::count());
        $this->assertSame(10, $producto->fresh()->stock);
        $this->assertSame(0, MovimientoKardex::count());
    }

    public function test_tipo_positivo_rechaza_reduccion_de_stock(): void
    {
        $producto = $this->producto(10);

        $this->post(route('ajustes.store'), $this->payload('positivo', [
            ['producto' => $producto, 'cantidad' => 7],
        ]))->assertRedirect()->assertSessionHas('error');

        $this->assertStringContainsString('Ajuste Negativo', (string) session('error'));
        $this->assertSame(0, AjusteInventario::count());
        $this->assertSame(10, $producto->fresh()->stock);
    }

    public function test_consumo_interno_rechaza_aumento_de_stock(): void
    {
        $producto = Producto::factory()->conExistencias(5)->create(['destino' => 'consumo_interno']);

        $this->post(route('ajustes.store'), $this->payload('consumo_interno', [
            ['producto' => $producto, 'cantidad' => 8],
        ]))->assertRedirect()->assertSessionHas('error');

        $this->assertSame(0, AjusteInventario::count());
        $this->assertSame(5, $producto->fresh()->stock);
        $this->assertSame(0, MovimientoKardex::count());
    }

    public function test_conteo_fisico_permite_subir_y_bajar_stock(): void
    {
        $sube = $this->producto(2);
        $baja = $this->producto(10);

        $this->post(route('ajustes.store'), $this->payload('conteo_fisico', [
            ['producto' => $sube, 'cantidad' => 6],
            ['producto' => $baja, 'cantidad' => 4],
        ]))->assertRedirect()->assertSessionHas('success');

        $this->assertSame(6, $sube->fresh()->stock);
        $this->assertSame(4, $baja->fresh()->stock);
    }

    public function test_conteo_fisico_reemplaza_el_stock_y_registra_la_diferencia(): void
    {
        $producto = $this->producto(47);

        $this->post(route('ajustes.store'), $this->payload('conteo_fisico', [
            ['producto' => $producto, 'cantidad' => 42],
        ]))->assertRedirect();

        $this->assertSame(42, $producto->fresh()->stock);
        $this->assertDatabaseHas('movimientos_kardex', [
            'producto_id' => $producto->id,
            'tipo' => 'salida',
            'fuente' => 'conteo_fisico',
            'cantidad' => 5,
            'stock_antes' => 47,
            'stock_despues' => 42,
        ]);
    }

    public function test_multiples_lineas_se_registran_en_la_misma_operacion(): void
    {
        $sube = $this->producto(2);
        $baja = $this->producto(10);

        $this->post(route('ajustes.store'), $this->payload('conteo_fisico', [
            ['producto' => $sube, 'cantidad' => 6],
            ['producto' => $baja, 'cantidad' => 4],
        ]))->assertRedirect();

        $ajuste = AjusteInventario::firstOrFail();

        $this->assertSame(2, $ajuste->detalles()->count());
        $this->assertSame(
            2,
            MovimientoKardex::where('origen_id', $ajuste->correlativo)->count()
        );
        $this->assertSame(6, $sube->fresh()->stock);
        $this->assertSame(4, $baja->fresh()->stock);
    }

    public function test_linea_sin_cambio_no_genera_movimiento(): void
    {
        $igual = $this->producto(8);
        $cambia = $this->producto(8);

        $this->post(route('ajustes.store'), $this->payload('conteo_fisico', [
            ['producto' => $igual, 'cantidad' => 8],
            ['producto' => $cambia, 'cantidad' => 3],
        ]))->assertRedirect();

        $ajuste = AjusteInventario::firstOrFail();

        $this->assertSame(1, DetalleAjusteInventario::count());
        $this->assertDatabaseMissing('detalle_ajustes_inventario', [
            'ajuste_id' => $ajuste->id,
            'producto_id' => $igual->id,
        ]);
        $this->assertSame(8, $igual->fresh()->stock);
        $this->assertSame(3, $cambia->fresh()->stock);
    }

    public function test_todas_las_lineas_sin_cambio_rechazan_el_ajuste(): void
    {
        $producto = $this->producto(8);

        $this->post(route('ajustes.store'), $this->payload('conteo_fisico', [
            ['producto' => $producto, 'cantidad' => 8],
        ]))->assertRedirect()->assertSessionHas('error');

        $this->assertSame(0, AjusteInventario::count());
        $this->assertSame(0, MovimientoKardex::count());
        $this->assertSame(8, $producto->fresh()->stock);
    }

    public function test_producto_repetido_no_es_valido(): void
    {
        $producto = $this->producto(10);

        $this->post(route('ajustes.store'), $this->payload('conteo_fisico', [
            ['producto' => $producto, 'cantidad' => 5],
            ['producto' => $producto, 'cantidad' => 3],
        ]))->assertSessionHasErrors('lineas.0.producto_id');

        $this->assertSame(0, AjusteInventario::count());
        $this->assertSame(10, $producto->fresh()->stock);
    }

    public function test_producto_inactivo_revierte_toda_la_operacion(): void
    {
        $activo = $this->producto(10);
        $inactivo = $this->producto(10, activo: false);

        $this->post(route('ajustes.store'), $this->payload('conteo_fisico', [
            ['producto' => $activo, 'cantidad' => 4],
            ['producto' => $inactivo, 'cantidad' => 4],
        ]))->assertRedirect()->assertSessionHas('error');

        $this->assertSame(0, AjusteInventario::count());
        $this->assertSame(0, MovimientoKardex::count());
        $this->assertSame(10, $activo->fresh()->stock);
        $this->assertSame(10, $inactivo->fresh()->stock);
    }

    public function test_show_muestra_el_ajuste_sus_lineas_y_su_kardex(): void
    {
        $producto = $this->producto(10);
        $producto->update(['nombre' => 'Shampoo de prueba']);

        $this->post(route('ajustes.store'), $this->payload('daño', [
            ['producto' => $producto, 'cantidad' => 6],
        ], 'Rotura durante el traslado.'))->assertRedirect();

        $ajuste = AjusteInventario::firstOrFail();

        $this->get(route('ajustes.show', $ajuste))
            ->assertOk()
            ->assertSee($ajuste->correlativo)
            ->assertSee('Shampoo de prueba')
            ->assertSee('Rotura durante el traslado.')
            ->assertSee('Daño')
            ->assertSee('Ver Kardex');
    }

    public function test_create_muestra_el_formulario_de_stock_final(): void
    {
        $this->producto(10);

        $this->get(route('ajustes.create'))
            ->assertOk()
            ->assertSee('Stock Final')
            ->assertSee('El sistema calcula la diferencia contra el stock actual')
            ->assertSee('window.ajusteLineas');
    }

    public function test_index_filtra_por_tipo_y_pagina_de_diez(): void
    {
        $producto = $this->producto(50);

        foreach (range(1, 12) as $i) {
            $this->post(route('ajustes.store'), $this->payload('conteo_fisico', [
                ['producto' => $producto, 'cantidad' => $i],
            ]))->assertRedirect();
        }

        $this->assertSame(12, AjusteInventario::count());

        $this->get(route('ajustes.index'))
            ->assertOk()
            ->assertViewHas('ajustes', fn ($ajustes) => $ajustes->count() === 10);

        $this->get(route('ajustes.index', ['tipo' => 'conteo_fisico']))
            ->assertOk()
            ->assertSee('Conteo Físico');
    }
}
