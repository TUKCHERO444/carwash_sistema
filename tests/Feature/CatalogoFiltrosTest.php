<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Lavado;
use App\Models\Marca;
use App\Models\MetodoPago;
use App\Models\Producto;
use App\Models\TipoVehiculo;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Filtros y búsqueda de los catálogos menores.
 *
 * Feature: filtros-busqueda-listados, Requirement 23
 */
class CatalogoFiltrosTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            'acceso-roles',
            'acceso-metodos-pago',
            'acceso-tipos-vehiculo',
            'acceso-inventario',
        ] as $permiso) {
            Permission::firstOrCreate(['name' => $permiso, 'guard_name' => 'web']);
        }

        $this->user = User::factory()->create();
        $this->user->givePermissionTo([
            'acceso-roles',
            'acceso-metodos-pago',
            'acceso-tipos-vehiculo',
            'acceso-inventario',
        ]);
        $this->actingAs($this->user);
    }

    private function metodoPago(string $codigo, string $nombre, array $atributos = []): MetodoPago
    {
        return MetodoPago::create(array_merge([
            'codigo' => $codigo,
            'nombre' => $nombre,
            'activo' => true,
            'es_efectivo' => false,
            'orden' => 0,
        ], $atributos));
    }

    private function venta(): Venta
    {
        return Venta::create([
            'correlativo' => 'VTA-'.strtoupper(uniqid()),
            'subtotal' => 100,
            'total' => 100,
            'user_id' => $this->user->id,
        ]);
    }

    public function test_roles_filtra_por_texto_y_protegido(): void
    {
        $operador = Role::create(['name' => 'Operador', 'guard_name' => 'web']);
        Role::create(['name' => 'Administrador', 'guard_name' => 'web']);

        $permiso = Permission::firstOrCreate(['name' => 'gestionar-caja', 'guard_name' => 'web']);
        $operador->givePermissionTo($permiso);

        $this->get(route('roles.index'))
            ->assertOk()
            ->assertSee('id="buscador-roles"', false)
            ->assertSee('id="roles-filtros"', false)
            ->assertSee('id="roles-tbody"', false)
            ->assertSee('id="roles-cards"', false);

        $this->get(route('roles.index', ['q' => 'Operador']))
            ->assertOk()
            ->assertViewHas('roles', fn (Collection $roles) => $roles->count() === 1
                && $roles->first()->name === 'Operador');

        $this->get(route('roles.index', ['q' => 'gestionar']))
            ->assertOk()
            ->assertViewHas('roles', fn (Collection $roles) => $roles->count() === 1
                && $roles->first()->name === 'Operador');

        $this->get(route('roles.index', ['protegido' => '1']))
            ->assertOk()
            ->assertViewHas('roles', fn (Collection $roles) => $roles->count() === 1
                && $roles->first()->name === 'Administrador');

        $this->get(route('roles.index', ['protegido' => '0']))
            ->assertOk()
            ->assertViewHas('roles', fn (Collection $roles) => $roles->count() === 1
                && $roles->first()->name === 'Operador');
    }

    public function test_roles_busqueda_ajax(): void
    {
        Role::create(['name' => 'Operador', 'guard_name' => 'web']);

        $this->getJson(route('roles.buscar', ['q' => 'Operador']))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('total', 1)
            ->assertJsonStructure(['html', 'html_tarjetas']);
    }

    public function test_metodos_pago_filtra_por_texto_estado_efectivo_y_uso(): void
    {
        MetodoPago::query()->delete();

        $efectivo = $this->metodoPago('efectivo', 'Efectivo', ['es_efectivo' => true]);
        $yape = $this->metodoPago('yape', 'Yape');
        $tarjeta = $this->metodoPago('tarjeta', 'Tarjeta', ['activo' => false]);

        $this->venta()->pagos()->create([
            'metodo_pago_id' => $yape->id,
            'monto' => 100,
            'user_id' => $this->user->id,
        ]);

        $this->get(route('metodos-pago.index'))
            ->assertOk()
            ->assertSee('id="buscador-metodos-pago"', false)
            ->assertSee('id="metodos-pago-tbody"', false);

        $this->get(route('metodos-pago.index', ['q' => 'Yape']))
            ->assertOk()
            ->assertViewHas('metodosPago', fn ($m) => $m->pluck('codigo')->all() === ['yape']);

        $this->get(route('metodos-pago.index', ['q' => 'efect']))
            ->assertOk()
            ->assertViewHas('metodosPago', fn ($m) => $m->pluck('codigo')->all() === ['efectivo']);

        $this->get(route('metodos-pago.index', ['activo' => '0']))
            ->assertOk()
            ->assertViewHas('metodosPago', fn ($m) => $m->pluck('codigo')->all() === ['tarjeta']);

        $this->get(route('metodos-pago.index', ['es_efectivo' => '1']))
            ->assertOk()
            ->assertViewHas('metodosPago', fn ($m) => $m->pluck('codigo')->all() === ['efectivo']);

        $this->get(route('metodos-pago.index', ['uso' => 'con_uso']))
            ->assertOk()
            ->assertViewHas('metodosPago', fn ($m) => $m->pluck('codigo')->all() === ['yape']);

        $this->get(route('metodos-pago.index', ['uso' => 'sin_uso']))
            ->assertOk()
            ->assertViewHas('metodosPago', function ($m) use ($efectivo, $tarjeta) {
                return $m->pluck('codigo')->sort()->values()->all() === collect([$efectivo->codigo, $tarjeta->codigo])->sort()->values()->all();
            });
    }

    public function test_metodos_pago_busqueda_ajax(): void
    {
        MetodoPago::query()->delete();

        $this->metodoPago('yape', 'Yape');

        $this->getJson(route('metodos-pago.buscar', ['q' => 'Yape']))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('total', 1)
            ->assertJsonStructure(['html', 'html_tarjetas']);
    }

    public function test_tipos_vehiculo_filtra_por_texto_precio_y_uso(): void
    {
        $sedan = TipoVehiculo::factory()->create(['nombre' => 'Sedan', 'precio' => 20]);
        $camioneta = TipoVehiculo::factory()->create(['nombre' => 'Camioneta', 'precio' => 80]);

        Lavado::factory()->create(['tipo_vehiculo_id' => $sedan->id]);

        $this->get(route('tipos-vehiculo.index'))
            ->assertOk()
            ->assertSee('id="buscador-tipos-vehiculo"', false)
            ->assertSee('id="tipos-vehiculo-tbody"', false);

        $this->get(route('tipos-vehiculo.index', ['q' => 'Sedan']))
            ->assertOk()
            ->assertViewHas('tiposVehiculo', fn ($t) => $t->pluck('nombre')->all() === ['Sedan']);

        $this->get(route('tipos-vehiculo.index', ['precio_min' => 50]))
            ->assertOk()
            ->assertViewHas('tiposVehiculo', fn ($t) => $t->pluck('nombre')->all() === ['Camioneta']);

        $this->get(route('tipos-vehiculo.index', ['precio_max' => 30]))
            ->assertOk()
            ->assertViewHas('tiposVehiculo', fn ($t) => $t->pluck('nombre')->all() === ['Sedan']);

        $this->get(route('tipos-vehiculo.index', ['uso' => 'con_uso']))
            ->assertOk()
            ->assertViewHas('tiposVehiculo', fn ($t) => $t->pluck('nombre')->all() === ['Sedan']);

        $this->get(route('tipos-vehiculo.index', ['uso' => 'sin_uso']))
            ->assertOk()
            ->assertViewHas('tiposVehiculo', fn ($t) => $t->pluck('nombre')->all() === ['Camioneta']);
    }

    public function test_tipos_vehiculo_busqueda_ajax(): void
    {
        TipoVehiculo::factory()->create(['nombre' => 'Sedan', 'precio' => 20]);

        $this->getJson(route('tipos-vehiculo.buscar', ['q' => 'Sedan']))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('total', 1)
            ->assertJsonStructure(['html', 'html_tarjetas']);
    }

    public function test_categorias_filtra_por_texto_visible_productos_y_orden(): void
    {
        $ceras = Categoria::create(['nombre' => 'Ceras', 'visible_web' => true, 'orden' => 2]);
        $lubricantes = Categoria::create(['nombre' => 'Lubricantes', 'visible_web' => false, 'orden' => 1]);

        Producto::factory()->count(2)->create(['categoria_id' => $ceras->id]);
        Producto::factory()->create(['categoria_id' => $lubricantes->id]);

        $this->get(route('categorias.index'))
            ->assertOk()
            ->assertSee('id="buscador-categorias"', false)
            ->assertSee('id="categorias-filtros"', false)
            ->assertSee('id="categorias-tbody"', false);

        $this->get(route('categorias.index', ['q' => 'Ceras']))
            ->assertOk()
            ->assertViewHas('categorias', fn (Collection $c) => $c->count() === 1
                && $c->first()->nombre === 'Ceras'
                && $c->first()->productos_count === 2);

        $this->get(route('categorias.index', ['visible_web' => '1']))
            ->assertOk()
            ->assertViewHas('categorias', fn (Collection $c) => $c->pluck('nombre')->all() === ['Ceras']);

        $this->get(route('categorias.index', ['productos' => 'con_productos']))
            ->assertOk()
            ->assertViewHas('categorias', fn (Collection $c) => $c->count() === 2);

        $this->get(route('categorias.index', ['productos' => 'sin_productos']))
            ->assertOk()
            ->assertViewHas('categorias', fn (Collection $c) => $c->isEmpty());

        $this->get(route('categorias.index', ['orden' => 'productos_desc']))
            ->assertOk()
            ->assertViewHas('categorias', fn (Collection $c) => $c->first()->nombre === 'Ceras');

        $this->get(route('categorias.index', ['orden' => 'productos_asc']))
            ->assertOk()
            ->assertViewHas('categorias', fn (Collection $c) => $c->first()->nombre === 'Lubricantes');

        $this->get(route('categorias.index', ['orden' => 'nombre_desc']))
            ->assertOk()
            ->assertViewHas('categorias', fn (Collection $c) => $c->first()->nombre === 'Lubricantes');
    }

    public function test_categorias_busqueda_ajax_aplica_filtros_y_devuelve_tarjetas(): void
    {
        $ceras = Categoria::create(['nombre' => 'Ceras', 'visible_web' => true]);
        Categoria::create(['nombre' => 'Lubricantes', 'visible_web' => false]);
        Producto::factory()->create(['categoria_id' => $ceras->id]);

        $response = $this->getJson(route('categorias.buscar', [
            'q' => 'Ceras',
            'productos' => 'con_productos',
        ]))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('total', 1)
            ->assertJsonStructure(['html', 'html_tarjetas']);

        $this->assertStringContainsString('Ceras', $response->json('html'));
        $this->assertStringContainsString('Ceras', $response->json('html_tarjetas'));
    }

    public function test_marcas_filtra_por_texto_visible_productos_y_orden(): void
    {
        $toyota = Marca::create(['nombre' => 'Toyota', 'visible_web' => true, 'orden' => 2]);
        $hyundai = Marca::create(['nombre' => 'Hyundai', 'visible_web' => false, 'orden' => 1]);

        Producto::factory()->count(2)->create(['marca_id' => $toyota->id]);
        Producto::factory()->create(['marca_id' => $hyundai->id]);

        $this->get(route('marcas.index'))
            ->assertOk()
            ->assertSee('id="buscador-marcas"', false)
            ->assertSee('id="marcas-filtros"', false)
            ->assertSee('id="marcas-tbody"', false);

        $this->get(route('marcas.index', ['q' => 'Toyota']))
            ->assertOk()
            ->assertViewHas('marcas', fn ($m) => $m->count() === 1
                && $m->first()->nombre === 'Toyota'
                && $m->first()->productos_count === 2);

        $this->get(route('marcas.index', ['visible_web' => '1']))
            ->assertOk()
            ->assertViewHas('marcas', fn ($m) => $m->pluck('nombre')->all() === ['Toyota']);

        $this->get(route('marcas.index', ['productos' => 'sin_productos']))
            ->assertOk()
            ->assertViewHas('marcas', fn ($m) => $m->isEmpty());

        $this->get(route('marcas.index', ['orden' => 'productos_desc']))
            ->assertOk()
            ->assertViewHas('marcas', fn ($m) => $m->first()->nombre === 'Toyota');

        $this->get(route('marcas.index', ['orden' => 'productos_asc']))
            ->assertOk()
            ->assertViewHas('marcas', fn ($m) => $m->first()->nombre === 'Hyundai');
    }

    public function test_marcas_busqueda_ajax_aplica_filtros_y_devuelve_tarjetas(): void
    {
        $toyota = Marca::create(['nombre' => 'Toyota', 'visible_web' => true]);
        Marca::create(['nombre' => 'Hyundai', 'visible_web' => false]);
        Producto::factory()->create(['marca_id' => $toyota->id]);

        $response = $this->getJson(route('marcas.buscar', [
            'q' => 'Toyota',
            'productos' => 'con_productos',
        ]))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('total', 1)
            ->assertJsonStructure(['html', 'html_tarjetas']);

        $this->assertStringContainsString('Toyota', $response->json('html'));
        $this->assertStringContainsString('Toyota', $response->json('html_tarjetas'));
    }

    public function test_paginacion_conserva_filtros_en_metodos_y_tipos(): void
    {
        MetodoPago::query()->delete();

        foreach (range(1, 12) as $i) {
            $this->metodoPago('metodo_'.$i, 'Método '.$i);
            TipoVehiculo::factory()->create(['nombre' => 'Tipo '.$i, 'precio' => 20]);
        }

        $this->get(route('metodos-pago.index', ['activo' => '1', 'page' => 2]))
            ->assertOk()
            ->assertViewHas('metodosPago', fn ($m) => $m->perPage() === 10 && $m->currentPage() === 2)
            ->assertSee('activo=1', false);

        $this->get(route('tipos-vehiculo.index', ['precio_min' => 10, 'page' => 2]))
            ->assertOk()
            ->assertViewHas('tiposVehiculo', fn ($t) => $t->perPage() === 10 && $t->currentPage() === 2)
            ->assertSee('precio_min=10', false);
    }

    public function test_busquedas_ajax_requieren_permiso(): void
    {
        $sinPermiso = User::factory()->create();
        $this->actingAs($sinPermiso);

        foreach ([
            'roles.buscar',
            'metodos-pago.buscar',
            'tipos-vehiculo.buscar',
            'categorias.buscar',
            'marcas.buscar',
        ] as $ruta) {
            $this->getJson(route($ruta))->assertForbidden();
        }
    }
}
