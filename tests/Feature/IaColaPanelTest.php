<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Lavado;
use App\Models\TipoVehiculo;
use App\Models\User;
use App\Models\Vehiculo;
use App\Services\IA\Dto\EstimacionTiempo;
use App\Services\IA\TiempoEstimadoService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery\MockInterface;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Fase 5: columna "Entrega est." en la cola de lavados del panel.
 */
class IaColaPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_cola_muestra_la_entrega_estimada(): void
    {
        [$usuario] = $this->prepararCola();

        $this->actingAs($usuario)
            ->get('/lavados')
            ->assertOk()
            ->assertSee('Entrega est.')
            ->assertSee('±');
    }

    public function test_la_estimacion_se_calcula_en_lote_una_sola_vez_por_pagina(): void
    {
        [$usuario, $lavado] = $this->prepararCola();

        $this->mock(TiempoEstimadoService::class, function (MockInterface $mock) use ($lavado) {
            $mock->shouldReceive('estimarLote')
                ->once()
                ->andReturn([
                    $lavado->id => new EstimacionTiempo(45, 40, 50, 'modelo', 100, CarbonImmutable::now()),
                ]);
        });

        $this->actingAs($usuario)
            ->get('/lavados')
            ->assertOk()
            ->assertSee('±5 min');
    }

    /**
     * @return array{0: User, 1: Lavado}
     */
    private function prepararCola(): array
    {
        Permission::firstOrCreate(['name' => 'acceso-ventas', 'guard_name' => 'web']);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $usuario = User::factory()->create();
        $usuario->givePermissionTo('acceso-ventas');

        $tipo = TipoVehiculo::factory()->create();
        $cliente = Cliente::factory()->create();
        $vehiculo = Vehiculo::create([
            'placa' => 'ABC-123',
            'cliente_id' => $cliente->id,
        ]);

        $lavado = Lavado::create([
            'cliente_id' => $cliente->id,
            'vehiculo_id' => $vehiculo->placa,
            'tipo_vehiculo_id' => $tipo->id,
            'fecha' => now()->toDateString(),
            'estado' => 'pendiente',
            'precio' => 100,
            'total' => 100,
            'user_id' => $usuario->id,
            'atencion_inicio_at' => now(),
        ]);

        return [$usuario, $lavado];
    }
}
