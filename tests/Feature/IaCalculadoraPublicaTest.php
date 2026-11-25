<?php

namespace Tests\Feature;

use App\Models\Servicio;
use App\Models\TipoVehiculo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Fase 4: calculadora pública de tiempo de atención.
 */
class IaCalculadoraPublicaTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_pagina_de_servicios_muestra_la_calculadora(): void
    {
        Servicio::factory()->create([
            'nombre' => 'Lavado premium',
            'precio' => 60,
            'activo' => true,
            'orden' => 1,
        ]);

        TipoVehiculo::factory()->create(['nombre' => 'Sedán']);

        $this->get('/nuestros-servicios')
            ->assertOk()
            ->assertSee('id="calcula-tu-tiempo"', false)
            ->assertSee('window.iaCalculadora', false)
            ->assertSee('Lavado premium')
            ->assertSee('Sedán');
    }

    public function test_el_endpoint_publico_aplica_limite_de_peticiones(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $this->getJson('/tiempo-estimado')->assertOk();
        }

        $this->getJson('/tiempo-estimado')->assertStatus(429);
    }
}
