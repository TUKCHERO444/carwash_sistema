<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Entrada propia del módulo de IA en la navegación.
 */
class NavegacionIaTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_menu_muestra_ia_operativa_con_permiso(): void
    {
        Permission::firstOrCreate(['name' => 'ver-ia', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->givePermissionTo('ver-ia');

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk()
            ->assertSee('IA operativa')
            ->assertSee(route('ia.pronostico'), false);
    }

    public function test_el_menu_oculta_ia_sin_permiso(): void
    {
        Permission::firstOrCreate(['name' => 'ver-ia', 'guard_name' => 'web']);
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk()->assertDontSee('IA operativa');
    }
}
