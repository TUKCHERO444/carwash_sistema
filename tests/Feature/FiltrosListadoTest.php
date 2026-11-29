<?php

namespace Tests\Feature;

use App\Models\Lavado;
use App\Models\User;
use App\Models\Venta;
use App\Support\FiltrosListado;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Tests\TestCase;

/**
 * Helper compartido por los listados con filtros y búsqueda.
 *
 * Feature: filtros-busqueda-listados
 */
class FiltrosListadoTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
    }

    public function test_cantidad_activos_ignora_q_page_y_vacios(): void
    {
        $request = Request::create('/productos', 'GET', [
            'q' => 'shampoo',
            'page' => 2,
            'categoria_id' => 3,
            'estado' => '',
            'stock' => null,
            'orden' => 'nombre_asc',
        ]);

        $this->assertSame(2, FiltrosListado::cantidadActivos($request));
        $this->assertSame(1, FiltrosListado::cantidadActivos($request, ['orden']));
    }

    public function test_texto_normaliza_espacios_y_limita_la_longitud(): void
    {
        $request = Request::create('/filtros', 'GET', ['q' => '  hola    mundo  ']);
        $this->assertSame('hola mundo', FiltrosListado::texto($request));

        $request = Request::create('/filtros', 'GET', ['q' => str_repeat('á', 100)]);
        $texto = FiltrosListado::texto($request);
        $this->assertSame(80, mb_strlen($texto));

        $request = Request::create('/filtros', 'GET');
        $this->assertSame('', FiltrosListado::texto($request));
    }

    public function test_like_neutraliza_los_comodines_sin_depender_de_escape(): void
    {
        $this->assertSame('%50  x%', FiltrosListado::like('50%_x'));
        $this->assertSame('%normal%', FiltrosListado::like('normal'));
    }

    public function test_rango_fechas_incluye_el_dia_hasta_y_excluye_el_siguiente(): void
    {
        $antes = $this->ventaEn('2026-11-27 23:59:59');
        $inicio = $this->ventaEn('2026-11-28 00:00:00');
        $fin = $this->ventaEn('2026-11-28 23:59:59');
        $despues = $this->ventaEn('2026-11-29 00:00:00');

        $request = Request::create('/filtros', 'GET', [
            'desde' => '2026-11-28',
            'hasta' => '2026-11-28',
        ]);

        $ids = FiltrosListado::rangoFechas(Venta::query(), $request)->pluck('id');

        $this->assertTrue($ids->contains($inicio->id));
        $this->assertTrue($ids->contains($fin->id));
        $this->assertFalse($ids->contains($antes->id));
        $this->assertFalse($ids->contains($despues->id));
    }

    public function test_rango_fechas_admite_solo_desde_o_solo_hasta(): void
    {
        $antes = $this->ventaEn('2026-11-27 12:00:00');
        $dentro = $this->ventaEn('2026-11-28 12:00:00');
        $despues = $this->ventaEn('2026-11-29 12:00:00');

        $soloDesde = Request::create('/filtros', 'GET', ['desde' => '2026-11-28']);
        $idsDesde = FiltrosListado::rangoFechas(Venta::query(), $soloDesde)->pluck('id');
        $this->assertTrue($idsDesde->contains($dentro->id));
        $this->assertTrue($idsDesde->contains($despues->id));
        $this->assertFalse($idsDesde->contains($antes->id));

        $soloHasta = Request::create('/filtros', 'GET', ['hasta' => '2026-11-28']);
        $idsHasta = FiltrosListado::rangoFechas(Venta::query(), $soloHasta)->pluck('id');
        $this->assertTrue($idsHasta->contains($antes->id));
        $this->assertTrue($idsHasta->contains($dentro->id));
        $this->assertFalse($idsHasta->contains($despues->id));
    }

    public function test_rango_fechas_funciona_sobre_una_columna_date(): void
    {
        $dia = Lavado::factory()->create(['fecha' => '2026-11-28']);
        $otro = Lavado::factory()->create(['fecha' => '2026-11-29']);

        $request = Request::create('/filtros', 'GET', [
            'desde' => '2026-11-28',
            'hasta' => '2026-11-28',
        ]);

        $ids = FiltrosListado::rangoFechas(Lavado::query(), $request, 'fecha')->pluck('id');

        $this->assertTrue($ids->contains($dia->id));
        $this->assertFalse($ids->contains($otro->id));
    }

    public function test_sin_filtros_devuelve_todos_los_registros(): void
    {
        $this->ventaEn('2026-11-27 12:00:00');
        $this->ventaEn('2026-11-28 12:00:00');
        $this->ventaEn('2026-11-29 12:00:00');

        $request = Request::create('/filtros', 'GET');

        $this->assertSame(3, FiltrosListado::rangoFechas(Venta::query(), $request)->count());
    }

    public function test_orden_usa_la_whitelist_y_el_default(): void
    {
        $this->ventaConTotal(10);
        $this->ventaConTotal(30);
        $this->ventaConTotal(20);

        $mapa = [
            'total_asc' => fn (Builder $q) => $q->orderBy('total')->orderBy('id'),
            'total_desc' => fn (Builder $q) => $q->orderByDesc('total')->orderByDesc('id'),
        ];

        $desc = FiltrosListado::orden(Venta::query(), 'total_desc', $mapa, 'total_asc')
            ->pluck('total')
            ->map(fn ($valor) => (float) $valor)
            ->all();

        $this->assertSame([30.0, 20.0, 10.0], $desc);

        $default = FiltrosListado::orden(Venta::query(), 'criterio-inventado', $mapa, 'total_asc')
            ->pluck('total')
            ->map(fn ($valor) => (float) $valor)
            ->all();

        $this->assertSame([10.0, 20.0, 30.0], $default);
    }

    public function test_orden_falla_si_el_mapa_no_tiene_default(): void
    {
        $this->expectException(InvalidArgumentException::class);

        FiltrosListado::orden(Venta::query(), null, [], 'total_asc');
    }

    public function test_reglas_rango_solo_exige_gte_cuando_hay_minimo(): void
    {
        $conMinimo = Request::create('/filtros', 'GET', ['total_min' => '100']);
        $reglas = FiltrosListado::reglasRango($conMinimo);
        $this->assertContains('gte:total_min', $reglas['total_max']);

        $sinMinimo = Request::create('/filtros', 'GET', ['total_max' => '300']);
        $reglas = FiltrosListado::reglasRango($sinMinimo);
        $this->assertNotContains('gte:total_min', $reglas['total_max']);
    }

    public function test_partial_filtros_activos_renderiza_chips_y_excluye_page(): void
    {
        $request = Request::create('/productos', 'GET', [
            'estado' => 'activo',
            'categoria_id' => '3',
            'page' => '2',
        ]);

        $this->app->instance('request', $request);

        $html = view('partials.filtros-activos', ['excepto' => ['page']])->render();

        $this->assertStringContainsString('Estado: activo', $html);
        $this->assertStringContainsString('Categoría: 3', $html);
        $this->assertStringContainsString('Limpiar todo', $html);
        $this->assertStringNotContainsString('page:', $html);
    }

    private function ventaEn(string $fecha): Venta
    {
        $momento = CarbonImmutable::parse($fecha);

        $venta = $this->crearVenta(10.0);
        $venta->forceFill([
            'created_at' => $momento,
            'updated_at' => $momento,
        ])->saveQuietly();

        return $venta->refresh();
    }

    private function ventaConTotal(float $total): Venta
    {
        return $this->crearVenta($total);
    }

    private function crearVenta(float $total): Venta
    {
        return Venta::create([
            'correlativo' => 'V'.strtoupper(uniqid()),
            'subtotal' => $total,
            'total' => $total,
            'user_id' => $this->user->id,
        ]);
    }
}
