<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Páginas legales del sitio público y enlaces del footer.
 */
class PublicaLegalTest extends TestCase
{
    use RefreshDatabase;

    public function test_las_tres_paginas_legales_responden_200(): void
    {
        $this->get('/terminos-y-condiciones')->assertOk()->assertSee('TÉRMINOS Y CONDICIONES');
        $this->get('/privacidad-y-cookies')->assertOk()->assertSee('PRIVACIDAD Y COOKIES');
        $this->get('/libro-de-reclamaciones')->assertOk()->assertSee('LIBRO DE RECLAMACIONES');
    }

    public function test_las_paginas_legales_muestran_la_direccion_vigente(): void
    {
        foreach (['/terminos-y-condiciones', '/privacidad-y-cookies', '/libro-de-reclamaciones'] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('Prol. Av. Bolognesi Lote 07');
        }
    }

    public function test_el_footer_enlaza_las_paginas_legales_y_ya_no_muestra_acceso_al_sistema(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee(route('publica.terminos'), false)
            ->assertSee(route('publica.privacidad'), false)
            ->assertSee(route('publica.reclamaciones'), false)
            ->assertSee('Términos y condiciones')
            ->assertSee('Privacidad y cookies')
            ->assertSee('Libro de reclamaciones')
            ->assertDontSee('Acceso al sistema');
    }

    public function test_terminos_explica_la_funcionalidad_y_que_no_hay_pagos_en_linea(): void
    {
        $this->get('/terminos-y-condiciones')
            ->assertOk()
            ->assertSee('no procesa pagos en línea')
            ->assertSee('cotización referencial')
            ->assertSee('No reserva stock')
            ->assertSee('WhatsApp')
            ->assertSee(route('publica.privacidad'), false)
            ->assertSee(route('publica.reclamaciones'), false);
    }

    public function test_privacidad_detalla_datos_cookies_y_terceros(): void
    {
        $cookie = (string) config('session.cookie');

        $this->get('/privacidad-y-cookies')
            ->assertOk()
            ->assertSee('Qué datos capturamos')
            ->assertSee($cookie)
            ->assertSee('XSRF-TOKEN')
            ->assertSee('Google')
            ->assertSee('WhatsApp')
            ->assertSee('No vendemos')
            ->assertSee('Autoridad Nacional de Protección de Datos');
    }

    public function test_reclamaciones_explica_tipos_datos_y_plazo(): void
    {
        $this->get('/libro-de-reclamaciones')
            ->assertOk()
            ->assertSee('Reclamo')
            ->assertSee('Queja')
            ->assertSee('15 días hábiles')
            ->assertSee('DNI')
            ->assertSee('INDECOPI')
            ->assertSee('Enviar por correo')
            ->assertSee('Enviar por WhatsApp');
    }
}
