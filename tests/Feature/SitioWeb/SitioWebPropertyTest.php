<?php

namespace Tests\Feature\SitioWeb;

use App\Models\Sitio\SitioPagina;
use App\Models\User;
use App\Services\Sitio\PublicadorService;
use App\Services\Sitio\SanitizadorContenido;
use App\Services\Sitio\SitioBorradorService;
use App\Services\Sitio\SitioDefaults;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Feature: sitio-web-editor.
 *
 * Propiedades del documento: publicación atómica, orden sin pérdidas y
 * sanitización de contenido enriquecido.
 */
class SitioWebPropertyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
        $this->actingAs(User::factory()->create());
    }

    /**
     * Feature: sitio-web-editor, Property 1: publicar copia exactamente el
     * borrador validado y sube la versión.
     */
    public function test_publicar_es_atomico_para_cualquier_documento(): void
    {
        $borrador = app(SitioBorradorService::class);
        $publicador = app(PublicadorService::class);

        for ($i = 0; $i < 100; $i++) {
            $pagina = SitioPagina::create([
                'slug' => 'inicio',
                'nombre' => 'Inicio',
            ]);

            $documento = SitioDefaults::pagina('inicio');
            $documento['bloques']['hero']['datos']['titulo'] = 'Título '.$i;
            $documento['bloques']['marcas']['visible'] = $i % 2 === 0;

            $borrador->guardar($pagina, $documento);
            $publicador->publicar($pagina);

            $pagina->refresh();
            $this->assertSame($pagina->borrador, $pagina->publicado);
            $this->assertSame('Título '.$i, $pagina->publicado['bloques']['hero']['datos']['titulo']);
            $this->assertSame(1, $pagina->version);

            $pagina->delete();
        }
    }

    /**
     * Feature: sitio-web-editor, Property 2: el orden de bloques nunca pierde
     * ni duplica claves, sin importar la entrada.
     */
    public function test_el_orden_siempre_conserva_todas_las_claves(): void
    {
        $borrador = app(SitioBorradorService::class);
        $claves = array_keys(SitioDefaults::pagina('inicio')['bloques']);

        for ($i = 0; $i < 100; $i++) {
            $documento = SitioDefaults::pagina('inicio');
            $orden = $claves;

            shuffle($orden);

            if ($i % 3 === 0) {
                $orden[] = $orden[0];
            }
            if ($i % 4 === 0) {
                array_pop($orden);
            }

            $documento['orden'] = $orden;
            $limpio = $borrador->limpiarDocumento('inicio', $documento);

            $this->assertCount(count($claves), $limpio['orden']);
            $this->assertSame([], array_diff($claves, $limpio['orden']));
            $this->assertSame([], array_diff($limpio['orden'], $claves));
            $this->assertSame(count($limpio['orden']), count(array_unique($limpio['orden'])));
        }
    }

    /**
     * Feature: sitio-web-editor, Property 3: el HTML permitido nunca deja
     * vectores de script, manejadores inline ni URLs javascript:.
     */
    public function test_la_sanitizacion_elimina_vectores_de_cualquier_entrada(): void
    {
        $sanitizador = app(SanitizadorContenido::class);

        $payloads = [
            '<script>alert(1)</script><p>ok</p>',
            '<img src=x onerror="alert(1)">',
            '<a href="javascript:alert(1)">x</a>',
            '<p onclick="alert(1)" style="color:red">texto</p>',
            '<iframe src="https://evil.test"></iframe><strong>hola</strong>',
            '<a href="https://ok.test">válido</a>',
            '<svg onload=alert(1)></svg>',
        ];

        for ($i = 0; $i < 100; $i++) {
            $entrada = $payloads[$i % count($payloads)];
            $salida = $sanitizador->html($entrada);

            $minusculas = mb_strtolower($salida);
            $this->assertStringNotContainsString('<script', $minusculas);
            $this->assertStringNotContainsString('<iframe', $minusculas);
            $this->assertStringNotContainsString('<svg', $minusculas);
            $this->assertStringNotContainsString('javascript:', $minusculas);
            $this->assertDoesNotMatchRegularExpression('/\son[a-z]+\s*=/i', $salida);
        }
    }
}
