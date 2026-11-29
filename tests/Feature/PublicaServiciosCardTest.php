<?php

namespace Tests\Feature;

use App\Models\Servicio;
use Tests\TestCase;

/**
 * La tarjeta pública de servicio solo muestra el degradado/icono placeholder
 * cuando el servicio NO tiene imagen. Con imagen, se muestra la foto y el
 * nombre sigue visible.
 */
class PublicaServiciosCardTest extends TestCase
{
    private function servicio(?string $imagen = null): Servicio
    {
        $servicio = new Servicio([
            'nombre' => 'Lavado demo',
            'descripcion' => 'Servicio de prueba',
            'precio' => 20,
            'icono' => 'sparkles',
        ]);
        $servicio->imagen = $imagen;

        return $servicio;
    }

    public function test_sin_imagen_muestra_el_placeholder_y_el_icono(): void
    {
        $html = view('publica.partials.card-servicio-item', [
            'servicio' => $this->servicio(null),
        ])->render();

        $this->assertStringContainsString('data-servicio-placeholder', $html);
        $this->assertStringNotContainsString('data-servicio-imagen', $html);
        $this->assertStringContainsString('LAVADO DEMO', $html);
    }

    public function test_con_imagen_oculta_el_placeholder_y_muestra_la_foto(): void
    {
        $html = view('publica.partials.card-servicio-item', [
            'servicio' => $this->servicio('https://res.cloudinary.com/demo/image/upload/v1/carwash/servicios/lavado-demo.jpg'),
        ])->render();

        $this->assertStringContainsString('data-servicio-imagen', $html);
        $this->assertStringNotContainsString('data-servicio-placeholder', $html);
        $this->assertStringNotContainsString('bg-brand-cyan-500/10', $html);
        $this->assertStringContainsString('c_scale,w_900,q_auto,f_auto', $html);
        $this->assertStringContainsString('LAVADO DEMO', $html);
    }
}
