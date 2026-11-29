<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Marca;
use App\Models\Producto;
use App\Models\Sitio\SitioPagina;
use App\Models\User;
use App\Services\Sitio\SitioDefaults;
use App\Services\Sitio\SitioWebService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PublicaProductosTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $permission = Permission::firstOrCreate(['name' => 'acceso-contenido-web', 'guard_name' => 'web']);
        $role = Role::firstOrCreate(['name' => 'Administrador', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);

        $this->admin = User::factory()->create();
        $this->admin->assignRole($role);
    }

    /**
     * La página pública de productos responde HTTP 200 en GET /nuestros-productos.
     */
    public function test_productos_returns_http_200(): void
    {
        $this->get('/nuestros-productos')->assertStatus(200);
    }

    /**
     * La vista muestra el título/intro del panel (defaults) y el breadcrumb.
     */
    public function test_productos_renders_heading_and_breadcrumb(): void
    {
        $response = $this->get('/nuestros-productos');

        $response->assertSee('Inicio');
        $response->assertSee('Productos');
        $response->assertSee('¿Qué producto buscas para tu auto?');
    }

    /**
     * El mosaico renderiza categorías reales con productos activos y su CTA.
     */
    public function test_productos_renders_category_tiles_from_database(): void
    {
        $categoria = Categoria::create(['nombre' => 'Lavado']);
        Producto::factory()->create(['categoria_id' => $categoria->id, 'activo' => true]);

        $response = $this->get('/nuestros-productos');

        $response->assertSee('LAVADO');
        $response->assertSee('VER MÁS');
        $response->assertSee(route('publica.productos.categoria', ['categoria' => $categoria->slug]), false);
    }

    /**
     * Solo las categorías con al menos un producto activo aparecen en el mosaico.
     */
    public function test_productos_mosaic_ignores_categories_without_active_products(): void
    {
        $conActivos = Categoria::create(['nombre' => 'Lavado']);
        Producto::factory()->create(['categoria_id' => $conActivos->id, 'activo' => true]);

        $soloInactivos = Categoria::create(['nombre' => 'Cerámico']);
        Producto::factory()->create(['categoria_id' => $soloInactivos->id, 'activo' => false]);

        $vacia = Categoria::create(['nombre' => 'Filtros']);

        $response = $this->get('/nuestros-productos');

        $response->assertSee('LAVADO');
        $response->assertDontSee('CERÁMICO');
        $response->assertDontSee('FILTROS');
    }

    /**
     * Sin categorías con productos activos se muestra el estado vacío del mosaico.
     */
    public function test_productos_shows_empty_mosaic_state(): void
    {
        $this->get('/nuestros-productos')
            ->assertSee('Aún no tenemos categorías con productos disponibles.');
    }

    /**
     * El toggle del panel oculta el mosaico de categorías.
     */
    public function test_productos_mosaic_hidden_when_toggle_off(): void
    {
        $categoria = Categoria::create(['nombre' => 'Lavado']);
        Producto::factory()->create(['categoria_id' => $categoria->id, 'activo' => true]);

        $documento = SitioDefaults::pagina('productos');
        $documento['mosaico']['visible'] = false;

        SitioPagina::create([
            'slug' => 'productos',
            'nombre' => 'Productos',
            'publicado' => $documento,
            'borrador' => $documento,
            'version' => 1,
            'publicado_en' => now(),
        ]);

        app(SitioWebService::class)->olvidarCache('productos', 1);

        $response = $this->get('/nuestros-productos');

        $response->assertStatus(200);
        $response->assertDontSee('LAVADO');
        $response->assertDontSee('VER MÁS');
    }

    /**
     * El enlace "Productos" de la navegación apunta a la ruta pública /nuestros-productos.
     */
    public function test_nav_productos_links_to_public_route(): void
    {
        $this->get('/')->assertSee(route('publica.productos'), false);
    }

    /**
     * La vista filtrada responde HTTP 200 y muestra solo los productos
     * activos de la categoría (excluye inactivos y de otras categorías).
     */
    public function test_categoria_filtered_listing_returns_only_its_active_products(): void
    {
        $categoria = Categoria::create(['nombre' => 'Filtros']);
        $otra = Categoria::create(['nombre' => 'Aceites']);

        $visible = Producto::factory()->create([
            'categoria_id' => $categoria->id,
            'activo' => true,
            'nombre' => 'Filtro de aceite premium',
        ]);
        Producto::factory()->create([
            'categoria_id' => $categoria->id,
            'activo' => false,
            'nombre' => 'Filtro sin vigencia',
        ]);
        $foraneo = Producto::factory()->create([
            'categoria_id' => $otra->id,
            'activo' => true,
            'nombre' => 'Aceite 5W30',
        ]);

        $response = $this->get('/nuestros-productos/filtros');

        $response->assertStatus(200);
        $response->assertSee('FILTROS');
        $response->assertSee(mayusculas($visible->nombre));
        $response->assertSeeInOrder(['1', 'producto', '—', 'mostrando', '1'], false);
        $response->assertDontSee('Filtro sin vigencia');
        $response->assertDontSee($foraneo->nombre);
    }

    /**
     * La vista filtrada marca "Agotado" a los productos sin stock.
     */
    public function test_categoria_filtered_listing_marks_agotado_when_no_stock(): void
    {
        $categoria = Categoria::create(['nombre' => 'Frenos']);

        Producto::factory()->create([
            'categoria_id' => $categoria->id,
            'activo' => true,
            'stock' => 0,
            'nombre' => 'Pastillas de freno',
        ]);

        $response = $this->get('/nuestros-productos/frenos');

        $response->assertStatus(200);
        $response->assertSee('Agotado');
        $response->assertSee('Sin stock disponible');
    }

    /**
     * La sección "Te recomendamos" de la home muestra hasta 6 productos en
     * cards pequeñas con la misma información (marca, nombre, precio, stock)
     * y cada una enlaza al detalle público de su producto.
     */
    public function test_inicio_renders_six_product_cards_enlazando_al_detalle(): void
    {
        $categoria = Categoria::create(['nombre' => 'Lubricantes']);

        foreach (range(1, 6) as $i) {
            Producto::factory()->create([
                'categoria_id' => $categoria->id,
                'activo' => true,
                'stock' => 5,
                'precio_venta' => $i * 10,
                'nombre' => "Producto destacado {$i}",
            ]);
        }

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Te recomendamos');

        $productos = $categoria->productos()->get();
        $this->assertCount(6, $productos);

        foreach ($productos as $producto) {
            $response->assertSee(mayusculas($producto->nombre));
            $response->assertSee('S/ '.number_format((float) $producto->precio_venta, 2, '.', ''));
            $response->assertSee('Disponible');
            $response->assertSee('VER DETALLE');
            $response->assertSee(
                route('publica.productos.detalle', ['categoria' => $categoria, 'producto' => $producto]),
                false
            );
        }
    }

    /**
     * Un slug de categoría inexistente responde HTTP 404.
     */
    public function test_categoria_filtered_listing_returns_404_for_unknown_slug(): void
    {
        $this->get('/nuestros-productos/categoria-que-no-existe')->assertStatus(404);
    }

    /**
     * El dropdown del navbar solo lista categorías con al menos un
     * producto activo (deja fuera las que solo tienen inactivos o vacías).
     */
    public function test_nav_dropdown_lists_only_categories_with_active_products(): void
    {
        $conProductos = Categoria::create(['nombre' => 'Filtros']);
        Producto::factory()->create(['categoria_id' => $conProductos->id, 'activo' => true]);

        $soloInactivos = Categoria::create(['nombre' => 'Suspensión']);
        Producto::factory()->create(['categoria_id' => $soloInactivos->id, 'activo' => false]);

        $vacia = Categoria::create(['nombre' => 'Correas y Cadenas']);

        $response = $this->get('/');

        $response->assertSee('Todos los productos', false);
        $response->assertSee(route('publica.productos.categoria', 'filtros'), false);
        $response->assertDontSee(route('publica.productos.categoria', 'suspension'), false);
        $response->assertDontSee(route('publica.productos.categoria', 'correas-y-cadenas'), false);
    }

    /**
     * `?marca={id}` muestra el listado de productos de esa marca en todas las
     * categorías, solo activos y sin los de otras marcas.
     */
    public function test_listado_filtrado_por_marca_muestra_solo_sus_productos(): void
    {
        $marca = Marca::create(['nombre' => 'Carpro']);
        $otra = Marca::create(['nombre' => 'Wurth']);
        $categoria = Categoria::create(['nombre' => 'Lavado']);

        $propio = Producto::factory()->create([
            'categoria_id' => $categoria->id,
            'marca_id' => $marca->id,
            'activo' => true,
            'stock' => 4,
            'nombre' => 'Shampoo Carpro',
        ]);

        Producto::factory()->create([
            'categoria_id' => $categoria->id,
            'marca_id' => $otra->id,
            'activo' => true,
            'nombre' => 'Cera Wurth',
        ]);

        Producto::factory()->create([
            'categoria_id' => $categoria->id,
            'marca_id' => $marca->id,
            'activo' => false,
            'nombre' => 'Producto inactivo Carpro',
        ]);

        $response = $this->get('/nuestros-productos?marca='.$marca->id);

        $response->assertOk()
            ->assertSee('PRODUCTOS CARPRO')
            ->assertSee(mayusculas($propio->nombre))
            ->assertSeeInOrder(['1', 'producto', '—', 'mostrando', '1'], false)
            ->assertDontSee('Cera Wurth')
            ->assertDontSee('Producto inactivo Carpro');
    }

    /**
     * Una marca sin productos activos muestra su estado vacío.
     */
    public function test_listado_por_marca_sin_productos_muestra_estado_vacio(): void
    {
        $marca = Marca::create(['nombre' => 'Marca Vacía']);

        $this->get('/nuestros-productos?marca='.$marca->id)
            ->assertOk()
            ->assertSee('Aún no hay productos de Marca Vacía disponibles')
            ->assertSee('Ver todas las categorías');
    }
}
