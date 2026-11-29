<?php

namespace Tests\Feature;

use App\Models\Marca;
use App\Models\Producto;
use App\Models\Servicio;
use App\Models\Trabajador;
use Database\Seeders\CategoriaSeeder;
use Database\Seeders\MarcaSeeder;
use Database\Seeders\ProductoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Los seeders reutilizan las URLs de Cloudinary del manifiesto versionado,
 * sin llamar a Cloudinary ni a Internet. Así `migrate:fresh --seed` deja las
 * fotos asignadas.
 */
class SeederFotosCatalogoTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_seeder_completo_asigna_fotos_a_productos_y_servicios(): void
    {
        $this->seed();

        $this->assertSame(30, Producto::count());
        $this->assertSame(0, Producto::whereNull('foto')->orWhere('foto', '')->count());

        $productos = Producto::all();
        $this->assertTrue(
            $productos->every(fn (Producto $p) => str_starts_with((string) $p->foto, 'https://res.cloudinary.com/')),
            'Toda foto de producto debe ser una URL de Cloudinary.'
        );

        $this->assertSame(15, Servicio::count());
        $this->assertSame(0, Servicio::whereNull('imagen')->orWhere('imagen', '')->count());
        $this->assertTrue(
            Servicio::all()->every(fn (Servicio $s) => str_starts_with((string) $s->imagen, 'https://res.cloudinary.com/')),
            'Toda imagen de servicio debe ser una URL de Cloudinary.'
        );

        $producto = Producto::where('nombre', 'Aceite Motor 5W-30 Sintético')->first();
        $this->assertNotNull($producto);
        $this->assertStringContainsString(
            '/carwash/productos/aceites-y-lubricantes/aceite-motor-5w-30-sintetico',
            (string) $producto->foto
        );

        $this->assertSame(15, Marca::count());
        $this->assertSame(0, Marca::whereNull('foto')->orWhere('foto', '')->count());
        $this->assertTrue(
            Marca::all()->every(fn (Marca $m) => str_starts_with((string) $m->foto, 'https://res.cloudinary.com/')),
            'Todo logo de marca debe ser una URL de Cloudinary.'
        );

        $this->assertSame(10, Trabajador::count());
        $this->assertSame(0, Trabajador::whereNull('foto')->orWhere('foto', '')->count());
        $this->assertTrue(
            Trabajador::all()->every(fn (Trabajador $t) => str_starts_with((string) $t->foto, 'https://res.cloudinary.com/')),
            'Todo retrato de trabajador debe ser una URL de Cloudinary.'
        );
    }

    public function test_resembrar_productos_no_duplica_y_mantiene_la_foto(): void
    {
        $this->seed(CategoriaSeeder::class);
        $this->seed(MarcaSeeder::class);
        $this->seed(ProductoSeeder::class);
        $this->seed(ProductoSeeder::class);

        $this->assertSame(30, Producto::count());
        $this->assertSame(0, Producto::whereNull('foto')->orWhere('foto', '')->count());
    }

    public function test_el_manifiesto_existe_y_tiene_las_mismas_claves_que_los_seeders(): void
    {
        $ruta = database_path('seeders/data/fotos-catalogo.json');
        $this->assertFileExists($ruta);

        $datos = json_decode((string) file_get_contents($ruta), true);

        $this->assertIsArray($datos);
        $this->assertCount(30, $datos['productos'] ?? []);
        $this->assertCount(15, $datos['servicios'] ?? []);
        $this->assertCount(15, $datos['marcas'] ?? []);
        $this->assertCount(10, $datos['trabajadores'] ?? []);
    }
}
