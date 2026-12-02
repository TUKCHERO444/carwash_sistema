<?php

use App\Http\Controllers\AccionesAuditoriaController;
use App\Http\Controllers\AjusteInventarioController;
use App\Http\Controllers\AsistenciaController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CajaController;
use App\Http\Controllers\CambioAceiteController;
use App\Http\Controllers\CategoriaController;
use App\Http\Controllers\ChatbotController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\CompraController;
use App\Http\Controllers\Cuenta\CarritoController;
use App\Http\Controllers\Cuenta\CuentaController;
use App\Http\Controllers\Cuenta\GoogleController;
use App\Http\Controllers\Cuenta\LoginController as CuentaLoginController;
use App\Http\Controllers\Cuenta\RecuperacionController;
use App\Http\Controllers\Cuenta\RegistroController;
use App\Http\Controllers\Cuenta\VehiculoController as CuentaVehiculoController;
use App\Http\Controllers\Cuenta\VerificacionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DevolucionVentaController;
use App\Http\Controllers\IaController;
use App\Http\Controllers\KardexController;
use App\Http\Controllers\LavadoController;
use App\Http\Controllers\MarcaController;
use App\Http\Controllers\MetodoPagoController;
use App\Http\Controllers\PaginaInicioController;
use App\Http\Controllers\ProductoController;
use App\Http\Controllers\ProveedorController;
use App\Http\Controllers\ReporteController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\ServicioController;
use App\Http\Controllers\Sitio\SitioWebAjustesController;
use App\Http\Controllers\Sitio\SitioWebController;
use App\Http\Controllers\Sitio\SitioWebEquipoController;
use App\Http\Controllers\Sitio\SitioWebPreviewController;
use App\Http\Controllers\Sitio\SitioWebVitrinaController;
use App\Http\Controllers\TicketConsultaController;
use App\Http\Controllers\TipoVehiculoController;
use App\Http\Controllers\TrabajadorController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\UserToggleController;
use App\Http\Controllers\VehiculoController;
use App\Http\Controllers\VentaClienteController;
use App\Http\Controllers\VentaController;
use Illuminate\Support\Facades\Route;

Route::get('/ping', function () {
    return response()->json([
        'status' => 'ok',
        'timestamp' => now()->toIso8601String(),
    ]);
});

// Página pública de inicio
Route::get('/', [PaginaInicioController::class, 'index'])->name('inicio');

// Sitemap para buscadores (solo páginas públicas indexables).
Route::get('/sitemap.xml', [PaginaInicioController::class, 'sitemap'])->name('sitemap');

// Página pública de servicios.
// NOTA: NO se usa '/servicios' porque ese URI lo ocupa el resource del panel
// (servicios.index); en Laravel 12 una misma URI+método reemplaza a la ruta
// previa. Por eso la pública usa '/nuestros-servicios'.
Route::get('/nuestros-servicios', [PaginaInicioController::class, 'servicios'])->name('publica.servicios');

// Página pública de productos.
// NOTA: igual que '/servicios', '/productos' lo ocupa el resource del panel
// (productos.index); en Laravel 12 una misma URI+método reemplaza a la ruta
// previa. Por eso la pública usa '/nuestros-productos'.
Route::get('/nuestros-productos', [PaginaInicioController::class, 'productos'])->name('publica.productos');

// Vista filtrada de productos por categoría (dropdown del navbar).
// NOTA ruta estática primero: se declara tras '/nuestros-productos' y usa
// binding por slug ({categoria:slug}), así que no colisiona con el resource
// del panel ni con la página estática. Ruta no encontrada => 404 automático.
Route::get('/nuestros-productos/{categoria:slug}', [PaginaInicioController::class, 'productosCategoria'])->name('publica.productos.categoria');

// Detalle de producto (visto desde una categoría).
// Se declara después de la de categoría: binding por slug de la categoría
// y por id del producto ({producto}); un producto de otra categoría, inactivo
// o inexistente responde 404 desde el propio controlador.
Route::get('/nuestros-productos/{categoria:slug}/{producto}', [PaginaInicioController::class, 'productoDetalle'])->name('publica.productos.detalle');

// Página pública de marcas.
// NOTA: igual que '/productos', '/marcas' lo ocupa el resource del panel
// (marcas.index); en Laravel 12 una misma URI+método reemplaza a la ruta
// previa. Por eso la pública usa '/nuestras-marcas'.
Route::get('/nuestras-marcas', [PaginaInicioController::class, 'marcas'])->name('publica.marcas');

// Búsqueda pública del navbar: JSON para el panel dinámico y vista HTML
// como respaldo sin JavaScript.
Route::get('/buscar', [PaginaInicioController::class, 'buscar'])->name('publica.buscar');

// Páginas legales: términos, privacidad/cookies y libro de reclamaciones.
Route::get('/terminos-y-condiciones', [PaginaInicioController::class, 'terminos'])->name('publica.terminos');
Route::get('/privacidad-y-cookies', [PaginaInicioController::class, 'privacidad'])->name('publica.privacidad');
Route::get('/libro-de-reclamaciones', [PaginaInicioController::class, 'reclamaciones'])->name('publica.reclamaciones');

// Página pública "Cotiza con nosotros" (formulario de contacto).
// No colisiona con ninguna ruta del panel, pero se mantiene en la zona
// de rutas públicas junto a las demás páginas del sitio.
Route::get('/cotiza', [PaginaInicioController::class, 'cotiza'])->name('publica.cotiza');

// Envío del formulario de cotización: valida y redirige a WhatsApp con el
// mensaje redactado. El número se toma de CARWASH_WHATSAPP_COTIZACION (.env).
Route::post('/cotiza', [PaginaInicioController::class, 'enviarCotizacion'])
    ->middleware('throttle:5,1')
    ->name('publica.cotiza.store');

// Página pública "¿Quiénes somos?" (misión, visión y valores).
Route::get('/quienes-somos', [PaginaInicioController::class, 'quienesSomos'])->name('publica.quienes-somos');

// Estimación pública de tiempo de atención (IA operativa).
// Sin autenticación ni datos personales: solo tipo de vehículo y servicios.
// El throttle es literal para sobrevivir a `route:cache`.
Route::get('/tiempo-estimado', [IaController::class, 'tiempoEstimado'])
    ->middleware('throttle:30,1')
    ->name('ia.tiempo-estimado');

// Asistente virtual público (Google AI Studio / Gemini).
// POST estático: la key de la API permanece en el servidor y el navegador
// solo conversa con esta ruta. El throttle protege la cuota gratuita.
Route::post('/chatbot/mensaje', [ChatbotController::class, 'responder'])
    ->middleware('throttle:12,1,chatbot')
    ->name('chatbot.responder');

// Auth routes: el GET decide destino según rol (LoginController@showLoginForm);
// el POST conserva guest para no reintentar login con sesión activa.
Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::middleware('guest')->group(function () {
    Route::post('/login', [LoginController::class, 'login'])
        ->middleware('throttle:5,1,login');
});

// Logout (requires auth)
Route::post('/logout', [LoginController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Zona pública de clientes (/cuenta/*). Sin guest middleware: los propios
// controladores redirigen autenticados a cuenta.panel (no a /dashboard).
// Throttle + @csrf en cada POST; estáticas antes que resource.
Route::prefix('cuenta')->name('cuenta.')->group(function () {
    // Google OIDC primero: estáticas, nunca como parámetro.
    Route::get('/auth/google/redirect', [GoogleController::class, 'redirect'])->name('google.redirect');
    Route::get('/auth/google/callback', [GoogleController::class, 'callback'])
        ->middleware('throttle:10,1')->name('google.callback');

    Route::get('/registro', [RegistroController::class, 'create'])->name('registro');
    Route::post('/registro', [RegistroController::class, 'store'])->middleware('throttle:6,1');

    Route::get('/login', [CuentaLoginController::class, 'create'])->name('login');
    Route::post('/login', [CuentaLoginController::class, 'store'])->middleware('throttle:5,1');

    Route::get('/verificacion', [VerificacionController::class, 'create'])->name('verificacion.form');
    Route::post('/verificacion/reenviar', [VerificacionController::class, 'reenviar'])
        ->middleware('throttle:3,1')->name('verificacion.reenviar');
    Route::get('/verificacion/{token}', [VerificacionController::class, 'verify'])
        ->middleware('throttle:10,1')->name('verificacion');

    Route::get('/recuperacion', [RecuperacionController::class, 'create'])->name('recuperacion.form');
    Route::post('/recuperacion', [RecuperacionController::class, 'store'])
        ->middleware('throttle:3,1')->name('recuperacion');
    Route::get('/recuperacion/{token}', [RecuperacionController::class, 'edit'])->name('recuperacion.editar');
    Route::post('/recuperacion/{token}', [RecuperacionController::class, 'update'])
        ->middleware('throttle:5,1')->name('recuperacion.actualizar');
});

// Zona privada del cliente (guest sin sesión lo atiende el handler de
// AuthenticationException en bootstrap/app.php → cuenta.login).
Route::middleware(['auth', 'cliente', 'can:acceso-cuenta'])->prefix('cuenta')->name('cuenta.')->group(function () {
    Route::get('/', [CuentaController::class, 'panel'])->name('panel');
    Route::post('/logout', [CuentaLoginController::class, 'destroy'])->name('logout');
    Route::post('/sesiones/revocar-todas', [RecuperacionController::class, 'revocarTodas'])->name('sesiones.revocar');

    // Vinculación Google con prueba de control (sesión local).
    Route::get('/auth/google/vincular', [GoogleController::class, 'vincular'])->name('google.vincular');
    Route::post('/auth/google/vincular', [GoogleController::class, 'confirmarVinculo'])->name('google.confirmar');
    Route::post('/auth/google/desvincular', [GoogleController::class, 'desvincular'])->name('google.desvincular');

    // Estática ANTES del resource o Laravel la bindea como {vehiculo}.
    Route::get('/vehiculos', [CuentaVehiculoController::class, 'index'])->name('vehiculos.index');
    Route::get('/vehiculos/{vehiculo:placa}', [CuentaVehiculoController::class, 'show'])->name('vehiculos.show');

    // Carrito de cotización (todo estático; pdf antes que items/{item}).
    Route::get('/carrito', [CarritoController::class, 'index'])->name('carrito.index');
    Route::get('/carrito/pdf', [CarritoController::class, 'pdf'])->name('carrito.pdf');
    Route::get('/carrito/whatsapp', [CarritoController::class, 'whatsapp'])
        ->middleware('throttle:10,1')->name('carrito.whatsapp');
    Route::post('/carrito/agregar', [CarritoController::class, 'agregar'])
        ->middleware('throttle:60,1')->name('carrito.agregar');
    Route::patch('/carrito/items/{item}', [CarritoController::class, 'actualizar'])
        ->middleware('throttle:60,1')->name('carrito.actualizar');
    Route::delete('/carrito/items/{item}', [CarritoController::class, 'quitar'])->name('carrito.quitar');
    Route::delete('/carrito', [CarritoController::class, 'vaciar'])->name('carrito.vaciar');
});

// Protected dashboard
Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware('auth')
    ->name('dashboard');

// User management & Settings (Administrador permissions)
Route::middleware(['auth'])->group(function () {
    Route::middleware('permission:acceso-usuarios')->group(function () {
        Route::get('users/buscar', [UserController::class, 'buscar'])->name('users.buscar');
        Route::resource('users', UserController::class)->except(['show']);
        Route::patch('users/{user}/toggle', [UserToggleController::class, 'toggle'])->name('users.toggle');
    });

    Route::middleware('permission:acceso-roles')->group(function () {
        Route::get('roles/buscar', [RoleController::class, 'buscar'])->name('roles.buscar');
        Route::resource('roles', RoleController::class)->except(['show']);
    });

    Route::middleware('permission:acceso-trabajadores')->group(function () {
        Route::get('trabajadores/buscar', [TrabajadorController::class, 'buscar'])->name('trabajadores.buscar');

        Route::patch('trabajadores/{trabajador}/toggle-status', [TrabajadorController::class, 'toggleStatus'])->name('trabajadores.toggleStatus');

        // Ajax route — must be registered BEFORE the resource to avoid Route Model Binding conflicts
        Route::get('/trabajadores/consultar-dni', [TrabajadorController::class, 'consultarDni'])->name('trabajadores.consultarDni');

        Route::resource('trabajadores', TrabajadorController::class)->except(['show'])->parameters(['trabajadores' => 'trabajador']);
    });

    Route::middleware('permission:acceso-asistencia')->group(function () {
        // Ajax routes — must be registered BEFORE other routes to avoid conflicts
        Route::get('/asistencia/por-fecha', [AsistenciaController::class, 'porFecha'])->name('asistencia.porFecha');
        Route::get('/asistencia/por-mes', [AsistenciaController::class, 'porMes'])->name('asistencia.porMes');
        Route::post('/asistencia/marcar', [AsistenciaController::class, 'marcar'])->name('asistencia.marcar');

        Route::get('/asistencia', [AsistenciaController::class, 'index'])->name('asistencia.index');
    });

    Route::middleware('permission:acceso-inventario')->group(function () {
        Route::get('productos/buscar', [ProductoController::class, 'buscar'])->name('productos.buscar');
        // AJAX de búsqueda — deben registrarse BEFORE los resources para evitar
        // que Laravel los interprete como parámetros de modelo.
        Route::get('categorias/buscar', [CategoriaController::class, 'buscar'])->name('categorias.buscar');
        Route::get('marcas/buscar', [MarcaController::class, 'buscar'])->name('marcas.buscar');
        Route::patch('productos/{producto}/stock', [ProductoController::class, 'updateStock'])->name('productos.updateStock');
        Route::patch('productos/{producto}/toggle-status', [ProductoController::class, 'toggleStatus'])->name('productos.toggleStatus');
        Route::resource('productos', ProductoController::class)->except(['show']);
        Route::resource('categorias', CategoriaController::class)->except(['show']);
        Route::resource('marcas', MarcaController::class)->except(['show']);
    });

    Route::middleware('permission:acceso-servicios')->group(function () {
        Route::get('servicios/buscar', [ServicioController::class, 'buscar'])->name('servicios.buscar');

        // AJAX route — must be registered BEFORE the resource to avoid Route Model Binding conflicts
        Route::patch('servicios/{servicio}/toggle-status', [ServicioController::class, 'toggleStatus'])
            ->name('servicios.toggleStatus');

        Route::resource('servicios', ServicioController::class)
            ->except(['show'])
            ->parameters(['servicios' => 'servicio']);
    });

    Route::middleware('permission:acceso-proveedores')->group(function () {
        Route::get('proveedores/buscar', [ProveedorController::class, 'buscar'])->name('proveedores.buscar');

        // Consulta RUC antes del resource para que no la capture {proveedor}.
        Route::get('proveedores/consultar-ruc', [ProveedorController::class, 'consultarRuc'])
            ->name('proveedores.consultarRuc');

        // Toggle AJAX antes del resource para que no lo capture {proveedor}.
        Route::patch('proveedores/{proveedor}/toggle-status', [ProveedorController::class, 'toggleStatus'])
            ->name('proveedores.toggleStatus');

        // El singularizador de Laravel convierte "proveedores" en "proveedore",
        // por lo que el parámetro del route model binding se declara explícito.
        Route::resource('proveedores', ProveedorController::class)
            ->except(['show'])
            ->parameters(['proveedores' => 'proveedor']);
    });

    Route::middleware('permission:acceso-compras')->group(function () {
        // Las rutas estáticas de compras deben declararse ANTES del resource, o
        // Laravel las interpretará como un parámetro de route model binding.
        Route::get('compras/buscar-proveedores', [CompraController::class, 'buscarProveedores'])
            ->name('compras.buscar-proveedores');
        Route::get('compras/buscar-productos', [CompraController::class, 'buscarProductos'])
            ->name('compras.buscar-productos');
        Route::get('compras/buscar', [CompraController::class, 'buscar'])
            ->name('compras.buscar');
        Route::post('compras/{compra}/recibir', [CompraController::class, 'recibir'])
            ->name('compras.recibir');
        Route::post('compras/{compra}/anular', [CompraController::class, 'anular'])
            ->name('compras.anular');
        Route::post('compras/{compra}/anular-recibida', [CompraController::class, 'anularRecibida'])
            ->name('compras.anular-recibida');

        // `Str::singular('compras')` ya devuelve "compra", pero el parámetro se
        // declara explícito para no depender de esa inferencia.
        Route::resource('compras', CompraController::class)
            ->parameters(['compras' => 'compra']);
    });

    Route::middleware('permission:acceso-ajustes')->group(function () {
        Route::get('ajustes/buscar', [AjusteInventarioController::class, 'buscar'])
            ->name('ajustes.buscar');

        Route::resource('ajustes', AjusteInventarioController::class)
            ->parameters(['ajustes' => 'ajuste']);
    });

    Route::middleware('permission:ver-sitio-web|acceso-contenido-web')->group(function () {
        // El panel histórico se retiró: la URL antigua redirige al nuevo.
        Route::get('contenido-web', function () {
            return redirect()
                ->route('sitio-web.index')
                ->with('success', 'El contenido de la web se unificó en «Sitio web». Aquí tienes el editor nuevo.');
        })->name('contenido-web.edit');
    });

    // ─────────────────────────────────────────────────────────────────────
    // Estudio del sitio (sitio-web-editor)
    // Rutas estáticas ANTES de las que usan {pagina}.
    // ─────────────────────────────────────────────────────────────────────
    Route::middleware('permission:ver-sitio-web|acceso-contenido-web')->group(function () {
        Route::get('sitio-web', [SitioWebController::class, 'index'])->name('sitio-web.index');
        Route::get('sitio-web/identidad', [SitioWebAjustesController::class, 'identidad'])->name('sitio-web.identidad');
        Route::get('sitio-web/navegacion', [SitioWebAjustesController::class, 'navegacion'])->name('sitio-web.navegacion');
        Route::get('sitio-web/vitrina', [SitioWebVitrinaController::class, 'index'])->name('sitio-web.vitrina');
        Route::get('sitio-web/equipo', [SitioWebEquipoController::class, 'index'])->name('sitio-web.equipo');
        Route::get('sitio-web/historial/{pagina}', [SitioWebController::class, 'historial'])->name('sitio-web.historial');
    });

    // La vista previa la usan tanto quien solo mira como quien edita.
    Route::get('sitio-web/preview/{pagina}', [SitioWebPreviewController::class, 'show'])
        ->middleware(['signed', 'permission:ver-sitio-web|editar-sitio-web|acceso-contenido-web'])
        ->name('sitio-web.preview');

    Route::middleware('permission:editar-sitio-web|acceso-contenido-web')->group(function () {
        Route::get('sitio-web/{pagina}/editar', [SitioWebController::class, 'edit'])->name('sitio-web.pagina.edit');
        Route::get('sitio-web/{pagina}/texto-base', [SitioWebController::class, 'textoBase'])->name('sitio-web.texto-base');
        Route::patch('sitio-web/{pagina}/borrador', [SitioWebController::class, 'guardarBorrador'])
            ->name('sitio-web.borrador');
        Route::post('sitio-web/{pagina}/bloques/reordenar', [SitioWebController::class, 'reordenar'])
            ->name('sitio-web.bloques.reordenar');
        Route::post('sitio-web/medios', [SitioWebController::class, 'subirMedio'])->name('sitio-web.medios.store');
        Route::post('sitio-web/ajustes/{grupo}', [SitioWebAjustesController::class, 'guardar'])
            ->name('sitio-web.ajustes.guardar');
        Route::post('sitio-web/equipo', [SitioWebEquipoController::class, 'store'])->name('sitio-web.equipo.store');
        Route::post('sitio-web/equipo/reordenar', [SitioWebEquipoController::class, 'reordenar'])->name('sitio-web.equipo.reordenar');
        Route::patch('sitio-web/equipo/{equipo}', [SitioWebEquipoController::class, 'update'])->name('sitio-web.equipo.update');
        Route::delete('sitio-web/equipo/{equipo}', [SitioWebEquipoController::class, 'destroy'])->name('sitio-web.equipo.destroy');
        Route::post('sitio-web/vitrina/categorias/reordenar', [SitioWebVitrinaController::class, 'reordenarCategorias'])
            ->name('sitio-web.vitrina.categorias.reordenar');
        Route::post('sitio-web/vitrina/categorias/{categoria}', [SitioWebVitrinaController::class, 'categoria'])
            ->name('sitio-web.vitrina.categoria');
        Route::post('sitio-web/vitrina/marcas/reordenar', [SitioWebVitrinaController::class, 'reordenarMarcas'])
            ->name('sitio-web.vitrina.marcas.reordenar');
        Route::post('sitio-web/vitrina/marcas/{marca}', [SitioWebVitrinaController::class, 'marca'])
            ->name('sitio-web.vitrina.marca');
    });

    Route::middleware('permission:publicar-sitio-web|acceso-contenido-web')->group(function () {
        Route::post('sitio-web/{pagina}/publicar', [SitioWebController::class, 'publicar'])->name('sitio-web.publicar');
        Route::post('sitio-web/{pagina}/descartar', [SitioWebController::class, 'descartar'])->name('sitio-web.descartar');
        Route::post('sitio-web/{pagina}/restaurar/{version}', [SitioWebController::class, 'restaurar'])->name('sitio-web.restaurar');
        Route::post('sitio-web/ajustes/{grupo}/publicar', [SitioWebAjustesController::class, 'publicar'])
            ->name('sitio-web.ajustes.publicar');
        Route::post('sitio-web/publicar-todo', [SitioWebController::class, 'publicarTodo'])->name('sitio-web.publicar-todo');
    });

    Route::middleware('permission:acceso-tipos-vehiculo')->group(function () {
        Route::get('tipos-vehiculo/buscar', [TipoVehiculoController::class, 'buscar'])->name('tipos-vehiculo.buscar');

        Route::resource('tipos-vehiculo', TipoVehiculoController::class)
            ->except(['show'])
            ->parameters(['tipos-vehiculo' => 'tipoVehiculo']);
    });

    Route::middleware('permission:acceso-metodos-pago')->group(function () {
        Route::get('metodos-pago/buscar', [MetodoPagoController::class, 'buscar'])->name('metodos-pago.buscar');

        // Toggle AJAX antes del resource para que no lo capture {metodoPago}.
        Route::patch('metodos-pago/{metodoPago}/toggle-status', [MetodoPagoController::class, 'toggleStatus'])
            ->name('metodos-pago.toggleStatus');

        Route::resource('metodos-pago', MetodoPagoController::class)
            ->except(['show'])
            ->parameters(['metodos-pago' => 'metodoPago']);
    });

    Route::middleware('permission:acceso-clientes')->group(function () {
        // Ajax route — must be registered BEFORE the resource to avoid Route Model Binding conflicts
        Route::get('/clientes/buscar', [ClienteController::class, 'buscar'])->name('clientes.buscar');
        Route::get('/clientes/consultar-dni', [ClienteController::class, 'consultarDni'])->name('clientes.consultarDni');

        // Cuentas web: vista de solo lectura de los accesos creados desde el
        // portal público. Debe ir antes del resource para no capturarse como
        // un parámetro {cliente}.
        Route::get('/clientes/cuentas-web', [ClienteController::class, 'cuentasWeb'])->name('clientes.cuentasWeb');

        // Resumen de lavados para el modal de frecuencia (solo lectura).
        Route::get('/clientes/{cliente}/resumen-lavados', [ClienteController::class, 'resumenLavados'])->name('clientes.resumenLavados');

        // Resumen de cambios de aceite para el modal de frecuencia (solo lectura).
        Route::get('/clientes/{cliente}/resumen-cambios-aceite', [ClienteController::class, 'resumenCambiosAceite'])->name('clientes.resumenCambiosAceite');

        Route::resource('clientes', ClienteController::class)
            ->except(['show'])
            ->parameters(['clientes' => 'cliente']);
    });

    Route::middleware('permission:acceso-vehiculos')->group(function () {
        // Ajax routes — must be registered BEFORE the resource to avoid Route Model Binding conflicts
        Route::get('/vehiculos/buscar', [VehiculoController::class, 'buscar'])->name('vehiculos.buscar');
        Route::get('/vehiculos/consultar-placa', [VehiculoController::class, 'consultarPlaca'])
            ->name('vehiculos.consultarPlaca');
        Route::get('/vehiculos/consultar-dni', [VehiculoController::class, 'consultarDni'])
            ->name('vehiculos.consultarDni');

        Route::resource('vehiculos', VehiculoController::class)
            ->except(['show'])
            ->parameters(['vehiculos' => 'vehiculo']);
    });
});

// Ventas (Protected by 'acceso-ventas')
Route::middleware(['auth', 'permission:acceso-ventas'])->group(function () {
    // Ajax route — must be registered BEFORE the resource to avoid Route Model Binding conflicts
    Route::get('/clientes/buscar-por-placa', [ClienteController::class, 'buscarPorPlaca'])
        ->name('clientes.buscar-por-placa');

    // Consulta de datos del vehículo por placa para los tickets (local → API).
    // Ruta bajo 'acceso-ventas' porque 'vehiculos.consultar-placa' exige
    // 'acceso-vehiculos' y los operadores de tickets usan 'acceso-ventas'.
    Route::get('/consulta-placa-api', [VehiculoController::class, 'consultarPlaca'])
        ->name('tickets.consultarPlacaApi');

    // Consulta DNI para tickets (local → API), bajo acceso-ventas.
    Route::get('/consulta-dni', [TicketConsultaController::class, 'consultarDni'])
        ->name('tickets.consultarDni');

    Route::get('/ventas/buscar', [VentaController::class, 'buscar'])
        ->name('ventas.buscar');

    Route::get('/ventas/buscar-productos', [VentaController::class, 'buscarProductos'])
        ->name('ventas.buscar-productos');

    Route::post('/ventas/cliente', [VentaClienteController::class, 'store'])
        ->name('ventas.cliente.store');

    // Devoluciones y cambios — rutas estáticas ANTES del resource para evitar
    // que Laravel interprete 'devoluciones' o 'create' como {venta}.
    Route::get('/ventas/{venta}/devoluciones/create', [DevolucionVentaController::class, 'create'])
        ->name('ventas.devoluciones.create');

    Route::post('/ventas/{venta}/devoluciones', [DevolucionVentaController::class, 'store'])
        ->middleware('permission:registrar-egresos-caja')
        ->name('ventas.devoluciones.store');

    Route::get('/devoluciones/buscar', [DevolucionVentaController::class, 'buscar'])
        ->name('devoluciones.buscar');

    Route::get('/devoluciones', [DevolucionVentaController::class, 'index'])
        ->name('devoluciones.index');

    // Anulación de devolución (permiso propio: mueve dinero y stock).
    Route::post('/devoluciones/{devolucion}/anular', [DevolucionVentaController::class, 'anular'])
        ->middleware('permission:anular-devoluciones')
        ->name('devoluciones.anular');

    Route::get('/devoluciones/{devolucion}', [DevolucionVentaController::class, 'show'])
        ->name('devoluciones.show');

    Route::resource('ventas', VentaController::class)
        ->only(['index', 'create', 'store', 'show', 'destroy']);

    Route::get('/ventas/{venta}/ticket', [VentaController::class, 'ticket'])
        ->name('ventas.ticket');

    // Ticket route — must be registered BEFORE the resource to avoid Route Model Binding conflicts
    Route::get('lavados/{lavado}/ticket', [LavadoController::class, 'ticket'])
        ->name('lavados.ticket');

    // Ajax route — must be registered BEFORE the resource to avoid Route Model Binding conflicts
    Route::get('/lavados/buscar-servicios', [LavadoController::class, 'buscarServicios'])
        ->name('lavados.buscar-servicios');

    Route::get('/lavados/buscar', [LavadoController::class, 'buscar'])
        ->name('lavados.buscar');

    // Rutas nuevas — deben ir ANTES del resource para evitar que Laravel interprete
    // 'confirmados' como un parámetro {lavado}
    Route::get('/lavados/confirmados', [LavadoController::class, 'confirmados'])
        ->name('lavados.confirmados');

    Route::get('/lavados/{lavado}/confirmar', [LavadoController::class, 'confirmar'])
        ->name('lavados.confirmar');

    Route::post('/lavados/{lavado}/confirmar', [LavadoController::class, 'procesarConfirmacion'])
        ->name('lavados.procesarConfirmacion');

    Route::resource('lavados', LavadoController::class);

    // Cambio de Aceite — Ajax route BEFORE resource to avoid Route Model Binding conflicts
    Route::get('/cambio-aceite/buscar-productos', [CambioAceiteController::class, 'buscarProductos'])
        ->name('cambio-aceite.buscar-productos');

    Route::get('/cambio-aceite/buscar', [CambioAceiteController::class, 'buscar'])
        ->name('cambio-aceite.buscar');

    // Rutas nuevas — deben ir ANTES del resource para evitar que Laravel interprete
    // 'confirmados' o 'confirmar' como un parámetro {cambioAceite}
    Route::get('/cambio-aceite/confirmados', [CambioAceiteController::class, 'confirmados'])
        ->name('cambio-aceite.confirmados');

    Route::get('/cambio-aceite/{cambioAceite}/confirmar', [CambioAceiteController::class, 'confirmar'])
        ->name('cambio-aceite.confirmar');

    Route::post('/cambio-aceite/{cambioAceite}/confirmar', [CambioAceiteController::class, 'procesarConfirmacion'])
        ->name('cambio-aceite.procesarConfirmacion');

    Route::put('/cambio-aceite/{cambioAceite}/actualizar-ticket', [CambioAceiteController::class, 'actualizarTicket'])
        ->name('cambio-aceite.actualizarTicket');

    Route::resource('cambio-aceite', CambioAceiteController::class);

    Route::get('/cambio-aceite/{cambioAceite}/ticket', [CambioAceiteController::class, 'ticket'])
        ->name('cambio-aceite.ticket');
});

// Caja: acceso operativo, gestión administrativa y consulta histórica separados por permiso.
Route::middleware(['auth', 'permission:acceso-caja'])->prefix('caja')->name('caja.')->group(function () {
    Route::get('/', [CajaController::class, 'index'])->name('index');

    Route::middleware('permission:gestionar-caja')->group(function () {
        Route::post('/abrir', [CajaController::class, 'abrir'])->name('abrir');

        // Conciliación posterior al cierre (solo Administrador).
        Route::post('/{caja}/conciliar', [CajaController::class, 'conciliar'])->name('conciliar');
    });

    // Cierre: lo puede ejecutar el Administrador y el Vendedor.
    // Estáticas antes de /{caja} para no chocar con el Route Model Binding.
    Route::middleware('permission:cerrar-caja')->group(function () {
        Route::get('/cerrar', [CajaController::class, 'formCerrar'])->name('cerrar.form');
        Route::post('/cerrar', [CajaController::class, 'cerrar'])->name('cerrar');
    });

    Route::post('/egresos', [CajaController::class, 'registrarEgreso'])
        ->middleware('permission:registrar-egresos-caja')
        ->name('egresos.store');

    // Solo con historial-caja: resumen histórico y detalle quedan reservados al Administrador.
    Route::middleware('permission:historial-caja')->group(function () {
        Route::get('/historial/buscar', [CajaController::class, 'buscarHistorial'])
            ->name('historial.buscar');

        Route::get('/historial', [CajaController::class, 'historial'])->name('historial');
        Route::get('/{caja}', [CajaController::class, 'detalle'])->name('detalle');
    });
});

// Auditoría / Kardex (Protected by 'acceso-auditoria')
Route::middleware(['auth', 'permission:acceso-auditoria'])->prefix('auditoria')->name('kardex.')->group(function () {
    Route::get('/kardex/buscar', [KardexController::class, 'buscar'])->name('buscar');
    Route::get('/kardex', [KardexController::class, 'index'])->name('index');
    Route::get('/kardex/producto/{producto}', [KardexController::class, 'porProducto'])->name('porProducto');
});

// Auditoría de Acciones (Protected by 'acceso-auditoria')
Route::middleware(['auth', 'permission:acceso-auditoria'])->prefix('auditoria')->name('auditoria.')->group(function () {
    Route::get('/acciones', [AccionesAuditoriaController::class, 'index'])->name('acciones.index');
    Route::get('/acciones/{registroAuditoria}', [AccionesAuditoriaController::class, 'show'])->name('acciones.show');
});

// Reportes (Protected by 'acceso-reportes') — solo lectura, todas las rutas estáticas
Route::middleware(['auth', 'permission:acceso-reportes'])->prefix('reportes')->name('reportes.')->group(function () {
    Route::get('/', [ReporteController::class, 'index'])->name('index');
    Route::get('/ingresos', [ReporteController::class, 'ingresos'])->name('ingresos');
    Route::get('/ventas/seccion/{seccion}', [ReporteController::class, 'ventasSeccion'])
        ->whereIn('seccion', ['detalle'])
        ->name('ventas.seccion');
    Route::get('/ventas', [ReporteController::class, 'ventas'])->name('ventas');
    Route::get('/lavados/seccion/{seccion}', [ReporteController::class, 'lavadosSeccion'])
        ->whereIn('seccion', ['vehiculo', 'servicio', 'trabajador', 'detalle'])
        ->name('lavados.seccion');
    Route::get('/lavados', [ReporteController::class, 'lavados'])->name('lavados');
    Route::get('/cambio-aceite/seccion/{seccion}', [ReporteController::class, 'cambioAceiteSeccion'])
        ->whereIn('seccion', ['productos', 'trabajadores', 'detalle'])
        ->name('cambioAceite.seccion');
    Route::get('/cambio-aceite', [ReporteController::class, 'cambioAceite'])->name('cambioAceite');
    Route::get('/inventario/seccion/{seccion}', [ReporteController::class, 'inventarioSeccion'])
        ->whereIn('seccion', ['stock'])
        ->name('inventario.seccion');
    Route::get('/inventario', [ReporteController::class, 'inventario'])->name('inventario');
    Route::get('/clientes/seccion/{seccion}', [ReporteController::class, 'clientesSeccion'])
        ->whereIn('seccion', ['frecuencia'])
        ->name('clientes.seccion');
    Route::get('/clientes', [ReporteController::class, 'clientes'])->name('clientes');
    Route::get('/caja/seccion/{seccion}', [ReporteController::class, 'cajaSeccion'])
        ->whereIn('seccion', ['balance', 'egresos'])
        ->name('caja.seccion');
    Route::get('/caja', [ReporteController::class, 'caja'])->name('caja');
    Route::get('/personal/seccion/{seccion}', [ReporteController::class, 'personalSeccion'])
        ->whereIn('seccion', ['trabajadores'])
        ->name('personal.seccion');
    Route::get('/personal', [ReporteController::class, 'personal'])->name('personal');
    Route::get('/kardex/seccion/{seccion}', [ReporteController::class, 'kardexSeccion'])
        ->whereIn('seccion', ['agregado', 'detalle'])
        ->name('kardex.seccion');
    Route::get('/kardex', [ReporteController::class, 'kardex'])->name('kardex');
    Route::get('/operativo/seccion/{seccion}', [ReporteController::class, 'operativoSeccion'])
        ->whereIn('seccion', ['trabajador'])
        ->name('operativo.seccion');
    Route::get('/operativo', [ReporteController::class, 'operativo'])->name('operativo');
    Route::get('/vehiculo/seccion/{seccion}', [ReporteController::class, 'vehiculoSeccion'])
        ->whereIn('seccion', ['historial'])
        ->name('vehiculo.seccion');
    Route::get('/vehiculo', [ReporteController::class, 'vehiculo'])->name('vehiculo');
    Route::get('/compras-proveedor/seccion/{seccion}', [ReporteController::class, 'comprasProveedorSeccion'])
        ->whereIn('seccion', ['productos', 'evolucion', 'historial'])
        ->name('comprasProveedor.seccion');
    Route::get('/compras-proveedor', [ReporteController::class, 'comprasProveedor'])->name('comprasProveedor');
});

// IA operativa (Protected by 'ver-ia') — pronóstico de demanda.
// Rutas estáticas: no colisionan con ningún resource.
Route::middleware(['auth', 'permission:ver-ia'])->prefix('ia')->name('ia.')->group(function () {
    Route::get('/pronostico', [IaController::class, 'pronostico'])->name('pronostico');
    Route::get('/pronostico/datos', [IaController::class, 'datosPronostico'])->name('pronostico.datos');
    Route::post('/entrenar', [IaController::class, 'entrenar'])->name('entrenar');
});
