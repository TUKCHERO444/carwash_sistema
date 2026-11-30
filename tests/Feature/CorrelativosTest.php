<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Venta;
use App\Services\CorrelativoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * La tabla `secuencias` debe emitir correlativos únicos y continuar desde
 * documentos creados directamente (seeders, importaciones o pruebas).
 */
class CorrelativosTest extends TestCase
{
    use RefreshDatabase;

    public function test_genera_correlativos_secuenciales_y_unicos(): void
    {
        $servicio = app(CorrelativoService::class);

        $a = $servicio->siguiente('VTA');
        $b = $servicio->siguiente('VTA');

        $this->assertSame('VTA-0001', $a);
        $this->assertSame('VTA-0002', $b);
        $this->assertNotSame($a, $b);
    }

    public function test_continua_desde_un_documento_creado_directamente(): void
    {
        $user = User::factory()->create();

        Venta::create([
            'correlativo' => 'VTA-0001',
            'subtotal' => 0,
            'total' => 0,
            'user_id' => $user->id,
        ]);

        $siguiente = app(CorrelativoService::class)->siguiente('VTA');

        $this->assertSame('VTA-0002', $siguiente);
    }

    public function test_no_repite_correlativos_en_ventas_sucesivas(): void
    {
        $servicio = app(CorrelativoService::class);

        $correlativos = [
            $servicio->siguiente('VTA'),
            $servicio->siguiente('VTA'),
            $servicio->siguiente('VTA'),
        ];

        $this->assertCount(3, array_unique($correlativos));
    }
}
