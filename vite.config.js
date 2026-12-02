import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                // Navegación móvil (drawer)
                'resources/js/nav-movil.js',
                // Autenticación
                'resources/js/auth/retry-countdown.js',
                'resources/js/auth/password-toggle.js',
                // Sitio público
                'resources/css/publica/publica.css',
                'resources/js/publica/app.js',
                'resources/js/publica/chatbot.js',
                'resources/js/publica/busqueda-navbar.js',
                'resources/js/publica/video.js',
                'resources/js/publica/videos-fondo.js',
                'resources/js/publica/servicios-modal.js',
                'resources/js/publica/productos-filtros.js',
                'resources/js/publica/mapa.js',
                // IA operativa (calculadora pública)
                'resources/js/ia/tiempo-estimado.js',
                'resources/js/ia/pronostico.js',
                // Ventas
                'resources/js/ventas/create.js',
                'resources/js/ventas/index.js',
                // Devoluciones de venta
                'resources/js/devoluciones/create.js',
                'resources/js/devoluciones/index.js',
                // Lavados
                'resources/js/lavados/create.js',
                'resources/js/lavados/edit.js',
                'resources/js/lavados/confirmar.js',
                'resources/js/lavados/listado.js',
                // Cambio de aceite
                'resources/js/cambio-aceite/create.js',
                'resources/js/cambio-aceite/edit.js',
                'resources/js/cambio-aceite/confirmar.js',
                'resources/js/cambio-aceite/listado.js',
                // Productos
                'resources/js/productos/index.js',
                'resources/js/productos/create.js',
                'resources/js/productos/edit.js',
                // Servicios
                'resources/js/servicios/index.js',
                'resources/js/servicios/create.js',
                'resources/js/servicios/edit.js',
                // Contenido web (panel)
                // (retirado; el editor vive en Sitio web)
                // Estudio del sitio
                'resources/js/sitio-web/editor.js',
                'resources/js/sitio-web/ajustes.js',
                'resources/js/sitio-web/vitrina.js',
                'resources/js/sitio-web/equipo.js',
                // Vehiculos
                'resources/js/tipos-vehiculo/create.js',
                'resources/js/tipos-vehiculo/index.js',
                // Clientes
                'resources/js/clientes/validate.js',
                'resources/js/clientes/index.js',
                // Categorias
                'resources/js/categorias/index.js',
                'resources/js/categorias/validate.js',
                // Marcas
                'resources/js/marcas/index.js',
                'resources/js/marcas/validate.js',
                // Métodos de pago
                'resources/js/metodos-pago/index.js',
                // Proveedores
                'resources/js/proveedores/validate.js',
                'resources/js/proveedores/index.js',
                // Compras
                'resources/js/compras/create.js',
                'resources/js/compras/edit.js',
                'resources/js/compras/recibir.js',
                'resources/js/compras/aviso-margen.js',
                'resources/js/compras/buscar-proveedores.js',
                'resources/js/compras/productos-picker.js',
                'resources/js/compras/index.js',
                // Ajustes
                'resources/js/ajustes/create.js',
                'resources/js/ajustes/index.js',
                // Kardex
                'resources/js/kardex/index.js',
                // Automotores
                'resources/js/vehiculos/validate.js',
                'resources/js/vehiculos/index.js',
                // Users
                'resources/js/users/toggle.js',
                'resources/js/users/index.js',
                'resources/js/users/validate.js',
                // Zona cuenta pública
                'resources/js/cuenta/carrito.js',
                // Roles
                'resources/js/roles/validate.js',
                'resources/js/roles/index.js',
                // Trabajadores
                'resources/js/trabajadores/index.js',
                'resources/js/trabajadores/create.js',
                'resources/js/trabajadores/edit.js',
                // Asistencia
                'resources/js/asistencia/index.js',
                // Reportes
                'resources/js/reportes/ingresos.js',
                'resources/js/reportes/operativo.js',
                'resources/js/reportes/secciones.js',
                'resources/js/reportes/print.js',
                // Caja
                'resources/js/caja/cerrar.js',
                'resources/js/caja/conciliacion.js',
                'resources/js/caja/egreso.js',
                'resources/js/caja/historial.js',
                'resources/js/caja/limite-monto.js',
            ],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        host: '127.0.0.1',
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
    test: {
        // Entorno Node puro — sin DOM — para funciones puras de cálculo
        environment: 'node',
        include: ['tests/js/**/*.test.js'],
        reporters: ['verbose'],
    },
});
