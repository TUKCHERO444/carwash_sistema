<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Marca;
use App\Models\MetodoPago;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\Servicio;
use App\Models\TipoVehiculo;
use App\Models\Trabajador;
use App\Models\User;
use App\Models\Vehiculo;
use App\Services\PagoService;
use App\Services\Reportes\DateRangeFiltro;
use App\Services\Reportes\ReporteCajaService;
use App\Services\Reportes\ReporteCambioAceiteService;
use App\Services\Reportes\ReporteClientesService;
use App\Services\Reportes\ReporteComprasService;
use App\Services\Reportes\ReporteCsvService;
use App\Services\Reportes\ReporteIngresosService;
use App\Services\Reportes\ReporteInventarioService;
use App\Services\Reportes\ReporteKardexService;
use App\Services\Reportes\ReporteLavadosService;
use App\Services\Reportes\ReporteOperativoService;
use App\Services\Reportes\ReportePdfService;
use App\Services\Reportes\ReportePersonalService;
use App\Services\Reportes\ReporteVehiculoService;
use App\Services\Reportes\ReporteVentasService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Reportes de solo lectura (Administrador). Todos los filtros vía GET.
 * Si `export=csv` o `export=pdf`, la misma ruta devuelve la descarga correspondiente.
 */
class ReporteController extends Controller
{
    private const REGLAS_DESDE_HASTA = [
        'desde' => ['nullable', 'date_format:Y-m-d'],
        'hasta' => ['nullable', 'date_format:Y-m-d'],
    ];

    public function __construct(
        private readonly ReporteIngresosService $ingresosService,
        private readonly ReporteVentasService $ventasService,
        private readonly ReporteLavadosService $lavadosService,
        private readonly ReporteCambioAceiteService $cambioAceiteService,
        private readonly ReporteInventarioService $inventarioService,
        private readonly ReporteClientesService $clientesService,
        private readonly ReporteCajaService $cajaService,
        private readonly ReportePersonalService $personalService,
        private readonly ReporteKardexService $kardexService,
        private readonly ReporteOperativoService $operativoService,
        private readonly ReporteVehiculoService $vehiculoService,
        private readonly ReporteComprasService $comprasService,
        private readonly ReporteCsvService $csvService,
        private readonly ReportePdfService $pdfService,
    ) {}

    public function index(): View
    {
        return view('reportes.index');
    }

    public function ingresos(Request $request): View|StreamedResponse|JsonResponse|Response
    {
        $reglas = self::REGLAS_DESDE_HASTA;
        $datos = $this->validar($request, $reglas);

        [$desde, $hasta, $etiqueta] = DateRangeFiltro::aplicar($datos['desde'] ?? null, $datos['hasta'] ?? null);

        if ($request->query('export') === 'csv') {
            $serie = $this->ingresosService->serieDiaria($desde, $hasta);
            $filas = collect($serie['dias'])->map(fn ($dia, $i) => [
                'fecha' => $dia,
                'ventas' => $serie['ventas'][$i],
                'lavados' => $serie['lavados'][$i],
                'cambio_aceite' => $serie['cambios'][$i],
                'devoluciones' => $serie['devoluciones'][$i],
                'total' => $serie['totals'][$i],
            ]);

            return $this->csvService->descargar(
                $this->nombreArchivo('reporte-ingresos'),
                ['fecha', 'ventas', 'lavados', 'cambio_aceite', 'devoluciones', 'total'],
                $filas
            );
        }

        if ($request->query('export') === 'pdf') {
            return $this->pdfService->descargar(
                'reportes.pdf.ingresos',
                $this->nombreArchivo('reporte-ingresos', 'pdf'),
                [
                    'consolidado' => $this->ingresosService->consolidado($desde, $hasta),
                    'serie' => $this->ingresosService->serieDiaria($desde, $hasta),
                    'metodoPago' => $this->ingresosService->metodoPago($desde, $hasta),
                    'diasTop' => $this->ingresosService->diasTop($desde, $hasta),
                    'etiqueta' => $etiqueta,
                ]
            );
        }

        return view('reportes.ingresos', [
            'consolidado' => $this->ingresosService->consolidado($desde, $hasta),
            'serie' => $this->ingresosService->serieDiaria($desde, $hasta),
            'metodoPago' => $this->ingresosService->metodoPago($desde, $hasta),
            'metodoPagoChart' => $this->chartMetodoPago($this->ingresosService->metodoPago($desde, $hasta)),
            'nombresMetodosPagos' => MetodoPago::pluck('nombre', 'codigo')->all(),
            'diasTop' => $this->ingresosService->diasTop($desde, $hasta),
            'desde' => $desde->toDateString(),
            'hasta' => $hasta->toDateString(),
            'etiqueta' => $etiqueta,
        ]);
    }

    public function ventas(Request $request): View|StreamedResponse|JsonResponse|Response
    {
        $metodosFiltro = array_merge(MetodoPago::where('activo', true)->pluck('codigo')->all(), ['mixto']);
        $datos = $this->validar($request, array_merge(self::REGLAS_DESDE_HASTA, [
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'metodo_pago' => ['nullable', 'string', Rule::in($metodosFiltro)],
            'correlativo' => ['nullable', 'string', 'max:50'],
        ]));

        [$desde, $hasta, $etiqueta] = DateRangeFiltro::aplicar($datos['desde'] ?? null, $datos['hasta'] ?? null);
        $filtros = $this->filtrosExtras($request, ['user_id', 'metodo_pago', 'correlativo']);
        $metodosPago = MetodoPago::where('activo', true)->orderBy('orden')->orderBy('id')->get();

        if ($request->query('export') === 'csv') {
            return $this->csvService->descargar(
                $this->nombreArchivo('reporte-ventas'),
                ['id', 'correlativo', 'fecha', 'usuario', 'metodo_pago', 'total'],
                $this->ventasService->detalleColeccion($desde, $hasta, $filtros)->map(fn ($v) => [
                    $v->id,
                    $v->correlativo,
                    $v->created_at?->format('d/m/Y H:i'),
                    $v->user?->name,
                    app(PagoService::class)->resumen($v)['etiqueta'],
                    $v->total,
                ])
            );
        }

        if ($request->query('export') === 'pdf') {
            return $this->pdfService->descargar(
                'reportes.pdf.ventas',
                $this->nombreArchivo('reporte-ventas', 'pdf'),
                [
                    'kpis' => $this->ventasService->kpis($desde, $hasta, $filtros),
                    'porUsuario' => $this->ventasService->porUsuario($desde, $hasta, $filtros),
                    'porMetodo' => $this->ventasService->porMetodo($desde, $hasta, $filtros),
                    'detalle' => $this->ventasService->detalleColeccion($desde, $hasta, $filtros),
                    'etiqueta' => $etiqueta,
                ]
            );
        }

        return view('reportes.ventas', [
            'kpis' => $this->ventasService->kpis($desde, $hasta, $filtros),
            'porUsuario' => $this->ventasService->porUsuario($desde, $hasta, $filtros),
            'porMetodo' => $this->ventasService->porMetodo($desde, $hasta, $filtros),
            'detalle' => $this->ventasService->detalle($desde, $hasta, $filtros, 10, 'pagina_detalle'),
            'usuarios' => User::orderBy('name')->get(['id', 'name']),
            'metodosPago' => $metodosPago,
            'desde' => $desde->toDateString(),
            'hasta' => $hasta->toDateString(),
            'etiqueta' => $etiqueta,
        ]);
    }

    /**
     * Paginación AJAX del detalle de ventas.
     */
    public function ventasSeccion(Request $request, string $seccion): JsonResponse
    {
        abort_unless($seccion === 'detalle', 404);

        $metodosFiltro = array_merge(MetodoPago::where('activo', true)->pluck('codigo')->all(), ['mixto']);
        $datos = $this->validar($request, array_merge(self::REGLAS_DESDE_HASTA, [
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'metodo_pago' => ['nullable', 'string', Rule::in($metodosFiltro)],
            'correlativo' => ['nullable', 'string', 'max:50'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]));

        [$desde, $hasta] = DateRangeFiltro::aplicar($datos['desde'] ?? null, $datos['hasta'] ?? null);
        $filtros = $this->filtrosExtras($request, ['user_id', 'metodo_pago', 'correlativo']);

        return $this->respuestaSeccion('reportes.partials.ventas-detalle', [
            'filas' => $this->ventasService->detalle($desde, $hasta, $filtros, 10, 'page'),
        ]);
    }

    public function lavados(Request $request): View|StreamedResponse|JsonResponse|Response
    {
        $datos = $this->validar($request, array_merge(self::REGLAS_DESDE_HASTA, [
            'tipo_vehiculo_id' => ['nullable', 'integer', 'exists:tipos_vehiculo,id'],
            'servicio_id' => ['nullable', 'integer', 'exists:servicios,id'],
            'trabajador_id' => ['nullable', 'integer', 'exists:trabajadores,id'],
        ]));

        [$desde, $hasta, $etiqueta] = DateRangeFiltro::aplicar($datos['desde'] ?? null, $datos['hasta'] ?? null);
        $filtros = $this->filtrosExtras($request, ['tipo_vehiculo_id', 'servicio_id', 'trabajador_id']);

        if ($request->query('export') === 'csv') {
            return $this->csvService->descargar(
                $this->nombreArchivo('reporte-lavados'),
                ['id', 'fecha', 'cliente', 'placa', 'vehiculo', 'servicios', 'total', 'estado'],
                $this->lavadosService->detalleColeccion($desde, $hasta, $filtros)->map(fn ($l) => [
                    $l->id,
                    $l->fecha?->format('d/m/Y'),
                    $l->cliente?->nombre_completo,
                    $l->vehiculo?->placa,
                    $l->tipoVehiculo?->nombre,
                    $l->servicios
                        ->map(fn ($servicio) => $servicio->nombre.((int) ($servicio->pivot->cantidad ?? 1) > 1 ? ' x'.$servicio->pivot->cantidad : ''))
                        ->implode(' + '),
                    $l->total,
                    $l->estado,
                ])
            );
        }

        if ($request->query('export') === 'pdf') {
            return $this->pdfService->descargar(
                'reportes.pdf.lavados',
                $this->nombreArchivo('reporte-lavados', 'pdf'),
                [
                    'kpis' => $this->lavadosService->kpis($desde, $hasta, $filtros),
                    'porVehiculo' => $this->lavadosService->porVehiculo($desde, $hasta, $filtros),
                    'porServicio' => $this->lavadosService->porServicio($desde, $hasta, $filtros),
                    'porTrabajador' => $this->lavadosService->porTrabajador($desde, $hasta, $filtros),
                    'detalle' => $this->lavadosService->detalleColeccion($desde, $hasta, $filtros),
                    'etiqueta' => $etiqueta,
                ]
            );
        }

        return view('reportes.lavados', [
            'kpis' => $this->lavadosService->kpis($desde, $hasta, $filtros),
            // Cada bloque pagina de forma independiente (10 filas) y solo su
            // propia sección se recarga vía AJAX; por eso cada paginador usa
            // un nombre de página distinto.
            'porVehiculo' => $this->lavadosService->porVehiculoPaginado($desde, $hasta, $filtros, 10, 'pagina_vehiculo'),
            'porServicio' => $this->lavadosService->porServicioPaginado($desde, $hasta, $filtros, 10, 'pagina_servicio'),
            'porTrabajador' => $this->lavadosService->porTrabajadorPaginado($desde, $hasta, $filtros, 10, 'pagina_trabajador'),
            'detalle' => $this->lavadosService->detalle($desde, $hasta, $filtros, 10, 'pagina_detalle'),
            'tiposVehiculo' => TipoVehiculo::orderBy('nombre')->get(['id', 'nombre']),
            'servicios' => Servicio::orderBy('nombre')->get(['id', 'nombre']),
            'trabajadores' => Trabajador::orderBy('nombre')->get(['id', 'nombre', 'apellido_paterno', 'apellido_materno']),
            'desde' => $desde->toDateString(),
            'hasta' => $hasta->toDateString(),
            'etiqueta' => $etiqueta,
        ]);
    }

    /**
     * Devuelve el HTML de una sola sección del reporte de lavados para que el
     * frontend la pagine sin recargar la vista completa.
     *
     * Secciones: vehiculo, servicio, trabajador y detalle (10 filas por página).
     */
    public function lavadosSeccion(Request $request, string $seccion): JsonResponse
    {
        $datos = $this->validar($request, array_merge(self::REGLAS_DESDE_HASTA, [
            'tipo_vehiculo_id' => ['nullable', 'integer', 'exists:tipos_vehiculo,id'],
            'servicio_id' => ['nullable', 'integer', 'exists:servicios,id'],
            'trabajador_id' => ['nullable', 'integer', 'exists:trabajadores,id'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]));

        [$desde, $hasta] = DateRangeFiltro::aplicar($datos['desde'] ?? null, $datos['hasta'] ?? null);
        $filtros = $this->filtrosExtras($request, ['tipo_vehiculo_id', 'servicio_id', 'trabajador_id']);

        if ($seccion === 'detalle') {
            $html = view('reportes.partials.lavados-detalle', [
                'filas' => $this->lavadosService->detalle($desde, $hasta, $filtros, 10, 'page'),
            ])->render();

            return response()->json(['html' => $html]);
        }

        $bloques = [
            'vehiculo' => ['titulo' => 'Por vehículo', 'columna' => 'Placa', 'campo' => 'placa'],
            'servicio' => ['titulo' => 'Por servicio', 'columna' => 'Nombre', 'campo' => 'nombre'],
            'trabajador' => ['titulo' => 'Por trabajador', 'columna' => 'Nombre', 'campo' => 'nombre'],
        ];

        abort_unless(isset($bloques[$seccion]), 404);

        $filas = match ($seccion) {
            'vehiculo' => $this->lavadosService->porVehiculoPaginado($desde, $hasta, $filtros, 10, 'page'),
            'servicio' => $this->lavadosService->porServicioPaginado($desde, $hasta, $filtros, 10, 'page'),
            'trabajador' => $this->lavadosService->porTrabajadorPaginado($desde, $hasta, $filtros, 10, 'page'),
        };

        $html = view('reportes.partials.lavados-agregado', array_merge(
            $bloques[$seccion],
            ['filas' => $filas]
        ))->render();

        return response()->json(['html' => $html]);
    }

    public function cambioAceite(Request $request): View|StreamedResponse|JsonResponse|Response
    {
        $datos = $this->validar($request, array_merge(self::REGLAS_DESDE_HASTA, [
            'trabajador_id' => ['nullable', 'integer', 'exists:trabajadores,id'],
            'producto_id' => ['nullable', 'integer', 'exists:productos,id'],
        ]));

        [$desde, $hasta, $etiqueta] = DateRangeFiltro::aplicar($datos['desde'] ?? null, $datos['hasta'] ?? null);
        $filtros = $this->filtrosExtras($request, ['trabajador_id', 'producto_id']);

        if ($request->query('export') === 'csv') {
            return $this->csvService->descargar(
                $this->nombreArchivo('reporte-cambio-aceite'),
                ['id', 'fecha', 'cliente', 'placa', 'trabajadores', 'productos', 'total', 'estado'],
                $this->cambioAceiteService->detalleColeccion($desde, $hasta, $filtros)->map(fn ($c) => [
                    $c->id,
                    $c->created_at?->format('d/m/Y H:i'),
                    $c->cliente?->nombre_completo,
                    $c->vehiculo?->placa,
                    $c->trabajadores->pluck('nombre_completo')->implode(' + '),
                    $c->productos->pluck('nombre')->implode(' + '),
                    $c->total,
                    $c->estado,
                ])
            );
        }

        if ($request->query('export') === 'pdf') {
            return $this->pdfService->descargar(
                'reportes.pdf.cambio-aceite',
                $this->nombreArchivo('reporte-cambio-aceite', 'pdf'),
                [
                    'kpis' => $this->cambioAceiteService->kpis($desde, $hasta, $filtros),
                    'porProducto' => $this->cambioAceiteService->porProducto($desde, $hasta, $filtros),
                    'porTrabajador' => $this->cambioAceiteService->porTrabajador($desde, $hasta, $filtros),
                    'detalle' => $this->cambioAceiteService->detalleColeccion($desde, $hasta, $filtros),
                    'etiqueta' => $etiqueta,
                ]
            );
        }

        return view('reportes.cambio-aceite', [
            'kpis' => $this->cambioAceiteService->kpis($desde, $hasta, $filtros),
            'porProducto' => $this->cambioAceiteService->porProductoPaginado($desde, $hasta, $filtros, 10, 'pagina_productos'),
            'porTrabajador' => $this->cambioAceiteService->porTrabajadorPaginado($desde, $hasta, $filtros, 10, 'pagina_trabajadores'),
            'detalle' => $this->cambioAceiteService->detalle($desde, $hasta, $filtros, 10, 'pagina_detalle'),
            'trabajadores' => Trabajador::orderBy('nombre')->get(['id', 'nombre', 'apellido_paterno', 'apellido_materno']),
            'productos' => Producto::orderBy('nombre')->get(['id', 'nombre']),
            'desde' => $desde->toDateString(),
            'hasta' => $hasta->toDateString(),
            'etiqueta' => $etiqueta,
        ]);
    }

    /**
     * Paginación AJAX de los agregados del reporte de cambio de aceite:
     * por producto y por trabajador (10 filas).
     */
    public function cambioAceiteSeccion(Request $request, string $seccion): JsonResponse
    {
        $datos = $this->validar($request, array_merge(self::REGLAS_DESDE_HASTA, [
            'trabajador_id' => ['nullable', 'integer', 'exists:trabajadores,id'],
            'producto_id' => ['nullable', 'integer', 'exists:productos,id'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]));

        [$desde, $hasta] = DateRangeFiltro::aplicar($datos['desde'] ?? null, $datos['hasta'] ?? null);
        $filtros = $this->filtrosExtras($request, ['trabajador_id', 'producto_id']);

        return match ($seccion) {
            'productos' => $this->respuestaSeccion('reportes.partials.cambio-aceite-productos', [
                'filas' => $this->cambioAceiteService->porProductoPaginado($desde, $hasta, $filtros, 10, 'page'),
            ]),
            'trabajadores' => $this->respuestaSeccion('reportes.partials.cambio-aceite-trabajadores', [
                'filas' => $this->cambioAceiteService->porTrabajadorPaginado($desde, $hasta, $filtros, 10, 'page'),
            ]),
            'detalle' => $this->respuestaSeccion('reportes.partials.cambio-aceite-detalle', [
                'filas' => $this->cambioAceiteService->detalle($desde, $hasta, $filtros, 10, 'page'),
            ]),
            default => abort(404),
        };
    }

    public function inventario(Request $request): View|StreamedResponse|JsonResponse|Response
    {
        $datos = $this->validar($request, array_merge(self::REGLAS_DESDE_HASTA, [
            'categoria_id' => ['nullable', 'integer', 'exists:categorias,id'],
            'marca_id' => ['nullable', 'integer', 'exists:marcas,id'],
        ]));

        [$desde, $hasta, $etiqueta] = DateRangeFiltro::aplicar($datos['desde'] ?? null, $datos['hasta'] ?? null);
        $filtros = $this->filtrosExtras($request, ['categoria_id', 'marca_id']);
        $top = $this->inventarioService->topPorCantidad($desde, $hasta, $filtros);

        if ($request->query('export') === 'csv') {
            return $this->csvService->descargar(
                $this->nombreArchivo('reporte-inventario'),
                ['producto', 'categoria', 'marca', 'cantidad_vendida', 'ingreso'],
                $top->map(fn ($p) => [$p['nombre'], $p['categoria'], $p['marca'], $p['cantidad'], $p['ingreso']])
            );
        }

        if ($request->query('export') === 'pdf') {
            return $this->pdfService->descargar(
                'reportes.pdf.inventario',
                $this->nombreArchivo('reporte-inventario', 'pdf'),
                [
                    'top' => $top,
                    'stockActual' => $this->inventarioService->stockActual($filtros),
                    'resumenCategorias' => $this->inventarioService->resumenCategorias($desde, $hasta, $filtros),
                    'resumenMarcas' => $this->inventarioService->resumenMarcas($desde, $hasta, $filtros),
                    'etiqueta' => $etiqueta,
                ]
            );
        }

        return view('reportes.inventario', [
            'top' => $top,
            'stockActual' => $this->inventarioService->stockActualPaginado($filtros, 10, 'pagina_stock'),
            'resumenCategorias' => $this->inventarioService->resumenCategorias($desde, $hasta, $filtros),
            'resumenMarcas' => $this->inventarioService->resumenMarcas($desde, $hasta, $filtros),
            'categorias' => Categoria::orderBy('nombre')->get(['id', 'nombre']),
            'marcas' => Marca::orderBy('nombre')->get(['id', 'nombre']),
            'desde' => $desde->toDateString(),
            'hasta' => $hasta->toDateString(),
            'etiqueta' => $etiqueta,
        ]);
    }

    /**
     * Paginación AJAX de una sección del reporte de inventario (10 filas).
     */
    public function inventarioSeccion(Request $request, string $seccion): JsonResponse
    {
        abort_unless($seccion === 'stock', 404);

        $datos = $this->validar($request, array_merge(self::REGLAS_DESDE_HASTA, [
            'categoria_id' => ['nullable', 'integer', 'exists:categorias,id'],
            'marca_id' => ['nullable', 'integer', 'exists:marcas,id'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]));

        $filtros = $this->filtrosExtras($request, ['categoria_id', 'marca_id']);

        return $this->respuestaSeccion('reportes.partials.inventario-stock', [
            'filas' => $this->inventarioService->stockActualPaginado($filtros, 10, 'page'),
        ]);
    }

    public function clientes(Request $request): View|StreamedResponse|JsonResponse|Response
    {
        $datos = $this->validar($request, self::REGLAS_DESDE_HASTA);

        [$desde, $hasta, $etiqueta] = DateRangeFiltro::aplicar($datos['desde'] ?? null, $datos['hasta'] ?? null);

        if ($request->query('export') === 'csv') {
            return $this->csvService->descargar(
                $this->nombreArchivo('reporte-clientes'),
                ['cliente', 'gasto', 'visitas', 'vehiculos', 'lavados', 'cambio_aceite', 'visitas_por_mes'],
                $this->clientesService->topClientes($desde, $hasta)->map(fn ($c) => [
                    $c['nombre'], $c['gasto'], $c['visitas'], $c['vehiculos'], $c['lavados'], $c['cambio_aceite'], $c['visitas_por_mes'],
                ])
            );
        }

        if ($request->query('export') === 'pdf') {
            return $this->pdfService->descargar(
                'reportes.pdf.clientes',
                $this->nombreArchivo('reporte-clientes', 'pdf'),
                [
                    'topClientes' => $this->clientesService->topClientes($desde, $hasta),
                    'topVehiculos' => $this->clientesService->topVehiculos($desde, $hasta),
                    // Colección completa: el PDF no debe depender de la página visible.
                    'frecuencia' => $this->clientesService->detalleColeccion($desde, $hasta),
                    'etiqueta' => $etiqueta,
                ]
            );
        }

        return view('reportes.clientes', [
            'topClientes' => $this->clientesService->topClientes($desde, $hasta),
            'topVehiculos' => $this->clientesService->topVehiculos($desde, $hasta),
            'detalle' => $this->clientesService->detalle($desde, $hasta, 10, 'pagina_frecuencia'),
            'desde' => $desde->toDateString(),
            'hasta' => $hasta->toDateString(),
            'etiqueta' => $etiqueta,
        ]);
    }

    /**
     * Paginación AJAX de una sección del reporte de clientes (10 filas).
     */
    public function clientesSeccion(Request $request, string $seccion): JsonResponse
    {
        abort_unless($seccion === 'frecuencia', 404);

        $datos = $this->validar($request, array_merge(self::REGLAS_DESDE_HASTA, [
            'page' => ['nullable', 'integer', 'min:1'],
        ]));

        [$desde, $hasta] = DateRangeFiltro::aplicar($datos['desde'] ?? null, $datos['hasta'] ?? null);

        return $this->respuestaSeccion('reportes.partials.clientes-frecuencia', [
            'filas' => $this->clientesService->detalle($desde, $hasta, 10, 'page'),
        ]);
    }

    public function caja(Request $request): View|StreamedResponse|JsonResponse|Response
    {
        $datos = $this->validar($request, self::REGLAS_DESDE_HASTA);

        [$desde, $hasta, $etiqueta] = DateRangeFiltro::aplicar($datos['desde'] ?? null, $datos['hasta'] ?? null);

        if ($request->query('export') === 'csv') {
            return $this->csvService->descargar(
                $this->nombreArchivo('reporte-caja'),
                ['caja', 'usuario', 'apertura', 'cierre', 'monto_inicial', 'total_ingresos', 'total_egresos', 'devoluciones', 'balance_final', 'efectivo_esperado', 'efectivo_contado', 'diferencia', 'conciliacion_estado'],
                $this->cajaService->detalle($desde, $hasta, 100000)->getCollection()->map(fn ($c) => [
                    $c['id'], $c['usuario'], $c['fecha_apertura'], $c['fecha_cierre'],
                    $c['monto_inicial'], $c['total_ingresos'], $c['total_egresos'], $c['devoluciones'], $c['balance_final'],
                    $c['efectivo_esperado'], $c['efectivo_contado'], $c['diferencia'], $c['conciliacion_estado'],
                ])
            );
        }

        if ($request->query('export') === 'pdf') {
            return $this->pdfService->descargar(
                'reportes.pdf.caja',
                $this->nombreArchivo('reporte-caja', 'pdf'),
                [
                    'kpis' => $this->cajaService->kpis($desde, $hasta),
                    'detalle' => $this->cajaService->detalle($desde, $hasta, 100000)->getCollection(),
                    'egresos' => $this->cajaService->egresos($desde, $hasta),
                    'egresosPorDescripcion' => $this->cajaService->egresosPorDescripcion($desde, $hasta),
                    'egresosPorCategoria' => $this->cajaService->egresosPorCategoria($desde, $hasta),
                    'etiqueta' => $etiqueta,
                ]
            );
        }

        return view('reportes.caja', [
            'kpis' => $this->cajaService->kpis($desde, $hasta),
            'detalle' => $this->cajaService->detalle($desde, $hasta, 10, 'pagina_balance'),
            'egresos' => $this->cajaService->egresosPaginado($desde, $hasta, 10, 'pagina_egresos'),
            'egresosPorDescripcion' => $this->cajaService->egresosPorDescripcion($desde, $hasta),
            'egresosPorCategoria' => $this->cajaService->egresosPorCategoria($desde, $hasta),
            'desde' => $desde->toDateString(),
            'hasta' => $hasta->toDateString(),
            'etiqueta' => $etiqueta,
        ]);
    }

    /**
     * Paginación AJAX de una sección del reporte de caja (10 filas):
     * balance de jornadas o detalle de egresos.
     */
    public function cajaSeccion(Request $request, string $seccion): JsonResponse
    {
        $datos = $this->validar($request, array_merge(self::REGLAS_DESDE_HASTA, [
            'page' => ['nullable', 'integer', 'min:1'],
        ]));

        [$desde, $hasta] = DateRangeFiltro::aplicar($datos['desde'] ?? null, $datos['hasta'] ?? null);

        return match ($seccion) {
            'balance' => $this->respuestaSeccion('reportes.partials.caja-balance', [
                'filas' => $this->cajaService->detalle($desde, $hasta, 10, 'page'),
            ]),
            'egresos' => $this->respuestaSeccion('reportes.partials.caja-egresos', [
                'filas' => $this->cajaService->egresosPaginado($desde, $hasta, 10, 'page'),
            ]),
            default => abort(404),
        };
    }

    public function personal(Request $request): View|StreamedResponse|JsonResponse|Response
    {
        $datos = $this->validar($request, [
            'mes' => ['nullable', 'date_format:Y-m'],
            'trabajador_id' => ['nullable', 'integer', 'exists:trabajadores,id'],
        ]);

        $mes = $datos['mes'] ?? now()->format('Y-m');
        $trabajadorId = $datos['trabajador_id'] ?? null;
        $resumen = $this->personalService->resumen($mes, $trabajadorId);

        if ($request->query('export') === 'csv') {
            return $this->csvService->descargar(
                $this->nombreArchivo('reporte-personal-'.str_replace('-', '', $mes)),
                ['trabajador', 'pago_diario', 'asistencias', 'porcentaje_asistencia', 'hora_promedio', 'total_pago', 'sin_jornal', 'activo'],
                collect($resumen['trabajadores'])->map(fn ($t) => [
                    $t['nombre'], $t['pago_diario'] ?? 'Sin jornal', $t['asistencias'],
                    $t['porcentaje_asistencia'], $t['hora_promedio'], $t['total_pago'],
                    $t['sin_jornal'] ? 'Sí' : 'No', $t['activo'] ? 'Activo' : 'Inactivo',
                ])
            );
        }

        if ($request->query('export') === 'pdf') {
            return $this->pdfService->descargar(
                'reportes.pdf.personal',
                $this->nombreArchivo('reporte-personal-'.str_replace('-', '', $mes), 'pdf'),
                [
                    'resumen' => $resumen,
                ]
            );
        }

        return view('reportes.personal', [
            'resumen' => $resumen,
            'filas' => $this->personalService->paginarTrabajadores($resumen['trabajadores'], 10, 'pagina_personal'),
            'trabajadores' => $this->personalService->trabajadoresDisponibles(),
            'mes' => $mes,
        ]);
    }

    /**
     * Paginación AJAX de la tabla de trabajadores del reporte de personal.
     */
    public function personalSeccion(Request $request, string $seccion): JsonResponse
    {
        abort_unless($seccion === 'trabajadores', 404);

        $datos = $this->validar($request, [
            'mes' => ['nullable', 'date_format:Y-m'],
            'trabajador_id' => ['nullable', 'integer', 'exists:trabajadores,id'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $mes = $datos['mes'] ?? now()->format('Y-m');
        $resumen = $this->personalService->resumen($mes, $datos['trabajador_id'] ?? null);

        return $this->respuestaSeccion('reportes.partials.personal-trabajadores', [
            'filas' => $this->personalService->paginarTrabajadores($resumen['trabajadores'], 10, 'page'),
        ]);
    }

    public function kardex(Request $request): View|StreamedResponse|JsonResponse|Response
    {
        $datos = $this->validar($request, array_merge(self::REGLAS_DESDE_HASTA, [
            'producto_id' => ['nullable', 'integer', 'exists:productos,id'],
            'tipo' => ['nullable', 'in:entrada,salida'],
        ]));

        [$desde, $hasta, $etiqueta] = DateRangeFiltro::aplicar($datos['desde'] ?? null, $datos['hasta'] ?? null);
        $filtros = $this->filtrosExtras($request, ['producto_id', 'tipo']);

        if ($request->query('export') === 'csv') {
            return $this->csvService->descargar(
                $this->nombreArchivo('reporte-kardex'),
                ['id', 'fecha', 'producto', 'tipo', 'fuente', 'cantidad', 'stock_antes', 'stock_despues', 'usuario'],
                $this->kardexService->detalleColeccion($desde, $hasta, $filtros)->map(fn ($m) => [
                    $m->id,
                    $m->fecha_movimiento?->format('d/m/Y H:i'),
                    $m->producto?->nombre,
                    $m->tipo,
                    $m->fuente,
                    $m->cantidad,
                    $m->stock_antes,
                    $m->stock_despues,
                    $m->usuario?->name,
                ])
            );
        }

        if ($request->query('export') === 'pdf') {
            return $this->pdfService->descargar(
                'reportes.pdf.kardex',
                $this->nombreArchivo('reporte-kardex', 'pdf'),
                [
                    'agregado' => $this->kardexService->agregado($desde, $hasta, $filtros),
                    'detalle' => $this->kardexService->detalleColeccion($desde, $hasta, $filtros),
                    'etiqueta' => $etiqueta,
                ]
            );
        }

        return view('reportes.kardex', [
            'agregado' => $this->kardexService->agregadoPaginado($desde, $hasta, $filtros, 10, 'pagina_agregado'),
            'detalle' => $this->kardexService->detalle($desde, $hasta, $filtros, 10, 'pagina_detalle'),
            'productos' => Producto::orderBy('nombre')->get(['id', 'nombre']),
            'desde' => $desde->toDateString(),
            'hasta' => $hasta->toDateString(),
            'etiqueta' => $etiqueta,
        ]);
    }

    /**
     * Paginación AJAX de las secciones del kardex: agregado por producto y
     * detalle de movimientos (10 filas).
     */
    public function kardexSeccion(Request $request, string $seccion): JsonResponse
    {
        $datos = $this->validar($request, array_merge(self::REGLAS_DESDE_HASTA, [
            'producto_id' => ['nullable', 'integer', 'exists:productos,id'],
            'tipo' => ['nullable', 'in:entrada,salida'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]));

        [$desde, $hasta] = DateRangeFiltro::aplicar($datos['desde'] ?? null, $datos['hasta'] ?? null);
        $filtros = $this->filtrosExtras($request, ['producto_id', 'tipo']);

        return match ($seccion) {
            'agregado' => $this->respuestaSeccion('reportes.partials.kardex-agregado', [
                'filas' => $this->kardexService->agregadoPaginado($desde, $hasta, $filtros, 10, 'page'),
            ]),
            'detalle' => $this->respuestaSeccion('reportes.partials.kardex-detalle', [
                'filas' => $this->kardexService->detalle($desde, $hasta, $filtros, 10, 'page'),
            ]),
            default => abort(404),
        };
    }

    /**
     * Reporte operativo: eficiencia y demanda (tiempos, atenciones/día,
     * trabajadores, servicios, tipos de vehículo, placas y horas pico).
     * Reutiliza filtros, CSV/PDF e impresión del módulo.
     */
    public function operativo(Request $request): View|StreamedResponse|JsonResponse|Response
    {
        $datos = $this->validar($request, self::REGLAS_DESDE_HASTA);

        [$desde, $hasta, $etiqueta] = DateRangeFiltro::aplicar($datos['desde'] ?? null, $datos['hasta'] ?? null);

        if ($request->query('export') === 'csv') {
            return $this->csvService->descargar(
                $this->nombreArchivo('reporte-operativo'),
                ['fecha', 'atenciones', 'vehiculos_unicos'],
                $this->operativoService->filasSerie($desde, $hasta)->map(fn ($f) => [
                    $f['fecha'],
                    $f['atenciones'],
                    $f['vehiculos_unicos'],
                ])
            );
        }

        if ($request->query('export') === 'pdf') {
            return $this->pdfService->descargar(
                'reportes.pdf.operativo',
                $this->nombreArchivo('reporte-operativo', 'pdf'),
                [
                    'kpis' => $this->operativoService->kpis($desde, $hasta),
                    'serie' => $this->operativoService->serieDiaria($desde, $hasta),
                    'tiempos' => $this->operativoService->tiempos($desde, $hasta),
                    'porTrabajador' => $this->operativoService->porTrabajador($desde, $hasta),
                    'porServicio' => $this->operativoService->porServicio($desde, $hasta),
                    'porTipoVehiculo' => $this->operativoService->porTipoVehiculo($desde, $hasta),
                    'topPlacas' => $this->operativoService->topPlacas($desde, $hasta),
                    'porHora' => $this->operativoService->porHora($desde, $hasta),
                    'etiqueta' => $etiqueta,
                ]
            );
        }

        return view('reportes.operativo', [
            'kpis' => $this->operativoService->kpis($desde, $hasta),
            'serie' => $this->operativoService->serieDiaria($desde, $hasta),
            'tiempos' => $this->operativoService->tiempos($desde, $hasta),
            'porTrabajador' => $this->operativoService->porTrabajadorPaginado($desde, $hasta, 10, 'pagina_trabajador'),
            'porServicio' => $this->operativoService->porServicio($desde, $hasta),
            'porTipoVehiculo' => $this->operativoService->porTipoVehiculo($desde, $hasta),
            'topPlacas' => $this->operativoService->topPlacas($desde, $hasta),
            'porHora' => $this->operativoService->porHora($desde, $hasta),
            'desde' => $desde->toDateString(),
            'hasta' => $hasta->toDateString(),
            'etiqueta' => $etiqueta,
        ]);
    }

    /**
     * Paginación AJAX de la tabla de trabajadores del reporte operativo.
     */
    public function operativoSeccion(Request $request, string $seccion): JsonResponse
    {
        abort_unless($seccion === 'trabajador', 404);

        $datos = $this->validar($request, array_merge(self::REGLAS_DESDE_HASTA, [
            'page' => ['nullable', 'integer', 'min:1'],
        ]));

        [$desde, $hasta] = DateRangeFiltro::aplicar($datos['desde'] ?? null, $datos['hasta'] ?? null);

        return $this->respuestaSeccion('reportes.partials.operativo-trabajador', [
            'filas' => $this->operativoService->porTrabajadorPaginado($desde, $hasta, 10, 'page'),
        ]);
    }

    public function vehiculo(Request $request): View|StreamedResponse|JsonResponse|Response
    {
        $datos = $this->validar($request, array_merge(self::REGLAS_DESDE_HASTA, [
            'placa' => ['nullable', 'string', 'max:7', 'regex:/^[A-Z0-9-]{6,7}$/i'],
            'tipo' => ['nullable', 'in:lavado,cambio_aceite'],
        ]));

        [$desde, $hasta, $etiqueta] = DateRangeFiltro::aplicar($datos['desde'] ?? null, $datos['hasta'] ?? null);
        $filtros = $this->filtrosExtras($request, ['tipo']);
        $placa = ! empty($datos['placa']) ? Vehiculo::normalizarPlaca($datos['placa']) : null;
        $vehiculo = $placa ? $this->vehiculoService->buscarVehiculo($placa) : null;

        if ($request->query('export') && ! $vehiculo) {
            throw new HttpResponseException(response()->json([
                'errors' => ['placa' => ['Debe indicar una placa registrada para exportar el historial.']],
            ], 422));
        }

        if ($request->query('export') === 'csv') {
            return $this->csvService->descargar(
                $this->nombreArchivo('reporte-vehiculo-'.$placa),
                ['fecha', 'tipo', 'cliente', 'placa', 'detalle', 'trabajadores', 'total', 'estado'],
                $this->vehiculoService->historial($placa, $desde, $hasta, $filtros)->map(fn ($h) => [
                    $h['fecha'],
                    $h['tipo_etiqueta'],
                    $h['cliente'],
                    $placa,
                    $h['detalle'],
                    $h['trabajadores'],
                    $h['total'],
                    $h['estado'],
                ])
            );
        }

        if ($request->query('export') === 'pdf') {
            return $this->pdfService->descargar(
                'reportes.pdf.vehiculo',
                $this->nombreArchivo('reporte-vehiculo-'.$placa, 'pdf'),
                [
                    'vehiculo' => $vehiculo,
                    'kpis' => $this->vehiculoService->kpis($placa, $desde, $hasta, $filtros),
                    'porServicio' => $this->vehiculoService->porServicio($placa, $desde, $hasta, $filtros),
                    'porProducto' => $this->vehiculoService->porProducto($placa, $desde, $hasta, $filtros),
                    'historial' => $this->vehiculoService->historial($placa, $desde, $hasta, $filtros),
                    'etiqueta' => $etiqueta,
                ]
            );
        }

        return view('reportes.vehiculo', [
            'vehiculo' => $vehiculo,
            'placa' => $placa,
            'kpis' => $vehiculo ? $this->vehiculoService->kpis($placa, $desde, $hasta, $filtros) : null,
            'porServicio' => $vehiculo ? $this->vehiculoService->porServicio($placa, $desde, $hasta, $filtros) : [],
            'porProducto' => $vehiculo ? $this->vehiculoService->porProducto($placa, $desde, $hasta, $filtros) : [],
            'detalle' => $vehiculo
                ? $this->vehiculoService->historialPaginado($placa, $desde, $hasta, $filtros, (int) $request->query('pagina_detalle', 1), 10, 'pagina_detalle')
                : null,
            'desde' => $desde->toDateString(),
            'hasta' => $hasta->toDateString(),
            'etiqueta' => $etiqueta,
        ]);
    }

    /**
     * Paginación AJAX del historial cronológico por vehículo.
     */
    public function vehiculoSeccion(Request $request, string $seccion): JsonResponse
    {
        abort_unless($seccion === 'historial', 404);

        $datos = $this->validar($request, array_merge(self::REGLAS_DESDE_HASTA, [
            'placa' => ['required', 'string', 'max:7', 'regex:/^[A-Z0-9-]{6,7}$/i'],
            'tipo' => ['nullable', 'in:lavado,cambio_aceite'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]));

        [$desde, $hasta] = DateRangeFiltro::aplicar($datos['desde'] ?? null, $datos['hasta'] ?? null);
        $filtros = $this->filtrosExtras($request, ['tipo']);
        $placa = Vehiculo::normalizarPlaca($datos['placa']);
        $vehiculo = $this->vehiculoService->buscarVehiculo($placa);

        abort_unless($vehiculo, 404);

        return $this->respuestaSeccion('reportes.partials.vehiculo-historial', [
            'filas' => $this->vehiculoService->historialPaginado(
                $placa,
                $desde,
                $hasta,
                $filtros,
                (int) $request->query('page', 1),
                10,
                'page'
            ),
        ]);
    }

    public function comprasProveedor(Request $request): View|StreamedResponse|JsonResponse|Response
    {
        $datos = $this->validar($request, array_merge(self::REGLAS_DESDE_HASTA, [
            'proveedor_id' => ['nullable', 'integer', 'exists:proveedores,id'],
            'producto_id' => ['nullable', 'integer', 'exists:productos,id'],
        ]));

        [$desde, $hasta, $etiqueta] = DateRangeFiltro::aplicar($datos['desde'] ?? null, $datos['hasta'] ?? null);
        $filtros = $this->filtrosExtras($request, ['producto_id']);
        $proveedorId = ! empty($datos['proveedor_id']) ? (int) $datos['proveedor_id'] : null;
        $proveedor = $proveedorId ? Proveedor::find($proveedorId) : null;

        if ($request->query('export') === 'csv') {
            if ($proveedor) {
                $filas = $this->comprasService->historialColeccion($proveedor->id, $desde, $hasta, $filtros)
                    ->flatMap(fn ($c) => $c->detalles->map(fn ($d) => [
                        $c->correlativo ?? '—',
                        $c->fecha?->format('d/m/Y'),
                        $c->fecha_recepcion?->format('d/m/Y H:i'),
                        $c->estado,
                        $d->producto?->nombre,
                        $d->cantidad,
                        $d->costo_unitario,
                        $d->subtotal,
                        $c->total,
                    ]));

                return $this->csvService->descargar(
                    $this->nombreArchivo('reporte-compras-proveedor-'.$proveedor->id),
                    ['correlativo', 'fecha', 'recepcion', 'estado', 'producto', 'cantidad', 'costo_unitario', 'subtotal', 'total_compra'],
                    $filas
                );
            }

            return $this->csvService->descargar(
                $this->nombreArchivo('reporte-compras-resumen'),
                ['proveedor', 'ruc', 'compras', 'total', 'ultima_compra'],
                $this->comprasService->resumenProveedores($desde, $hasta)->map(fn ($r) => [
                    $r['razon_social'],
                    $r['ruc'],
                    $r['compras'],
                    $r['total'],
                    $r['ultima_compra'],
                ])
            );
        }

        if ($request->query('export') === 'pdf') {
            return $this->pdfService->descargar(
                'reportes.pdf.compras-proveedor',
                $this->nombreArchivo($proveedor ? 'reporte-compras-proveedor-'.$proveedor->id : 'reporte-compras-resumen', 'pdf'),
                [
                    'proveedor' => $proveedor,
                    'resumen' => $this->comprasService->resumenProveedores($desde, $hasta),
                    'kpis' => $proveedor ? $this->comprasService->kpis($proveedor->id, $desde, $hasta, $filtros) : null,
                    'porProducto' => $proveedor ? $this->comprasService->porProducto($proveedor->id, $desde, $hasta, $filtros) : [],
                    'evolucion' => $proveedor ? $this->comprasService->evolucionPrecios($proveedor->id, $desde, $hasta, $filtros) : [],
                    'historial' => $proveedor ? $this->comprasService->historialColeccion($proveedor->id, $desde, $hasta, $filtros) : collect(),
                    'etiqueta' => $etiqueta,
                ]
            );
        }

        return view('reportes.compras-proveedor', [
            'proveedor' => $proveedor,
            'proveedores' => Proveedor::orderBy('razon_social')->get(['id', 'razon_social']),
            'productos' => Producto::orderBy('nombre')->get(['id', 'nombre']),
            'resumen' => $this->comprasService->resumenProveedores($desde, $hasta),
            'kpis' => $proveedor ? $this->comprasService->kpis($proveedor->id, $desde, $hasta, $filtros) : null,
            'porProducto' => $proveedor ? $this->comprasService->porProductoPaginado($proveedor->id, $desde, $hasta, $filtros, 10, 'pagina_productos') : [],
            'evolucion' => $proveedor ? $this->comprasService->evolucionPreciosPaginado($proveedor->id, $desde, $hasta, $filtros, 10, 'pagina_evolucion') : [],
            'detalle' => $proveedor ? $this->comprasService->historial($proveedor->id, $desde, $hasta, $filtros, 10, 'pagina_detalle') : null,
            'desde' => $desde->toDateString(),
            'hasta' => $hasta->toDateString(),
            'etiqueta' => $etiqueta,
        ]);
    }

    /**
     * Paginación AJAX de los agregados por proveedor: productos frecuentes y
     * evolución de precios (10 filas).
     */
    public function comprasProveedorSeccion(Request $request, string $seccion): JsonResponse
    {
        $datos = $this->validar($request, array_merge(self::REGLAS_DESDE_HASTA, [
            'proveedor_id' => ['required', 'integer', 'exists:proveedores,id'],
            'producto_id' => ['nullable', 'integer', 'exists:productos,id'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]));

        [$desde, $hasta] = DateRangeFiltro::aplicar($datos['desde'] ?? null, $datos['hasta'] ?? null);
        $filtros = $this->filtrosExtras($request, ['producto_id']);
        $proveedorId = (int) $datos['proveedor_id'];

        return match ($seccion) {
            'productos' => $this->respuestaSeccion('reportes.partials.compras-productos', [
                'filas' => $this->comprasService->porProductoPaginado($proveedorId, $desde, $hasta, $filtros, 10, 'page'),
            ]),
            'evolucion' => $this->respuestaSeccion('reportes.partials.compras-evolucion', [
                'filas' => $this->comprasService->evolucionPreciosPaginado($proveedorId, $desde, $hasta, $filtros, 10, 'page'),
            ]),
            'historial' => $this->respuestaSeccion('reportes.partials.compras-historial', [
                'filas' => $this->comprasService->historial($proveedorId, $desde, $hasta, $filtros, 10, 'page'),
            ]),
            default => abort(404),
        };
    }

    /**
     * Renderiza el HTML de una sola sección para la paginación AJAX.
     *
     * @param  array<string, mixed>  $datos
     */
    private function respuestaSeccion(string $vista, array $datos): JsonResponse
    {
        return response()->json(['html' => view($vista, $datos)->render()]);
    }

    /**
     * Valida con reglas inline; si falla y se pidió export=csv o export=pdf
     * responde 422 JSON (para no colgar la descarga).
     *
     * @param  array<int, mixed>  $reglas
     * @return array<string, mixed>
     */
    private function validar(Request $request, array $reglas): array
    {
        $validator = Validator::make($request->query(), $reglas);

        $validator->after(function ($validator) use ($request) {
            $desde = $request->query('desde');
            $hasta = $request->query('hasta');
            $hoy = now()->format('Y-m-d');

            if ($desde && $desde > $hoy) {
                $validator->errors()->add('desde', 'La fecha «desde» no puede ser futura.');
            }

            if ($hasta && $hasta > $hoy) {
                $validator->errors()->add('hasta', 'La fecha «hasta» no puede ser futura.');
            }

            if ($desde && $hasta && $desde > $hasta && ! $validator->errors()->has('desde')) {
                $validator->errors()->add('desde', 'La fecha «desde» no puede ser posterior a «hasta».');
            }
        });

        if ($validator->fails()) {
            if (in_array($request->query('export'), ['csv', 'pdf'], true)) {
                $response = response()->json(['errors' => $validator->errors()], 422);
                throw new HttpResponseException($response);
            }

            throw new ValidationException($validator);
        }

        return $validator->validated();
    }

    /**
     * @param  list<string>  $claves
     * @return array<string, mixed>
     */
    private function filtrosExtras(Request $request, array $claves): array
    {
        return collect($claves)
            ->mapWithKeys(fn ($clave) => [$clave => $request->query($clave)])
            ->filter(fn ($valor) => $valor !== null && $valor !== '')
            ->all();
    }

    private function nombreArchivo(string $base, string $ext = 'csv'): string
    {
        return $base.'-'.now()->format('Ymd-His').'.'.$ext;
    }

    /**
     * Convierte el mapa codigo=>total en etiquetas/datos para los charts doughnut.
     *
     * @param  array<string, float>  $mapa
     * @return array{labels: list<string>, data: list<float>}
     */
    private function chartMetodoPago(array $mapa): array
    {
        $nombres = MetodoPago::pluck('nombre', 'codigo')->all();

        return [
            'labels' => array_map(fn ($codigo) => $nombres[$codigo] ?? ucfirst($codigo), array_keys($mapa)),
            'data' => array_values(array_map(fn ($monto) => round((float) $monto, 2), $mapa)),
        ];
    }
}
