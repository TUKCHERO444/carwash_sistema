<?php

namespace Tests\Feature\SitioWeb;

use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * El panel histórico `contenido-web` se retiró: su URL redirige al nuevo
 * editor y la tabla legada ya no existe en instalaciones nuevas.
 */
class ContenidoWebRetiradoTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
        $this->admin = User::factory()->create();
        $this->admin->givePermissionTo('acceso-contenido-web');
    }

    public function test_la_url_antigua_redirige_al_editor_nuevo(): void
    {
        $this->actingAs($this->admin)
            ->get('/contenido-web')
            ->assertRedirect(route('sitio-web.index'))
            ->assertSessionHas('success');
    }

    public function test_la_url_antigua_ya_no_acepta_ediciones(): void
    {
        $this->actingAs($this->admin)
            ->put('/contenido-web', ['productos_titulo' => 'X'])
            ->assertStatus(405);
    }

    public function test_sin_permiso_no_entra_al_editor_nuevo(): void
    {
        $sinPermiso = User::factory()->create();

        $this->actingAs($sinPermiso)
            ->get('/contenido-web')
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error');
    }

    public function test_la_tabla_legada_ya_no_existe(): void
    {
        $this->assertFalse(Schema::hasTable('contenido_web'));
    }
}
