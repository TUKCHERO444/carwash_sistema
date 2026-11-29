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
     * Lista de acciones disponibles para el filtro.
     */
    protected array $acciones = [
        'crear',
        'crear borrador',
        'actualizar',
        'actualizar borrador',
        'eliminar',
        'confirmar',
        'toggle estado',
        'toggle activo',
        'ajustar stock',
        'actualizar ticket',
        'anular venta',
        'registrar devolución',
        'registrar cambio',
        'recibir compra',
        'anular compra',
        'anular compra recibida',
        'abrir caja',
        'cerrar caja',
        'registrar egreso',
        'inicio de sesión',
        'cierre de sesión',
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
            'registro_id' => ['nullable', 'string', 'max:50'],
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:desde'],
            'orden' => ['nullable', 'in:fecha_desc,fecha_asc'],
        ]);

        $filtros = [
            'modulo' => $request->get('modulo'),
            'accion' => $request->get('accion'),
            'usuario_id' => $request->get('usuario_id'),
            'desde' => $request->get('desde'),
            'hasta' => $request->get('hasta'),
            'registro_id' => trim((string) $request->get('registro_id')),
            'orden' => $request->input('orden', 'fecha_desc'),
        ];

        $query = RegistroAuditoria::with('usuario')
            ->when($request->filled('modulo'),
                fn (Builder $q) => $q->where('modulo', $request->string('modulo')->toString()))
            ->when($request->filled('accion'),
                fn (Builder $q) => $q->where('accion', $request->string('accion')->toString()))
            ->when($request->filled('usuario_id'),
                fn (Builder $q) => $q->where('usuario_id', $request->integer('usuario_id')))
            ->when($filtros['registro_id'] !== '',
                fn (Builder $q) => $q->where('auditable_id', $filtros['registro_id']));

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
            'acciones' => $this->acciones,
            'usuarios' => User::orderBy('name')->pluck('name', 'id'),
        ]);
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
