<?php

namespace Tests\Feature;

use App\Models\Caja;
use App\Models\EgresoCaja;
use App\Models\MetodoPago;
use App\Models\User;
use App\Models\Venta;
use App\Services\CajaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\Support\Pagos;
use Tests\TestCase;

/**
 * Conciliación de medios de pago digitales.
 *
 * Feature: caja-conciliacion-arqueo-ciego (Requisitos 3 y 6).
 */
class CajaConciliacionTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['acceso-caja', 'gestionar-caja', 'cerrar-caja', 'ver-resumen-caja', 'historial-caja'] as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        foreach ([
            ['codigo' => 'efectivo', 'nombre' => 'Efectivo', 'es_efectivo' => true, 'orden' => 1],
            ['codigo' => 'yape', 'nombre' => 'Yape', 'es_efectivo' => false, 'orden' => 2],
            ['codigo' => 'izipay', 'nombre' => 'Izipay', 'es_efectivo' => false, 'orden' => 3],
        ] as $metodo) {
            MetodoPago::firstOrCreate(
                ['codigo' => $metodo['codigo']],
                [
                    'nombre' => $metodo['nombre'],
                    'activo' => true,
                    'es_efectivo' => $metodo['es_efectivo'],
                    'orden' => $metodo['orden'],
                ]
            );
        }

        $this->admin = User::factory()->create();
        $this->admin->givePermissionTo(['acceso-caja', 'gestionar-caja', 'cerrar-caja', 'ver-resumen-caja', 'historial-caja']);
        $this->actingAs($this->admin);
    }

    private function cajaAbierta(float $inicial = 100): Caja
    {
        return Caja::create([
            'user_id' => $this->admin->id,
            'estado' => 'abierta',
            'monto_inicial' => $inicial,
            'fecha_apertura' => now(),
        ]);
    }

    private function venta(Caja $caja, float $total, string $metodo): Venta
    {
        $venta = Venta::create([
            'correlativo' => 'VTA-'.str_pad((Venta::max('id') ?? 0) + 1, 4, '0', STR_PAD_LEFT),
            'subtotal' => $total,
            'total' => $total,
            'user_id' => $this->admin->id,
            'caja_id' => $caja->id,
        ]);
        Pagos::linea($venta, $metodo, $total);

        return $venta;
    }

    private function metodoId(string $codigo): int
    {
        return (int) MetodoPago::where('codigo', $codigo)->value('id');
    }

    public function test_esperado_por_metodo_solo_digitales(): void
    {
        $caja = $this->cajaAbierta(100);
        $this->venta($caja, 200, 'efectivo');
        $this->venta($caja, 300, 'yape');
        $this->venta($caja, 150, 'izipay');

        // Un egreso en yape no descuenta el efectivo físico.
        EgresoCaja::create([
            'caja_id' => $caja->id,
            'monto' => 50,
            'descripcion' => 'Pago de servicio por Yape',
            'tipo_pago' => 'yape',
            'user_id' => $this->admin->id,
        ]);

        $esperados = app(CajaService::class)->calcularEsperadoPorMetodo($caja);
        $porCodigo = collect($esperados)->mapWithKeys(fn ($fila) => [$fila['codigo'] => $fila['esperado']])->all();

        $this->assertSame(['yape', 'izipay'], array_keys($porCodigo));
        $this->assertEqualsWithDelta(300, $porCodigo['yape'], 0.01);
        $this->assertEqualsWithDelta(150, $porCodigo['izipay'], 0.01);
        $this->assertEqualsWithDelta(300, app(CajaService::class)->calcularEfectivoEsperado($caja), 0.01);
    }

    public function test_estado_no_aplica_sin_medios_digitales(): void
    {
        $caja = $this->cajaAbierta(100);
        $this->venta($caja, 50, 'efectivo');

        $this->post(route('caja.cerrar'), ['efectivo_contado' => 150])
            ->assertRedirect(route('caja.index'));

        $this->assertSame('no_aplica', $caja->fresh()->conciliacion_estado);
    }

    public function test_conciliacion_no_bloquea_y_queda_pendiente(): void
    {
        $caja = $this->cajaAbierta(100);
        $this->venta($caja, 300, 'yape');

        // El efectivo esperado es solo el monto inicial: 100.
        $this->post(route('caja.cerrar'), ['efectivo_contado' => 100])
            ->assertRedirect(route('caja.index'))
            ->assertSessionHas('success');

        $caja->refresh();
        $this->assertSame('cerrada', $caja->estado);
        $this->assertSame('pendiente', $caja->conciliacion_estado);
    }

    public function test_cierre_admin_guarda_conciliacion_completa(): void
    {
        $caja = $this->cajaAbierta(100);
        $this->venta($caja, 300, 'yape');
        $this->venta($caja, 150, 'izipay');

        $this->post(route('caja.cerrar'), [
            'efectivo_contado' => 100,
            'conciliacion' => [
                $this->metodoId('yape') => 290,
                $this->metodoId('izipay') => 150,
            ],
        ])->assertRedirect(route('caja.index'));

        $caja->refresh();
        $this->assertSame('conciliada', $caja->conciliacion_estado);
        $this->assertCount(2, $caja->conciliaciones);

        $yape = $caja->conciliaciones->firstWhere('metodo_pago_id', $this->metodoId('yape'));
        $this->assertEqualsWithDelta(300, (float) $yape->esperado, 0.01);
        $this->assertEqualsWithDelta(290, (float) $yape->confirmado, 0.01);
        $this->assertEqualsWithDelta(-10, (float) $yape->diferencia, 0.01);
    }

    public function test_conciliar_despues_del_cierre_no_toca_arqueo(): void
    {
        $caja = $this->cajaAbierta(100);
        $this->venta($caja, 300, 'yape');

        $this->post(route('caja.cerrar'), ['efectivo_contado' => 100]);
        $caja->refresh();
        $arqueoAntes = [
            'efectivo_esperado' => (float) $caja->efectivo_esperado,
            'efectivo_contado' => (float) $caja->efectivo_contado,
            'diferencia' => (float) $caja->diferencia,
            'fecha_arqueo' => $caja->fecha_arqueo?->toDateTimeString(),
        ];

        $this->post(route('caja.conciliar', $caja), [
            'conciliacion' => [$this->metodoId('yape') => 300],
        ])->assertRedirect(route('caja.detalle', $caja->id));

        $caja->refresh();
        $this->assertSame('conciliada', $caja->conciliacion_estado);
        $this->assertSame($arqueoAntes['efectivo_esperado'], (float) $caja->efectivo_esperado);
        $this->assertSame($arqueoAntes['efectivo_contado'], (float) $caja->efectivo_contado);
        $this->assertSame($arqueoAntes['diferencia'], (float) $caja->diferencia);
        $this->assertSame($arqueoAntes['fecha_arqueo'], $caja->fecha_arqueo?->toDateTimeString());
        $this->assertCount(1, $caja->conciliaciones);
    }

    public function test_conciliacion_conciliada_es_inmutable(): void
    {
        $caja = $this->cajaAbierta(100);
        $this->venta($caja, 300, 'yape');
        $this->post(route('caja.cerrar'), ['efectivo_contado' => 100]);
        $this->post(route('caja.conciliar', $caja), [
            'conciliacion' => [$this->metodoId('yape') => 300],
        ]);

        $this->post(route('caja.conciliar', $caja), [
            'conciliacion' => [$this->metodoId('yape') => 250],
        ])->assertSessionHas('error');

        $this->assertEqualsWithDelta(
            300,
            (float) $caja->fresh()->conciliaciones->first()->confirmado,
            0.01
        );
    }

    public function test_conciliacion_parcial_sigue_pendiente(): void
    {
        $caja = $this->cajaAbierta(100);
        $this->venta($caja, 300, 'yape');
        $this->venta($caja, 150, 'izipay');
        $this->post(route('caja.cerrar'), ['efectivo_contado' => 100]);

        $this->post(route('caja.conciliar', $caja), [
            'conciliacion' => [$this->metodoId('yape') => 300],
        ]);

        $this->assertSame('pendiente', $caja->fresh()->conciliacion_estado);

        $this->post(route('caja.conciliar', $caja), [
            'conciliacion' => [$this->metodoId('izipay') => 150],
        ]);

        $this->assertSame('conciliada', $caja->fresh()->conciliacion_estado);
    }

    public function test_auditoria_de_conciliacion(): void
    {
        $caja = $this->cajaAbierta(100);
        $this->venta($caja, 300, 'yape');
        $this->post(route('caja.cerrar'), ['efectivo_contado' => 100]);
        $this->post(route('caja.conciliar', $caja), [
            'conciliacion' => [$this->metodoId('yape') => 300],
        ]);

        $this->assertDatabaseHas('registros_auditoria', [
            'modulo' => 'caja',
            'accion' => 'conciliar caja',
            'auditable_id' => $caja->id,
            'usuario_id' => $this->admin->id,
        ]);
    }

    public function test_conciliar_exige_caja_cerrada(): void
    {
        $caja = $this->cajaAbierta(100);
        $this->venta($caja, 300, 'yape');

        $this->post(route('caja.conciliar', $caja), [
            'conciliacion' => [$this->metodoId('yape') => 300],
        ])->assertSessionHas('error');

        $this->assertDatabaseCount('caja_conciliaciones', 0);
    }
}
