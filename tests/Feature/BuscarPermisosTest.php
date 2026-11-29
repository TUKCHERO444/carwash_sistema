<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Verifica que todos los endpoints AJAX de búsqueda estén protegidos.
 *
 * Feature: filtros-busqueda-listados, Requirement 24.1 (permisos)
 */
class BuscarPermisosTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<int, string>
     */
    private function rutasBuscar(): array
    {
        return [
            'ajustes.buscar',
            'kardex.buscar',
            'caja.historial.buscar',
            'cambio-aceite.buscar',
            'categorias.buscar',
            'clientes.buscar',
            'compras.buscar',
            'devoluciones.buscar',
            'lavados.buscar',
            'marcas.buscar',
            'metodos-pago.buscar',
            'productos.buscar',
            'proveedores.buscar',
            'roles.buscar',
            'servicios.buscar',
            'tipos-vehiculo.buscar',
            'trabajadores.buscar',
            'users.buscar',
            'vehiculos.buscar',
            'ventas.buscar',
        ];
    }

    public function test_todos_los_endpoints_buscar_rechazan_usuarios_sin_permiso(): void
    {
        $sinPermiso = User::factory()->create();
        $this->actingAs($sinPermiso);

        foreach ($this->rutasBuscar() as $ruta) {
            $this->getJson(route($ruta))->assertForbidden();
        }
    }
}
