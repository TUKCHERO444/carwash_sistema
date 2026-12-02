<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

class PermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $permissions = [
            // Usuarios y Roles
            'acceso-usuarios',
            'acceso-roles',

            // Personal
            'acceso-trabajadores',
            'acceso-asistencia',

            // Inventario y Servicios
            'acceso-inventario',
            'acceso-servicios',
            'acceso-contenido-web',
            // Sitio web: ver, editar y publicar (el permiso histórico
            // acceso-contenido-web se mantiene como compatibilidad).
            'ver-sitio-web',
            'editar-sitio-web',
            'publicar-sitio-web',
            'acceso-metodos-pago',

            // Operaciones Clientes
            'acceso-tipos-vehiculo',
            'acceso-clientes',
            'acceso-vehiculos',

            // Proveedores
            'acceso-proveedores',
            'acceso-ajustes',

            // Ventas y Operaciones
            'acceso-ventas',
            'acceso-compras',

            // Caja
            'acceso-caja',
            'gestionar-caja',
            'cerrar-caja',
            'ver-resumen-caja',
            'registrar-egresos-caja',
            'historial-caja',

            // Devoluciones (anulación con contra-asientos)
            'anular-devoluciones',

            // Zona pública de clientes (/cuenta/*): puerta de acceso,
            // NO es un permiso operativo. El rol Cliente solo lleva este.
            'acceso-cuenta',

            // Auditoría
            'acceso-auditoria',

            // Reportes
            'acceso-reportes',

            // Inteligencia operativa (predicción de tiempo y pronóstico)
            'ver-ia',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }
    }
}
