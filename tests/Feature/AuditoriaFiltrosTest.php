<?php

namespace Tests\Feature;

use App\Models\RegistroAuditoria;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Filtros y búsqueda del listado de auditoría.
 *
 * Feature: filtros-busqueda-listados, Requirement 21
 */
class AuditoriaFiltrosTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private User $otroUsuario;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::firstOrCreate(['name' => 'acceso-auditoria', 'guard_name' => 'web']);

        $this->user = User::factory()->create(['name' => 'Auditor Principal']);
        $this->user->givePermissionTo('acceso-auditoria');

        $this->otroUsuario = User::factory()->create(['name' => 'Supervisor']);

        $this->actingAs($this->user);
    }

    private function registro(array $atributos = []): RegistroAuditoria
    {
        return RegistroAuditoria::create(array_merge([
            'modulo' => 'productos',
            'accion' => 'crear',
            'auditable_type' => User::class,
            'auditable_id' => 1,
            'usuario_id' => $this->user->id,
            'fecha_movimiento' => now(),
        ], $atributos));
    }

    public function test_listado_expone_filtro_usuario_y_etiqueta_de_registro(): void
    {
        $this->registro();

        $this->get(route('auditoria.acciones.index'))
            ->assertOk()
            ->assertSee('id="usuario_id"', false)
            ->assertSee('<option value="'.$this->otroUsuario->id.'"', false)
            ->assertSee('id="modulo"', false)
            ->assertDontSee('registro_id', false)
            ->assertSee('id="orden"', false);
    }

    public function test_filtra_por_modulo_accion_y_usuario(): void
    {
        $this->registro([
            'modulo' => 'ventas',
            'accion' => 'anular venta',
            'auditable_id' => 777,
            'usuario_id' => $this->otroUsuario->id,
        ]);
        $this->registro(['modulo' => 'productos', 'auditable_id' => 888]);

        $this->get(route('auditoria.acciones.index', ['modulo' => 'ventas']))
            ->assertOk()
            ->assertViewHas('registros', fn ($r) => $r->count() === 1 && $r->first()->modulo === 'ventas');

        $this->get(route('auditoria.acciones.index', ['accion' => 'anular venta']))
            ->assertOk()
            ->assertViewHas('registros', fn ($r) => $r->count() === 1 && $r->first()->accion === 'anular venta');

        $this->get(route('auditoria.acciones.index', ['usuario_id' => $this->otroUsuario->id]))
            ->assertOk()
            ->assertViewHas('registros', fn ($r) => $r->count() === 1
                && $r->first()->usuario_id === $this->otroUsuario->id);
    }

    public function test_las_acciones_disponibles_dependen_del_modulo(): void
    {
        $this->get(route('auditoria.acciones.index', ['modulo' => 'usuarios']))
            ->assertOk()
            ->assertViewHas('acciones', fn (array $acciones) => in_array('asignar rol', $acciones, true)
                && ! in_array('recibir compra', $acciones, true));

        $this->get(route('auditoria.acciones.index', ['modulo' => 'compras']))
            ->assertOk()
            ->assertViewHas('acciones', fn (array $acciones) => in_array('recibir compra', $acciones, true)
                && ! in_array('asignar rol', $acciones, true));

        $this->registro(['modulo' => 'usuarios', 'accion' => 'crear']);

        // Una acción que no pertenece al módulo se ignora en lugar de vaciar el listado.
        $this->get(route('auditoria.acciones.index', ['modulo' => 'usuarios', 'accion' => 'recibir compra']))
            ->assertOk()
            ->assertViewHas('registros', fn ($r) => $r->count() === 1);
    }

    public function test_filtra_por_fechas_y_ordena(): void
    {
        $antiguo = $this->registro([
            'auditable_id' => 1,
            'fecha_movimiento' => now()->subDays(10)->startOfDay()->addHour(),
        ]);

        $reciente = $this->registro([
            'auditable_id' => 2,
            'fecha_movimiento' => now()->startOfDay()->addHour(),
        ]);

        $this->get(route('auditoria.acciones.index', [
            'desde' => now()->toDateString(),
            'hasta' => now()->toDateString(),
        ]))
            ->assertOk()
            ->assertViewHas('registros', fn ($r) => $r->count() === 1
                && (int) $r->first()->auditable_id === 2);

        $this->get(route('auditoria.acciones.index', ['orden' => 'fecha_asc']))
            ->assertOk()
            ->assertViewHas('registros', fn ($r) => (int) $r->first()->auditable_id === 1);
    }

    public function test_pagina_de_diez_en_diez_y_conserva_filtros(): void
    {
        foreach (range(1, 12) as $i) {
            $this->registro([
                'auditable_id' => $i,
                'usuario_id' => $this->otroUsuario->id,
            ]);
        }

        $response = $this->get(route('auditoria.acciones.index', [
            'usuario_id' => $this->otroUsuario->id,
            'page' => 2,
        ]))
            ->assertOk()
            ->assertViewHas('registros', fn ($r) => $r->perPage() === 10 && $r->currentPage() === 2);

        $response->assertSee('usuario_id='.$this->otroUsuario->id, false);
    }

    public function test_visitante_y_usuario_sin_permiso_no_acceden(): void
    {
        auth()->logout();
        $this->app['auth']->forgetGuards();

        $this->get(route('auditoria.acciones.index'))->assertRedirect(route('login'));

        $sinPermiso = User::factory()->create();
        $this->actingAs($sinPermiso)
            ->get(route('auditoria.acciones.index'))
            ->assertRedirect(route('dashboard'));
    }
}
