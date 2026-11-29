<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/**
 * Formulario público "Cuéntanos sobre tu auto": valida los datos y redirige a
 * WhatsApp con el mensaje redactado. El número se configura por entorno.
 */
class CotizaWhatsappTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // El throttle de la ruta es de producción; aquí se prueban validación
        // y construcción del enlace, no el límite de peticiones.
        $this->withoutMiddleware(ThrottleRequests::class);

        RateLimiter::clear($this->claveLimite());
    }

    private function claveLimite(): string
    {
        return 'cotiza-whatsapp:'.sha1('127.0.0.1');
    }

    private function datosValidos(): array
    {
        return [
            'nombre' => 'Juan Pérez',
            'celular' => '987654321',
            'mensaje' => "Busco lavado completo\npara una SUV.",
        ];
    }

    public function test_el_formulario_valido_redirige_a_whatsapp_con_el_mensaje(): void
    {
        config(['carwash.whatsapp_cotizacion' => '51999888777']);

        $response = $this->post(route('publica.cotiza.store'), $this->datosValidos());

        $response->assertRedirect();

        $url = (string) $response->headers->get('Location');

        $this->assertStringStartsWith('https://wa.me/51999888777?text=', $url);

        $texto = urldecode(substr($url, strpos($url, 'text=') + 5));

        $this->assertStringContainsString('Juan Pérez', $texto);
        $this->assertStringContainsString('987654321', $texto);
        $this->assertStringContainsString("Busco lavado completo\npara una SUV.", $texto);
        $this->assertStringContainsString('Nueva solicitud de cotización', $texto);
        $this->assertStringNotContainsString('Email:', $texto);
    }

    public function test_usa_el_numero_principal_si_el_de_cotizacion_esta_vacio(): void
    {
        config([
            'carwash.whatsapp_cotizacion' => '',
            'carwash.telefono_whatsapp' => '51911112222',
        ]);

        $response = $this->post(route('publica.cotiza.store'), $this->datosValidos());

        $this->assertStringStartsWith(
            'https://wa.me/51911112222?text=',
            (string) $response->headers->get('Location')
        );
    }

    public function test_normaliza_el_numero_eliminando_espacios_y_signos(): void
    {
        config(['carwash.whatsapp_cotizacion' => '+51 999 888 777']);

        $response = $this->post(route('publica.cotiza.store'), $this->datosValidos());

        $this->assertStringStartsWith(
            'https://wa.me/51999888777?text=',
            (string) $response->headers->get('Location')
        );
    }

    public function test_valida_los_campos_obligatorios(): void
    {
        $response = $this->post(route('publica.cotiza.store'), [
            'nombre' => '',
            'celular' => '',
            'mensaje' => '',
        ]);

        $response->assertSessionHasErrors(['nombre', 'celular', 'mensaje']);
        $response->assertRedirect();
    }

    public function test_el_email_no_es_obligatorio_ni_aparece_en_el_mensaje(): void
    {
        config(['carwash.whatsapp_cotizacion' => '51999888777']);

        $response = $this->post(route('publica.cotiza.store'), [
            'nombre' => 'Juan Pérez',
            'celular' => '987654321',
            'mensaje' => 'Consulta de prueba.',
        ]);

        $response->assertSessionHasNoErrors();

        $url = (string) $response->headers->get('Location');
        $texto = urldecode(substr($url, strpos($url, 'text=') + 5));

        $this->assertStringNotContainsString('Email:', $texto);
        $this->assertStringContainsString('Juan Pérez', $texto);
    }

    public function test_sin_numero_configurado_vuelve_con_un_error_y_no_redirige_a_whatsapp(): void
    {
        config([
            'carwash.whatsapp_cotizacion' => '',
            'carwash.telefono_whatsapp' => '',
        ]);

        $response = $this->post(route('publica.cotiza.store'), $this->datosValidos());

        $response->assertSessionHas('error');
        $response->assertRedirect();

        $this->assertStringNotContainsString('wa.me', (string) $response->headers->get('Location'));
    }

    public function test_solo_permite_un_envio_cada_doce_horas(): void
    {
        config(['carwash.whatsapp_cotizacion' => '51999888777']);

        $primero = $this->post(route('publica.cotiza.store'), $this->datosValidos());
        $this->assertStringStartsWith('https://wa.me/', (string) $primero->headers->get('Location'));

        $segundo = $this->post(route('publica.cotiza.store'), $this->datosValidos());

        $segundo->assertRedirect();
        $segundo->assertSessionHas('error');
        $this->assertStringNotContainsString('wa.me', (string) $segundo->headers->get('Location'));

        $restante = RateLimiter::availableIn($this->claveLimite());
        $this->assertGreaterThan(11 * 3600, $restante);
        $this->assertLessThanOrEqual(12 * 3600, $restante);
    }

    public function test_los_intentos_invalidos_no_consumen_el_limite(): void
    {
        config(['carwash.whatsapp_cotizacion' => '51999888777']);

        $this->post(route('publica.cotiza.store'), [
            'nombre' => '',
            'celular' => '',
            'mensaje' => '',
        ])->assertSessionHasErrors();

        $valido = $this->post(route('publica.cotiza.store'), $this->datosValidos());

        $this->assertStringStartsWith('https://wa.me/', (string) $valido->headers->get('Location'));
    }

    public function test_el_limite_respeta_la_configuracion_de_horas(): void
    {
        config([
            'carwash.whatsapp_cotizacion' => '51999888777',
            'carwash.cotiza_limite_horas' => 1,
        ]);

        $this->post(route('publica.cotiza.store'), $this->datosValidos());

        $restante = RateLimiter::availableIn($this->claveLimite());

        $this->assertGreaterThan(55 * 60, $restante);
        $this->assertLessThanOrEqual(3600, $restante);
    }

    public function test_la_pagina_de_cotizacion_apunta_al_endpoint_del_formulario(): void
    {
        $this->get(route('publica.cotiza'))
            ->assertOk()
            ->assertSee('action="'.route('publica.cotiza.store').'"', false)
            ->assertSee('Enviar por WhatsApp');
    }
}
