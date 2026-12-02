<?php

namespace App\Http\Controllers;

use App\Models\RegistroAuditoria;
use App\Models\User;
use App\Support\FiltrosListado;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class AccionesAuditoriaController extends Controller
{
    /**
     * Lista de módulos disponibles para el filtro.
     */
    protected array $modulos = [
        'usuarios' => 'Usuarios',
        'roles' => 'Roles',
        'trabajadores' => 'Trabajadores',
        'productos' => 'Productos',
        'categorias' => 'Categorías',
        'marcas' => 'Marcas',
        'servicios' => 'Servicios',
        'tipos-vehiculo' => 'Tipos de vehículo',
        'clientes' => 'Clientes',
        'vehiculos' => 'Vehículos',
        'ventas' => 'Ventas',
        'cambio_aceite' => 'Cambio de aceite',
        'lavados' => 'Lavados',
        'caja' => 'Caja',
        'compras' => 'Compras',
        'ajustes' => 'Ajustes',
        'sesiones' => 'Sesiones',
    ];

    /**
     * Acciones que puede generar cada módulo. Se usa para que el filtro de
     * acciones muestre solo las que corresponden al módulo elegido.
     *
     * @var array<string, list<string>>
     */
    private const ACCIONES_POR_MODULO = [
        'usuarios' => ['crear', 'actualizar', 'eliminar', 'toggle activo', 'asignar rol'],
        'roles' => ['crear', 'actualizar', 'eliminar', 'asignar permisos'],
        'trabajadores' => ['crear', 'actualizar', 'eliminar', 'toggle estado'],
        'productos' => ['crear', 'actualizar', 'eliminar', 'toggle estado', 'ajustar stock'],
        'categorias' => ['crear', 'actualizar', 'eliminar'],
        'marcas' => ['crear', 'actualizar', 'eliminar'],
        'servicios' => ['crear', 'actualizar', 'eliminar', 'toggle estado'],
        'tipos-vehiculo' => ['crear', 'actualizar', 'eliminar'],
        'clientes' => ['crear', 'actualizar', 'eliminar'],
        'vehiculos' => ['crear', 'actualizar', 'eliminar'],
        'ventas' => ['crear', 'anular venta', 'registrar devolución', 'registrar cambio', 'anular devolución', 'eliminar'],
        'cambio_aceite' => ['crear', 'actualizar', 'confirmar', 'actualizar ticket', 'eliminar'],
        'lavados' => ['crear', 'actualizar', 'confirmar', 'actualizar ticket', 'eliminar'],
        'caja' => ['abrir caja', 'cerrar caja', 'registrar egreso', 'actualizar'],
        'compras' => [
            'crear', 'actualizar', 'eliminar',
            'crear borrador', 'actualizar borrador',
            'recibir compra', 'anular compra', 'anular compra recibida',
        ],
        'ajustes' => ['crear ajuste'],
        'sesiones' => ['inicio de sesión', 'cierre de sesión'],
    ];

    /**
     * Listado paginado de acciones de auditoría con filtros.
     */
    public function index(Request $request): View
    {
        $request->validate([
            'modulo' => ['nullable', 'string', 'max:50'],
            'accion' => ['nullable', 'string', 'max:60'],
            'usuario_id' => ['nullable', 'integer', 'min:1'],
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:desde'],
            'orden' => ['nullable', 'in:fecha_desc,fecha_asc'],
        ]);

        $modulo = $request->string('modulo')->toString();
        $acciones = $this->accionesPara($modulo);
        $accion = $request->string('accion')->toString();
        $accion = in_array($accion, $acciones, true) ? $accion : '';

        $filtros = [
            'modulo' => $modulo !== '' ? $modulo : null,
            'accion' => $accion !== '' ? $accion : null,
            'usuario_id' => $request->get('usuario_id'),
            'desde' => $request->get('desde'),
            'hasta' => $request->get('hasta'),
            'orden' => $request->input('orden', 'fecha_desc'),
        ];

        $query = RegistroAuditoria::with('usuario')
            ->when($filtros['modulo'] !== null,
                fn (Builder $q) => $q->where('modulo', $filtros['modulo']))
            ->when($filtros['accion'] !== null,
                fn (Builder $q) => $q->where('accion', $filtros['accion']))
            ->when($request->filled('usuario_id'),
                fn (Builder $q) => $q->where('usuario_id', $request->integer('usuario_id')));

        $query = FiltrosListado::rangoFechas($query, $request, 'fecha_movimiento');

        $registros = FiltrosListado::orden(
            $query,
            $request->input('orden'),
            [
                'fecha_desc' => fn (Builder $q) => $q->orderByDesc('fecha_movimiento')->orderByDesc('id'),
                'fecha_asc' => fn (Builder $q) => $q->orderBy('fecha_movimiento')->orderBy('id'),
            ],
            'fecha_desc'
        )->paginate(10)->withQueryString();

        return view('auditoria.acciones.index', [
            'registros' => $registros,
            'filtros' => $filtros,
            'modulos' => $this->modulos,
            'acciones' => $acciones,
            'usuarios' => User::orderBy('name')->pluck('name', 'id'),
        ]);
    }

    /**
     * Acciones disponibles para el módulo seleccionado; sin módulo, todas.
     *
     * @return list<string>
     */
    private function accionesPara(string $modulo): array
    {
        if ($modulo !== '' && isset(self::ACCIONES_POR_MODULO[$modulo])) {
            return self::ACCIONES_POR_MODULO[$modulo];
        }

        return array_values(array_unique(array_merge(...array_values(self::ACCIONES_POR_MODULO))));
    }

    /**
     * Detalle de un registro de auditoría con sus datos antes/después.
     */
    public function show(RegistroAuditoria $registroAuditoria): View
    {
        $registroAuditoria->load('usuario', 'auditable');

        return view('auditoria.acciones.show', compact('registroAuditoria'));
    }
}
