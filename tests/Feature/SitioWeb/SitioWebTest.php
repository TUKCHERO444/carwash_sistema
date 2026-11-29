<?php

namespace Tests\Feature\SitioWeb;

use App\Models\Categoria;
use App\Models\Marca;
use App\Models\Sitio\EquipoWeb;
use App\Models\Sitio\SitioAjuste;
use App\Models\Sitio\SitioPagina;
use App\Models\Sitio\SitioVersion;
use App\Models\Trabajador;
use App\Models\User;
use App\Services\Sitio\SitioDefaults;
use Cloudinary\Api\ApiResponse;
use CloudinaryLabs\CloudinaryLaravel\Facades\Cloudinary;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class SitioWebTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);

        $this->admin = User::factory()->create();
        $this->admin->givePermissionTo([
            'ver-sitio-web',
            'editar-sitio-web',
            'publicar-sitio-web',
        ]);
    }

    public function test_dashboard_requiere_permiso(): void
    {
        $sinPermiso = User::factory()->create();

        $this->actingAs($sinPermiso)
            ->get(route('sitio-web.index'))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error');

        $this->actingAs($this->admin)->get(route('sitio-web.index'))->assertOk();
    }

    public function test_editor_guarda_borrador_sin_publicar_y_luego_publica(): void
    {
        $documento = SitioDefaults::pagina('inicio');
        $documento['bloques']['hero']['datos']['titulo'] = 'Título de borrador';

        $this->actingAs($this->admin)
            ->get(route('sitio-web.pagina.edit', 'inicio'))
            ->assertOk()
            ->assertSee('Portada')
            ->assertSee('Vista previa');

        $this->actingAs($this->admin)
            ->patchJson(route('sitio-web.borrador', 'inicio'), ['documento' => $documento])
            ->assertOk()
            ->assertJson(['ok' => true]);

        // La web pública sigue mostrando la versión publicada (defaults).
        $this->get('/')->assertDontSee('Título de borrador');

        $this->actingAs($this->admin)
            ->post(route('sitio-web.publicar', 'inicio'))
            ->assertRedirect(route('sitio-web.pagina.edit', 'inicio'));

        $this->get('/')->assertSee('Título de borrador');
    }

    public function test_la_vista_previa_muestra_el_borrador(): void
    {
        $documento = SitioDefaults::pagina('inicio');
        $documento['bloques']['hero']['datos']['titulo'] = 'Solo en borrador';

        $this->actingAs($this->admin)->patchJson(route('sitio-web.borrador', 'inicio'), [
            'documento' => $documento,
        ])->assertOk();

        $url = URL::temporarySignedRoute('sitio-web.preview', now()->addHour(), ['pagina' => 'inicio']);

        $this->actingAs($this->admin)
            ->get($url)
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('Solo en borrador');

        $this->get('/')->assertDontSee('Solo en borrador');
    }

    public function test_publicar_crea_versiones_y_es_atomico(): void
    {
        $documento = SitioDefaults::pagina('inicio');
        $documento['bloques']['hero']['datos']['titulo'] = 'Primera publicación';

        $this->actingAs($this->admin)->patchJson(route('sitio-web.borrador', 'inicio'), ['documento' => $documento]);
        $this->actingAs($this->admin)->post(route('sitio-web.publicar', 'inicio'));

        $pagina = SitioPagina::where('slug', 'inicio')->firstOrFail();
        $this->assertSame(1, $pagina->version);
        $this->assertSame('Primera publicación', $pagina->publicado['bloques']['hero']['datos']['titulo']);
        $this->assertSame(1, SitioVersion::where('sitio_pagina_id', $pagina->id)->count());

        $this->actingAs($this->admin)->post(route('sitio-web.publicar', 'inicio'));
        $this->assertSame(2, $pagina->fresh()->version);
        $this->assertSame(2, SitioVersion::where('sitio_pagina_id', $pagina->id)->count());
    }

    public function test_el_borrador_solo_acepta_bloques_y_campos_conocidos(): void
    {
        $documento = SitioDefaults::pagina('inicio');
        $documento['bloques']['inventado'] = ['tipo' => 'inventado', 'datos' => ['x' => 'y']];
        $documento['bloques']['hero']['datos']['titulo'] = str_repeat('a', 200);

        $this->actingAs($this->admin)
            ->patchJson(route('sitio-web.borrador', 'inicio'), ['documento' => $documento])
            ->assertOk();

        $pagina = SitioPagina::where('slug', 'inicio')->firstOrFail();
        $this->assertArrayNotHasKey('inventado', $pagina->borrador['bloques']);
        $this->assertLessThanOrEqual(60, mb_strlen($pagina->borrador['bloques']['hero']['datos']['titulo']));
    }

    public function test_los_datos_de_contacto_se_aplican_en_toda_la_web(): void
    {
        $contacto = SitioDefaults::ajustes()['contacto'];
        $contacto['whatsapp'] = '51999888777';
        $contacto['telefono'] = '999 888 777';

        $this->actingAs($this->admin)->post(route('sitio-web.ajustes.guardar', 'contacto'), [
            'datos' => $contacto,
            'accion' => 'publicar',
        ])->assertRedirect();

        $this->get('/')->assertSee('51999888777', false);
        $this->get('/nuestros-servicios')->assertSee('51999888777', false);
    }

    public function test_vitrina_actualiza_visibilidad_y_orden(): void
    {
        $categoria = Categoria::create(['nombre' => 'Cerámicos']);
        $marca = Marca::create(['nombre' => 'Marca demo']);

        $this->actingAs($this->admin)
            ->postJson(route('sitio-web.vitrina.categoria', $categoria), ['visible_web' => false])
            ->assertOk();

        $this->assertFalse($categoria->fresh()->visible_web);

        $this->actingAs($this->admin)
            ->postJson(route('sitio-web.vitrina.marca', $marca), ['visible_web' => true, 'orden' => 5])
            ->assertOk();

        $this->assertTrue($marca->fresh()->visible_web);
        $this->assertSame(5, $marca->fresh()->orden);
    }

    public function test_equipo_web_crud(): void
    {
        $this->actingAs($this->admin)->post(route('sitio-web.equipo.store'), [
            'nombre' => 'Ana Torres',
            'rol' => 'Detallista',
            'detalle' => 'Acabados de interior.',
            'icono' => 'sparkles',
            'visible' => '1',
        ])->assertRedirect();

        $persona = EquipoWeb::where('nombre', 'Ana Torres')->firstOrFail();
        $this->assertSame('Detallista', $persona->rol);

        $this->actingAs($this->admin)->patch(route('sitio-web.equipo.update', $persona), [
            'nombre' => 'Ana Torres',
            'rol' => 'Pulidora',
            'icono' => 'star',
            'visible' => '1',
        ])->assertRedirect();

        $this->assertSame('Pulidora', $persona->fresh()->rol);

        $this->actingAs($this->admin)->delete(route('sitio-web.equipo.destroy', $persona))->assertRedirect();
        $this->assertDatabaseMissing('equipo_web', ['id' => $persona->id]);
    }

    public function test_equipo_conserva_el_alta_tras_un_error_de_validacion(): void
    {
        $response = $this->actingAs($this->admin)
            ->from(route('sitio-web.equipo'))
            ->post(route('sitio-web.equipo.store'), [
                'form_key' => 'equipo-nuevo',
                'nombre' => 'Pedro Nuevo',
                'detalle' => 'Detalle que no debe perderse.',
                // Falta `rol`, obligatorio.
            ]);

        $response->assertSessionHasErrors('rol')
            ->assertSessionHasInput('form_key', 'equipo-nuevo')
            ->assertSessionHasInput('nombre', 'Pedro Nuevo')
            ->assertSessionHasInput('detalle', 'Detalle que no debe perderse.');
    }

    public function test_la_vista_de_equipo_repuebla_el_alta_y_reabre_la_edicion_con_old(): void
    {
        $persona = EquipoWeb::create([
            'nombre' => 'Ana Original',
            'rol' => 'Rol original',
            'visible' => true,
            'orden' => 0,
        ]);

        $this->actingAs($this->admin)
            ->withSession(['_old_input' => [
                'form_key' => 'equipo-'.$persona->id,
                'nombre' => 'Ana Editada',
                'rol' => 'Rol editado',
            ]])
            ->get(route('sitio-web.equipo'))
            ->assertOk()
            ->assertSee('value="Ana Editada"', false)
            ->assertSee('value="Rol editado"', false)
            ->assertSee('<details class="mt-3" open>', false);

        $this->actingAs($this->admin)
            ->withSession(['_old_input' => [
                'form_key' => 'equipo-nuevo',
                'nombre' => 'Pedro Nuevo',
                'rol' => 'Lavador',
            ]])
            ->get(route('sitio-web.equipo'))
            ->assertOk()
            ->assertSee('value="Pedro Nuevo"', false)
            ->assertSee('value="Lavador"', false);
    }

    public function test_equipo_jala_trabajador_activo_con_su_foto(): void
    {
        $trabajador = Trabajador::factory()->create([
            'nombre' => 'Lucía',
            'apellido_paterno' => 'Ramos',
            'apellido_materno' => 'Díaz',
            'foto' => 'https://res.cloudinary.com/demo/image/upload/v1/lucia.jpg',
            'estado' => true,
        ]);

        $this->actingAs($this->admin)->post(route('sitio-web.equipo.store'), [
            'trabajador_id' => $trabajador->id,
            'nombre' => 'Lucía Ramos Díaz',
            'rol' => 'Lavadora',
            'icono' => 'agua',
            'visible' => '1',
        ])->assertRedirect();

        $persona = EquipoWeb::where('trabajador_id', $trabajador->id)->firstOrFail();

        $this->assertSame('Lucía Ramos Díaz', $persona->nombre);
        $this->assertSame($trabajador->foto_url, $persona->foto);
    }

    public function test_equipo_rechaza_trabajador_inactivo_o_duplicado(): void
    {
        $inactivo = Trabajador::factory()->create(['estado' => false]);

        $this->actingAs($this->admin)->post(route('sitio-web.equipo.store'), [
            'trabajador_id' => $inactivo->id,
            'nombre' => 'Persona inactiva',
            'rol' => 'Lavador',
        ])->assertSessionHasErrors('trabajador_id');

        $activo = Trabajador::factory()->create(['estado' => true]);
        EquipoWeb::create([
            'trabajador_id' => $activo->id,
            'nombre' => 'Persona activa',
            'rol' => 'Lavador',
            'visible' => true,
            'orden' => 0,
        ]);

        $this->actingAs($this->admin)->post(route('sitio-web.equipo.store'), [
            'trabajador_id' => $activo->id,
            'nombre' => 'Persona activa otra vez',
            'rol' => 'Lavador',
        ])->assertSessionHasErrors('trabajador_id');
    }

    public function test_la_pantalla_de_equipo_lista_solo_trabajadores_activos_disponibles(): void
    {
        $activo = Trabajador::factory()->create([
            'nombre' => 'Trabajador',
            'apellido_paterno' => 'Disponible',
            'apellido_materno' => 'Web',
            'estado' => true,
        ]);
        $inactivo = Trabajador::factory()->create([
            'nombre' => 'Trabajador',
            'apellido_paterno' => 'Inactivo',
            'apellido_materno' => 'Web',
            'estado' => false,
        ]);

        $this->actingAs($this->admin)->get(route('sitio-web.equipo'))
            ->assertOk()
            ->assertSee($activo->nombre_completo)
            ->assertDontSee($inactivo->nombre_completo)
            ->assertSee('data-equipo-trabajador', false);
    }

    public function test_identidad_ofrece_vista_previa_y_carga_de_logo_y_favicon(): void
    {
        $this->actingAs($this->admin)->get(route('sitio-web.identidad'))
            ->assertOk()
            ->assertSee('data-ajuste-tipo="logo"', false)
            ->assertSee('data-ajuste-tipo="favicon"', false)
            ->assertSee('data-ajuste-media="logo"', false)
            ->assertSee('data-ajuste-media="favicon"', false)
            ->assertSee('data-ajuste-preview="logo"', false)
            ->assertSee('data-ajuste-preview="favicon"', false)
            ->assertDontSee('id="identidad-favicon"', false);
    }

    public function test_valida_parametros_de_logo_y_favicon(): void
    {
        $logoPequeno = $this->png(50, 20, 'logo.png');

        $this->actingAs($this->admin)
            ->post(route('sitio-web.medios.store'), ['archivo' => $logoPequeno, 'tipo' => 'logo'], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('archivo');

        $faviconNoCuadrado = $this->png(64, 32, 'favicon.png');

        $this->actingAs($this->admin)
            ->post(route('sitio-web.medios.store'), ['archivo' => $faviconNoCuadrado, 'tipo' => 'favicon'], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('archivo');
    }

    public function test_sube_logo_valido_a_cloudinary(): void
    {
        $respuesta = \Mockery::mock(ApiResponse::class);
        $respuesta->shouldReceive('offsetExists')->andReturn(true);
        $respuesta->shouldReceive('offsetGet')->with('secure_url')->andReturn('https://res.cloudinary.com/demo/image/upload/v1/logo.png');
        $respuesta->shouldReceive('offsetGet')->with('public_id')->andReturn('logo');
        $respuesta->shouldReceive('offsetGet')->with('width')->andReturn(200);
        $respuesta->shouldReceive('offsetGet')->with('height')->andReturn(100);
        $respuesta->shouldReceive('offsetGet')->with('format')->andReturn('png');
        $respuesta->shouldReceive('offsetGet')->with('bytes')->andReturn(1200);

        Cloudinary::shouldReceive('uploadApi->upload')
            ->once()
            ->andReturn($respuesta);

        $logo = $this->png(200, 100, 'logo.png');

        $this->actingAs($this->admin)
            ->post(route('sitio-web.medios.store'), ['archivo' => $logo, 'tipo' => 'logo'], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('url', 'https://res.cloudinary.com/demo/image/upload/v1/logo.png');

        $this->assertDatabaseHas('sitio_medios', [
            'url' => 'https://res.cloudinary.com/demo/image/upload/v1/logo.png',
        ]);
    }

    public function test_el_favicon_configurado_se_usa_en_la_web_publica(): void
    {
        $identidad = SitioDefaults::ajustes()['identidad'];
        $identidad['favicon'] = 'https://res.cloudinary.com/demo/image/upload/v1/favicon.png';

        SitioAjuste::updateOrCreate(
            ['clave' => 'identidad'],
            ['valor' => $identidad, 'borrador' => $identidad]
        );

        $this->get('/')
            ->assertOk()
            ->assertSee('href="https://res.cloudinary.com/demo/image/upload/v1/favicon.png"', false);
    }

    public function test_el_editor_no_muestra_la_seccion_seo_por_pagina(): void
    {
        $this->actingAs($this->admin)
            ->get(route('sitio-web.pagina.edit', 'inicio'))
            ->assertOk()
            ->assertDontSee('Cómo se ve en Google')
            ->assertDontSee('Vista previa en Google')
            ->assertDontSee('data-panel-seo', false);
    }

    public function test_legal_limpia_html_peligroso(): void
    {
        $documento = SitioDefaults::pagina('legal-terminos');
        $documento['contenido'] = '<script>alert(1)</script><p onclick="x()">Hola <a href="javascript:alert(1)">enlace</a></p>';

        $this->actingAs($this->admin)->patchJson(route('sitio-web.borrador', 'legal-terminos'), [
            'documento' => $documento,
        ])->assertOk();
        $this->actingAs($this->admin)->post(route('sitio-web.publicar', 'legal-terminos'));

        $respuesta = $this->get('/terminos-y-condiciones');
        $respuesta->assertOk();
        $respuesta->assertDontSee('<script>alert(1)</script>', false);
        $respuesta->assertDontSee('javascript:alert', false);
        $respuesta->assertDontSee('onclick=', false);
        $respuesta->assertSee('Hola', false);
    }

    public function test_seo_se_publica_en_el_head(): void
    {
        $documento = SitioDefaults::pagina('inicio');
        $documento['seo']['titulo'] = 'Título SEO de prueba';
        $documento['seo']['descripcion'] = 'Descripción SEO de prueba';

        $this->actingAs($this->admin)->patchJson(route('sitio-web.borrador', 'inicio'), ['documento' => $documento]);
        $this->actingAs($this->admin)->post(route('sitio-web.publicar', 'inicio'));

        $this->get('/')
            ->assertSee('<title>Título SEO de prueba</title>', false)
            ->assertSee('Descripción SEO de prueba', false)
            ->assertSee('<meta name="robots" content="index">', false);
    }

    public function test_las_pantallas_del_panel_cargan(): void
    {
        $rutas = [
            route('sitio-web.identidad'),
            route('sitio-web.navegacion'),
            route('sitio-web.vitrina'),
            route('sitio-web.equipo'),
            route('sitio-web.historial', 'inicio'),
            route('sitio-web.pagina.edit', 'inicio'),
            route('sitio-web.pagina.edit', 'servicios'),
            route('sitio-web.pagina.edit', 'quienes-somos'),
            route('sitio-web.pagina.edit', 'legal-terminos'),
        ];

        foreach ($rutas as $ruta) {
            $this->actingAs($this->admin)->get($ruta)->assertOk();
        }
    }

    public function test_los_ajustes_guardados_como_borrador_no_cambian_la_web(): void
    {
        $contacto = SitioDefaults::ajustes()['contacto'];
        $contacto['whatsapp'] = '51911112222';

        $this->actingAs($this->admin)->post(route('sitio-web.ajustes.guardar', 'contacto'), [
            'datos' => $contacto,
            'accion' => 'borrador',
        ])->assertRedirect();

        // El panel muestra el borrador...
        $this->actingAs($this->admin)
            ->get(route('sitio-web.identidad'))
            ->assertSee('51911112222');

        // ...pero la web sigue con el número publicado.
        $this->get('/')->assertDontSee('51911112222', false);

        $this->actingAs($this->admin)->post(route('sitio-web.ajustes.publicar', 'contacto'));
        $this->get('/')->assertSee('51911112222', false);
    }

    public function test_el_sitemap_incluye_solo_paginas_indexables(): void
    {
        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('<loc>'.route('inicio').'</loc>', false)
            ->assertSee('<loc>'.route('publica.servicios').'</loc>', false);

        $documento = SitioDefaults::pagina('cotiza');
        $documento['seo']['robots'] = 'noindex';
        $this->actingAs($this->admin)->patchJson(route('sitio-web.borrador', 'cotiza'), ['documento' => $documento]);
        $this->actingAs($this->admin)->post(route('sitio-web.publicar', 'cotiza'));

        $this->get('/sitemap.xml')->assertDontSee(route('publica.cotiza'), false);
    }

    public function test_se_puede_cargar_el_texto_legal_base(): void
    {
        $respuesta = $this->actingAs($this->admin)
            ->getJson(route('sitio-web.texto-base', 'legal-terminos'))
            ->assertOk()
            ->assertJsonStructure(['contenido']);

        $contenido = $respuesta->json('contenido');
        $this->assertIsString($contenido);
        $this->assertGreaterThan(100, strlen($contenido));
        $this->assertStringContainsString('{{negocio}}', $contenido);
    }

    public function test_el_bloque_de_video_solo_se_muestra_con_un_enlace_valido(): void
    {
        $documento = SitioDefaults::pagina('inicio');
        $documento['bloques']['video']['datos']['url'] = 'https://youtu.be/gkvow_9Xl6A';

        $this->actingAs($this->admin)->patchJson(route('sitio-web.borrador', 'inicio'), ['documento' => $documento]);
        $this->actingAs($this->admin)->post(route('sitio-web.publicar', 'inicio'));

        $this->get('/')->assertSee('i.ytimg.com/vi/gkvow_9Xl6A', false);

        $documento['bloques']['video']['datos']['url'] = 'https://vimeo.com/123456';
        $this->actingAs($this->admin)->patchJson(route('sitio-web.borrador', 'inicio'), ['documento' => $documento]);
        $this->actingAs($this->admin)->post(route('sitio-web.publicar', 'inicio'));

        $this->get('/')->assertDontSee('i.ytimg.com/vi/', false);
    }

    public function test_los_enlaces_legales_son_fijos_y_no_se_editan(): void
    {
        $this->actingAs($this->admin)
            ->get(route('sitio-web.navegacion'))
            ->assertOk()
            ->assertDontSee('publica.reclamaciones');

        $this->get('/')
            ->assertSee('Libro de reclamaciones')
            ->assertSee('/libro-de-reclamaciones', false);
    }

    public function test_el_pie_ignora_una_columna_legal_manipulada(): void
    {
        SitioAjuste::create([
            'clave' => 'pie',
            'valor' => [
                'frase' => 'Frase',
                'columnas' => [
                    ['titulo' => 'Legal', 'enlaces' => [['etiqueta' => 'Enlace roto', 'destino' => 'ruta', 'valor' => 'no.existe']]],
                ],
            ],
            'borrador' => [
                'frase' => 'Frase',
                'columnas' => [
                    ['titulo' => 'Legal', 'enlaces' => [['etiqueta' => 'Enlace roto', 'destino' => 'ruta', 'valor' => 'no.existe']]],
                ],
            ],
        ]);

        $this->get('/')
            ->assertSee('Libro de reclamaciones')
            ->assertDontSee('Enlace roto');
    }

    public function test_el_editor_de_enlaces_usa_un_selector_de_paginas(): void
    {
        $respuesta = $this->actingAs($this->admin)
            ->get(route('sitio-web.navegacion'))
            ->assertOk()
            ->assertSee('data-enlace-ruta', false)
            ->assertDontSee('publica.reclamaciones');

        $this->assertStringContainsString('Servicios', $respuesta->getContent());
    }

    public function test_un_destino_invalido_se_descarta_al_guardar(): void
    {
        $this->actingAs($this->admin)->post(route('sitio-web.ajustes.guardar', 'pie'), [
            'datos' => [
                'frase' => 'Frase',
                'columnas' => [
                    [
                        'titulo' => 'Navegación',
                        'enlaces' => [
                            ['etiqueta' => 'Enlace roto', 'destino' => 'ruta', 'valor' => 'no.existe'],
                            ['etiqueta' => 'Servicios', 'destino' => 'ruta', 'valor' => 'publica.servicios'],
                        ],
                    ],
                ],
            ],
            'accion' => 'borrador',
        ])->assertRedirect();

        $pie = SitioAjuste::where('clave', 'pie')->firstOrFail();
        $valores = array_column($pie->borrador['columnas'][0]['enlaces'], 'valor');

        $this->assertNotContains('no.existe', $valores);
        $this->assertContains('publica.servicios', $valores);
    }

    public function test_se_preserva_el_submenu_de_productos(): void
    {
        $this->actingAs($this->admin)->post(route('sitio-web.ajustes.guardar', 'navegacion'), [
            'datos' => [
                'mostrar_categorias' => '1',
                'enlaces' => [
                    ['etiqueta' => 'Inicio', 'destino' => 'ruta', 'valor' => 'inicio', 'visible' => '1'],
                    ['etiqueta' => 'Productos', 'destino' => 'ruta', 'valor' => 'publica.productos', 'visible' => '1'],
                ],
            ],
            'accion' => 'borrador',
        ])->assertRedirect();

        $nav = SitioAjuste::where('clave', 'navegacion')->firstOrFail();
        $productos = collect($nav->borrador['enlaces'])->firstWhere('valor', 'publica.productos');

        $this->assertSame('categorias', $productos['submenu'] ?? null);
    }

    public function test_las_ajustes_requieren_permiso_de_edicion(): void
    {
        $soloVer = User::factory()->create();
        $soloVer->givePermissionTo('ver-sitio-web');

        $this->actingAs($soloVer)
            ->post(route('sitio-web.ajustes.guardar', 'contacto'), ['datos' => []])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error');
    }

    /**
     * PNG mínimo con dimensiones reales en el IHDR (sin extensión GD).
     */
    private function png(int $ancho, int $alto, string $nombre = 'imagen.png'): UploadedFile
    {
        $ihdr = pack('NNCCCCC', $ancho, $alto, 8, 2, 0, 0, 0);
        $chunk = 'IHDR'.$ihdr;

        $contenido = "\x89PNG\r\n\x1a\n"
            .pack('N', 13).$chunk.pack('N', crc32($chunk))
            .pack('N', 0).'IEND'.pack('N', crc32('IEND'));

        return UploadedFile::fake()->createWithContent($nombre, $contenido);
    }
}
