<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Marca;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Un producto marcado como consumo interno no se vende, así que no registra
 * precio de venta: se guarda NULL y el listado lo muestra como "-".
 *
 * Feature: productos-consumo-interno-sin-precio
 */
class ProductoPrecioConsumoInternoTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Categoria $categoria;

    private Marca $marca;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::firstOrCreate(['name' => 'acceso-inventario', 'guard_name' => 'web']);
        $this->user = User::factory()->create();
        $this->user->givePermissionTo('acceso-inventario');

        $this->categoria = Categoria::create(['nombre' => 'Insumos']);
        $this->marca = Marca::create(['nombre' => 'Genérica']);

        $this->actingAs($this->user);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'nombre' => 'Producto de Prueba',
            'precio_compra' => 10,
            'precio_venta' => 20,
            'activo' => 1,
            'destino' => 'comercial',
            'categoria_id' => $this->categoria->id,
            'marca_id' => $this->marca->id,
        ], $overrides);
    }

    public function test_store_de_consumo_interno_ignora_el_precio_de_venta_enviado(): void
    {
        $this->post(route('productos.store'), $this->payload([
            'nombre' => 'Shampoo interno',
            'destino' => 'consumo_interno',
            'precio_venta' => 99.90,
        ]))->assertRedirect(route('productos.index'));

        $producto = Producto::where('nombre', 'Shampoo interno')->firstOrFail();

        $this->assertSame('consumo_interno', $producto->destino);
        $this->assertNull($producto->precio_venta);
    }

    public function test_store_de_consumo_interno_sin_precio_de_venta(): void
    {
        $payload = $this->payload(['nombre' => 'Insumo sin precio', 'destino' => 'consumo_interno']);
        unset($payload['precio_venta']);

        $this->post(route('productos.store'), $payload)
            ->assertRedirect(route('productos.index'));

        $this->assertNull(Producto::where('nombre', 'Insumo sin precio')->firstOrFail()->precio_venta);
    }

    public function test_store_comercial_sigue_exigiendo_precio_de_venta(): void
    {
        $payload = $this->payload(['destino' => 'comercial']);
        unset($payload['precio_venta']);

        $this->post(route('productos.store'), $payload)
            ->assertSessionHasErrors('precio_venta');

        $this->assertDatabaseCount('productos', 0);
    }

    public function test_update_a_consumo_interno_limpia_el_precio_de_venta(): void
    {
        $producto = Producto::factory()->create([
            'nombre' => 'Aceite comercial',
            'precio_venta' => 35,
            'destino' => 'comercial',
        ]);

        $this->put(route('productos.update', $producto), $this->payload([
            'nombre' => $producto->nombre,
            'destino' => 'consumo_interno',
            'precio_venta' => 35,
        ]))->assertRedirect(route('productos.index'));

        $producto->refresh();

        $this->assertSame('consumo_interno', $producto->destino);
        $this->assertNull($producto->precio_venta);
    }

    public function test_update_de_consumo_interno_a_comercial_exige_precio_de_venta(): void
    {
        $producto = Producto::factory()->create([
            'nombre' => 'Insumo interno',
            'precio_venta' => null,
            'destino' => 'consumo_interno',
        ]);

        $payload = $this->payload(['nombre' => $producto->nombre, 'destino' => 'comercial']);
        unset($payload['precio_venta']);

        $this->put(route('productos.update', $producto), $payload)
            ->assertSessionHasErrors('precio_venta');

        $this->assertNull($producto->fresh()->precio_venta);
    }

    public function test_el_buscador_muestra_un_guion_si_no_hay_precio_de_venta(): void
    {
        Producto::factory()->create([
            'nombre' => 'Insumo buscable',
            'precio_venta' => null,
            'destino' => 'consumo_interno',
        ]);

        $this->getJson(route('productos.buscar', ['q' => 'Insumo buscable']))
            ->assertOk()
            ->assertJsonPath('productos.0.precio_venta', '-');
    }

    public function test_el_formulario_bloquea_el_precio_de_venta_para_consumo_interno(): void
    {
        $interno = Producto::factory()->create([
            'precio_venta' => null,
            'destino' => 'consumo_interno',
        ]);
        $comercial = Producto::factory()->create([
            'precio_venta' => 25,
            'destino' => 'comercial',
        ]);

        $inputInterno = $this->inputPrecioVenta(route('productos.edit', $interno));
        $this->assertMatchesRegularExpression('/\sdisabled(?!:)/', $inputInterno);
        $this->assertDoesNotMatchRegularExpression('/\srequired(?!:)/', $inputInterno);

        $inputComercial = $this->inputPrecioVenta(route('productos.edit', $comercial));
        $this->assertMatchesRegularExpression('/\srequired(?!:)/', $inputComercial);
        $this->assertDoesNotMatchRegularExpression('/\sdisabled(?!:)/', $inputComercial);

        $inputCreacion = $this->inputPrecioVenta(route('productos.create'));
        $this->assertMatchesRegularExpression('/\srequired(?!:)/', $inputCreacion);
    }

    private function inputPrecioVenta(string $url): string
    {
        $html = (string) $this->get($url)->assertOk()->getContent();

        preg_match('/<input[^>]*id="precio_venta"[^>]*>/s', $html, $coincidencias);

        $this->assertNotEmpty($coincidencias, 'El formulario debe incluir el campo precio_venta.');

        return $coincidencias[0];
    }
}
