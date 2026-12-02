<?php

namespace App\Services;

use App\Models\AjusteInventario;
use App\Models\Asistencia;
use App\Models\Caja;
use App\Models\CajaConciliacion;
use App\Models\CambioAceite;
use App\Models\CambioProducto;
use App\Models\Carrito;
use App\Models\CarritoItem;
use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Compra;
use App\Models\CompraPago;
use App\Models\DetalleAjusteInventario;
use App\Models\DetalleCompra;
use App\Models\DetalleDevolucionVenta;
use App\Models\DetalleServicio;
use App\Models\DetalleVenta;
use App\Models\DevolucionVenta;
use App\Models\EgresoCaja;
use App\Models\Lavado;
use App\Models\Marca;
use App\Models\MetodoPago;
use App\Models\MovimientoKardex;
use App\Models\Producto;
use App\Models\RegistroAuditoria;
use App\Models\Servicio;
use App\Models\Sitio\EquipoWeb;
use App\Models\Sitio\SitioAjuste;
use App\Models\Sitio\SitioMedio;
use App\Models\Sitio\SitioPagina;
use App\Models\TipoVehiculo;
use App\Models\Trabajador;
use App\Models\User;
use App\Models\Vehiculo;
use App\Models\Venta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

class AuditService
{
    /**
     * Módulos cuyo CRUD se registra automáticamente (observers).
     */
    public const AUDITABLE = [
        User::class,
        Role::class,
        Trabajador::class,
        Asistencia::class,
        Producto::class,
        Categoria::class,
        SitioPagina::class,
        SitioAjuste::class,
        SitioMedio::class,
        EquipoWeb::class,
        Marca::class,
        Servicio::class,
        TipoVehiculo::class,
        MetodoPago::class,
        Cliente::class,
        Vehiculo::class,
        Venta::class,
        DevolucionVenta::class,
        CambioAceite::class,
        Lavado::class,
        Caja::class,
        EgresoCaja::class,
        CajaConciliacion::class,
        Compra::class,
        CompraPago::class,
        AjusteInventario::class,
        Carrito::class,
        CarritoItem::class,
    ];

    /**
     * Modelos que NUNCA se auditan (pivotes, el propio kardex y la auditoría).
     */
    public const EXCLUIDOS = [
        DetalleVenta::class,
        DetalleDevolucionVenta::class,
        CambioProducto::class,
        LavadoTrabajador::class,
        DetalleServicio::class,
        DetalleCompra::class,
        DetalleAjusteInventario::class,
        MovimientoKardex::class,
        RegistroAuditoria::class,
    ];

    /**
     * Columnas sensibles que no deben persistirse en la auditoría.
     */
    public const SENSIBLES = [
        'password',
        'remember_token',
    ];

    /**
     * Etiqueta de negocio pendiente para el próximo evento Eloquent.
     */
    protected ?string $accionAnotada = null;

    /**
     * Modelo al que se limita la etiqueta pendiente (opcional).
     */
    protected ?string $modeloAnotado = null;

    /**
     * Id del modelo al que se limita la etiqueta pendiente (opcional).
     */
    protected int|string|null $modeloAnotadoId = null;

    /**
     * Mapeo clase -> nombre legible de módulo.
     */
    protected array $modulos = [
        User::class => 'usuarios',
        Role::class => 'roles',
        Trabajador::class => 'trabajadores',
        Asistencia::class => 'asistencias',
        Producto::class => 'productos',
        Categoria::class => 'categorias',
        Marca::class => 'marcas',
        Servicio::class => 'servicios',
        TipoVehiculo::class => 'tipos-vehiculo',
        MetodoPago::class => 'metodos-pago',
        Cliente::class => 'clientes',
        Vehiculo::class => 'vehiculos',
        Venta::class => 'ventas',
        DevolucionVenta::class => 'ventas',
        CambioAceite::class => 'cambio_aceite',
        Lavado::class => 'lavados',
        Caja::class => 'caja',
        EgresoCaja::class => 'caja',
        CajaConciliacion::class => 'caja',
        Compra::class => 'compras',
        CompraPago::class => 'compras',
        AjusteInventario::class => 'ajustes',
        Carrito::class => 'cuenta',
        CarritoItem::class => 'cuenta',
    ];

    /**
     * Define la etiqueta de negocio para la próxima acción Eloquent (una sola vez).
     *
     * Si se indica un modelo, la etiqueta solo se consume cuando el evento
     * corresponde a ese modelo (y opcionalmente a ese id). Así una anotación
     * no puede perderse en un evento intermedio de otro modelo.
     */
    public function anotarAccion(string $accion, ?string $modelo = null, int|string|null $modeloId = null): void
    {
        $this->accionAnotada = $accion;
        $this->modeloAnotado = $modelo;
        $this->modeloAnotadoId = $modeloId;
    }

    /**
     * Consume (y limpia) la etiqueta de negocio pendiente.
     */
    public function consumirAccionAnotada(?Model $modelo = null): ?string
    {
        if ($this->accionAnotada === null) {
            return null;
        }

        if ($this->modeloAnotado !== null) {
            if ($modelo === null || get_class($modelo) !== $this->modeloAnotado) {
                return null;
            }

            if ($this->modeloAnotadoId !== null && (string) $modelo->getKey() !== (string) $this->modeloAnotadoId) {
                return null;
            }
        }

        $accion = $this->accionAnotada;
        $this->reiniciarContexto();

        return $accion;
    }

    /**
     * Limpia el contexto pendiente (p. ej. al finalizar la request).
     */
    public function reiniciarContexto(): void
    {
        $this->accionAnotada = null;
        $this->modeloAnotado = null;
        $this->modeloAnotadoId = null;
    }

    /**
     * ¿Debe auditarse el modelo dado?
     */
    public function esAuditable(Model $modelo): bool
    {
        if (in_array(get_class($modelo), self::EXCLUIDOS, true)) {
            return false;
        }

        return in_array(get_class($modelo), self::AUDITABLE, true);
    }

    /**
     * Nombre legible de módulo para un modelo (o fallback).
     */
    public function moduloDe(Model $modelo, ?string $modulo = null): string
    {
        return $modulo ?? ($this->modulos[get_class($modelo)] ?? class_basename($modelo));
    }

    /**
     * Filtra atributos sensibles y vacíos para persistir en la auditoría.
     */
    public function filtrarAtributos(array $atributos): array
    {
        foreach (self::SENSIBLES as $columna) {
            unset($atributos[$columna]);
        }

        return $atributos;
    }

    /**
     * Registra una acción de auditoría de forma directa y atómica.
     *
     * @param  Model  $modelo  Modelo auditado (o su instancia).
     * @param  string  $accion  Nombre de la acción.
     * @param  array|null  $antes  Valores previos (campos que cambiaron).
     * @param  array|null  $despues  Valores posteriores (campos que cambiaron).
     * @param  string|null  $modulo  Nombre de módulo (opcional, se deduce del modelo).
     * @param  int|null  $actorId  Quien ejecuta (opcional; por defecto auth()->id()).
     *                             Obligatorio en flujos guest (registro, recuperación),
     *                             donde no hay sesión: se registra el propio titular.
     */
    public function registrar(
        Model $modelo,
        string $accion,
        ?array $antes = null,
        ?array $despues = null,
        ?string $modulo = null,
        ?int $actorId = null
    ): void {
        if (! $this->esAuditable($modelo)) {
            return;
        }

        $contexto = $this->contextoCliente();

        DB::table('registros_auditoria')->insert([
            'modulo' => $this->moduloDe($modelo, $modulo),
            'accion' => $accion,
            'auditable_type' => get_class($modelo),
            'auditable_id' => $modelo->getKey(),
            'datos_antes' => $antes === null ? null : json_encode($this->filtrarAtributos($antes)),
            'datos_despues' => $despues === null ? null : json_encode($this->filtrarAtributos($despues)),
            'usuario_id' => $actorId ?? auth()->id(),
            'ip_address' => $contexto['ip_address'],
            'user_agent' => $contexto['user_agent'],
            'fecha_movimiento' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Contexto de red de la petición actual, si existe.
     *
     * @return array{ip_address: string|null, user_agent: string|null}
     */
    private function contextoCliente(): array
    {
        if (! app()->bound('request')) {
            return ['ip_address' => null, 'user_agent' => null];
        }

        $request = request();

        return [
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ];
    }

    /**
     * Registra una acción de sesión (inicio/cierre) sobre un usuario autenticado.
     */
    public function registrarSesion(User $user, string $accion, ?int $actorId = null): void
    {
        $this->registrar($user, $accion, null, null, 'sesiones', $actorId);
    }
}
