<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class NavegacionMovilTest extends TestCase
{
    use RefreshDatabase;

    /** @var string[] */
    private array $permisos = [
        'acceso-caja',
        'acceso-ventas',
        'acceso-usuarios',
        'acceso-inventario',
        'acceso-reportes',
    ];

    private function usuarioConPermisos(): User
    {
        $user = User::factory()->create();

        foreach ($this->permisos as $permiso) {
            Permission::firstOrCreate(['name' => $permiso, 'guard_name' => 'web']);
        }

        $user->givePermissionTo($this->permisos);

        return $user;
    }

    private function html(): string
    {
        return $this->actingAs($this->usuarioConPermisos())
            ->get('/dashboard')
            ->assertStatus(200)
            ->getContent();
    }

    public function test_la_barra_movil_no_supera_cuatro_elementos(): void
    {
        $dom = new \DOMDocument;
        @$dom->loadHTML($this->html());

        $xpath = new \DOMXPath($dom);
        $items = $xpath->query(
            '//nav[@aria-label="Navegación móvil"]/*[self::a or self::button]'
        );

        $this->assertNotNull($items);
        $this->assertLessThanOrEqual(4, $items->length);
        $this->assertGreaterThanOrEqual(2, $items->length);
    }

    public function test_el_drawer_contiene_la_navegacion_completa(): void
    {
        $html = $this->html();

        $this->assertStringContainsString('data-drawer', $html);
        $this->assertStringContainsString('id="menu-movil"', $html);
        $this->assertStringContainsString('aria-controls="menu-movil"', $html);
        $this->assertStringContainsString('Gestión de usuarios', $html);
        $this->assertStringContainsString('Gestión de productos', $html);
        $this->assertStringContainsString('Cerrar sesión', $html);
    }

    public function test_los_submenus_moviles_ya_no_son_persistentes(): void
    {
        $html = $this->html();

        $this->assertStringNotContainsString('data-persistent', $html);
        $this->assertStringNotContainsString('bottom-[77px]', $html);
    }

    public function test_el_drawer_mantiene_los_aria_de_accesibilidad(): void
    {
        $html = $this->html();

        $this->assertStringContainsString('role="dialog"', $html);
        $this->assertStringContainsString('aria-modal="true"', $html);
        $this->assertStringContainsString('aria-label="Cerrar menú"', $html);
    }
}
