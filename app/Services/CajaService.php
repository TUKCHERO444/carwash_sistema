<?php

namespace App\Services;

use App\Models\Caja;
use App\Models\CajaConciliacion;
use App\Models\CambioAceite;
use App\Models\EgresoCaja;
use App\Models\Lavado;
use App\Models\MetodoPago;
use App\Models\Venta;
use Illuminate\Support\Facades\DB;

class CajaService
{
    /**
     * Monto máximo permitido de dinero dentro de la caja (apertura y arqueo).
     *
     * Se aplica al monto inicial con el que se abre la caja y al efectivo
     * contado durante el cierre. Es una regla de seguridad operativa: por
     * encima de este límite el efectivo debe resguardarse fuera de la caja.
     */
    public const LIMITE_MONTO_CAJA = 10000.0;

    /**
     * Medios de pago admitidos para un egreso de caja.
     *
     * El controlador valida los que puede elegir el usuario; esta lista protege
     * también las llamadas directas al servicio (compras, notas de crédito) y
     * mantiene el mismo comportamiento en MySQL y SQLite, donde el CHECK de la
     * migración no siempre se aplica.
     */
    public const TIPOS_PAGO_EGRESO = ['efectivo', 'yape', 'transferencia', 'tarjeta'];

    /**
     * Obtiene la caja actualmente abierta, o null si no existe ninguna.
     */
    public function getCajaActiva(): ?Caja
    {
        return Caja::abierta()->first();
    }

    /**
     * Abre una nueva caja con el monto inicial dado.
     * Usa una transacción con lockForUpdate para garantizar unicidad de caja abierta.
     *
     * @throws \RuntimeException si ya existe una caja abierta o el monto
     *                           inicial supera el límite permitido.
     */
    public function abrirCaja(float $montoInicial, int $userId): Caja
    {
        if (round($montoInicial, 2) > self::LIMITE_MONTO_CAJA) {
            throw new \RuntimeException($this->mensajeLimite('El monto inicial'));
        }

        return DB::transaction(function () use ($montoInicial, $userId) {
            // Lock pesimista para evitar race conditions en aperturas simultáneas
            $cajaExistente = Caja::where('estado', 'abierta')->lockForUpdate()->first();

            if ($cajaExistente) {
                throw new \RuntimeException('Ya existe una caja abierta.');
            }

            return Caja::create([
                'user_id' => $userId,
                'estado' => 'abierta',
                'monto_inicial' => $montoInicial,
                'fecha_apertura' => now(),
                'fecha_cierre' => null,
            ]);
        });
    }

    /**
     * Cierra la caja dada, registrando la fecha y hora de cierre.
     *
     * @throws \RuntimeException si la caja ya está cerrada.
     */
    public function cerrarCaja(Caja $caja): Caja
    {
        if ($caja->estado === 'cerrada') {
            throw new \RuntimeException('La caja ya está cerrada.');
        }

        $caja->update([
            'estado' => 'cerrada',
            'fecha_cierre' => now(),
        ]);

        return $caja->fresh();
    }

    /**
     * Calcula el efectivo físico esperado en la caja.
     *
     * Solo representa dinero en efectivo: monto inicial + ingresos en
     * efectivo − egresos en efectivo. Yape/Izipay/transferencia/tarjeta no
     * son dinero físico y no se incluyen. Reutiliza `calcularResumen` para
     * no duplicar la consolidación de ingresos por método de pago.
     */
    public function calcularEfectivoEsperado(Caja $caja): float
    {
        $resumen = $this->calcularResumen($caja);

        $egresosEfectivo = (float) EgresoCaja::where('caja_id', $caja->id)
            ->where('tipo_pago', 'efectivo')
            ->sum('monto');

        return round((float) $caja->monto_inicial + $resumen['monto_efectivo'] - $egresosEfectivo, 2);
    }

    /**
     * Calcula el efectivo esperado por cada medio de pago digital de la caja.
     *
     * Solo incluye métodos con `es_efectivo = false` y monto esperado mayor a
     * cero. La clave es el id del método (lo que se persiste en
     * `caja_conciliaciones`) y el valor incluye código, nombre y esperado.
     *
     * @return array<int, array{codigo:string, nombre:string, esperado:float}>
     */
    public function calcularEsperadoPorMetodo(Caja $caja): array
    {
        $resumen = $this->calcularResumen($caja);
        $metodos = MetodoPago::where('es_efectivo', false)
            ->get(['id', 'codigo', 'nombre'])
            ->keyBy('codigo');

        $esperados = [];
        foreach ($resumen['por_metodo'] as $codigo => $monto) {
            $metodo = $metodos->get($codigo);
            if (! $metodo) {
                continue;
            }

            $esperado = round((float) $monto, 2);
            if ($esperado <= 0) {
                continue;
            }

            $esperados[(int) $metodo->id] = [
                'codigo' => (string) $metodo->codigo,
                'nombre' => (string) $metodo->nombre,
                'esperado' => $esperado,
            ];
        }

        return $esperados;
    }

    /**
     * Registra y congela el conteo declarado de una caja abierta.
     *
     * Es el paso ciego del cierre: se guarda el efectivo contado antes de
     * calcular o revelar el esperado. Una vez declarado, el conteo no puede
     * modificarse (solo un usuario con `ver-resumen-caja` puede recontar al
     * cerrar y el valor original queda para auditoría).
     *
     * @throws \RuntimeException si la caja está cerrada, ya tiene conteo o
     *                           supera el límite permitido.
     */
    public function registrarConteo(Caja $caja, float $efectivoContado, int $userId): Caja
    {
        if (round($efectivoContado, 2) > self::LIMITE_MONTO_CAJA) {
            throw new \RuntimeException($this->mensajeLimite('El efectivo contado'));
        }

        return DB::transaction(function () use ($caja, $efectivoContado, $userId) {
            $caja = Caja::where('id', $caja->id)->lockForUpdate()->firstOrFail();

            if ($caja->estado === 'cerrada') {
                throw new \RuntimeException('La caja ya está cerrada.');
            }

            if ($caja->conteo_user_id !== null) {
                throw new \RuntimeException('El conteo ya fue declarado y no se puede modificar.');
            }

            $caja->update([
                'conteo_declarado' => round($efectivoContado, 2),
                'conteo_user_id' => $userId,
                'fecha_conteo' => now(),
            ]);

            return $caja->fresh();
        });
    }

    /**
     * Cierra la caja registrando el arqueo en la misma transacción.
     *
     * El esperado se calcula dentro de la transacción (nunca se confía en
     * valores del cliente) y la diferencia es `contado − esperado`. Una
     * diferencia no bloquea el cierre, pero queda registrada. Una caja
     * cerrada no admite modificar su arqueo (no existen rutas de edición y
     * este método rechaza cajas cerradas).
     *
     * Si `$efectivoContado` es null se usa el conteo declarado previamente
     * (cierre ciego). La conciliación digital es opcional y no bloquea.
     *
     * @param  array<int, float|string|null>  $conciliacion  confirmado por id de método
     *
     * @throws \RuntimeException si la caja ya está cerrada o no hay conteo.
     */
    public function cerrarConArqueo(
        Caja $caja,
        ?float $efectivoContado = null,
        ?string $observacion = null,
        ?int $userId = null,
        array $conciliacion = []
    ): Caja {
        if ($efectivoContado !== null && round($efectivoContado, 2) > self::LIMITE_MONTO_CAJA) {
            throw new \RuntimeException($this->mensajeLimite('El efectivo contado'));
        }

        return DB::transaction(function () use ($caja, $efectivoContado, $observacion, $userId, $conciliacion) {
            $caja = Caja::where('id', $caja->id)->lockForUpdate()->firstOrFail();

            if ($caja->estado === 'cerrada') {
                throw new \RuntimeException('La caja ya está cerrada.');
            }

            $contado = $efectivoContado !== null
                ? round($efectivoContado, 2)
                : ($caja->conteo_declarado !== null
                    ? round((float) $caja->conteo_declarado, 2)
                    : ($caja->efectivo_contado !== null ? round((float) $caja->efectivo_contado, 2) : null));

            if ($contado === null) {
                throw new \RuntimeException('Debe registrar el efectivo contado antes de cerrar la caja.');
            }

            $esperado = $this->calcularEfectivoEsperado($caja);
            $esperadosPorMetodo = $this->calcularEsperadoPorMetodo($caja);
            $estado = $this->sincronizarConciliacion(
                $caja,
                $esperadosPorMetodo,
                $conciliacion,
                $userId ?? (int) auth()->id()
            );

            $caja->update([
                'estado' => 'cerrada',
                'fecha_cierre' => now(),
                'efectivo_esperado' => $esperado,
                'efectivo_contado' => $contado,
                'diferencia' => round($contado - $esperado, 2),
                'arqueo_user_id' => $userId ?? auth()->id(),
                'fecha_arqueo' => now(),
                'observacion_arqueo' => $observacion,
                'conciliacion_estado' => $estado,
            ]);

            return $caja->fresh();
        });
    }

    /**
     * Registra la conciliación digital de una caja cerrada pendiente.
     *
     * No toca el arqueo de efectivo. Solo aplica a cajas `pendiente` (o
     * legadas sin estado) y deja la caja `conciliada` cuando todos los
     * métodos con esperado tienen confirmado.
     *
     * @param  array<int, float|string|null>  $conciliacion
     *
     * @throws \RuntimeException si la caja no está cerrada, ya está
     *                           conciliada o no tiene medios digitales.
     */
    public function conciliarCaja(Caja $caja, array $conciliacion, int $userId): Caja
    {
        return DB::transaction(function () use ($caja, $conciliacion, $userId) {
            $caja = Caja::where('id', $caja->id)->lockForUpdate()->firstOrFail();

            if ($caja->estado !== 'cerrada') {
                throw new \RuntimeException('Solo se puede conciliar una caja cerrada.');
            }

            if (! in_array($caja->conciliacion_estado, [null, 'pendiente'], true)) {
                throw new \RuntimeException('La conciliación de esta caja ya está cerrada.');
            }

            $esperadosPorMetodo = $this->calcularEsperadoPorMetodo($caja);

            if ($esperadosPorMetodo === []) {
                throw new \RuntimeException('La caja no tiene medios digitales por conciliar.');
            }

            $estado = $this->sincronizarConciliacion($caja, $esperadosPorMetodo, $conciliacion, $userId);

            $caja->update(['conciliacion_estado' => $estado]);

            return $caja->fresh();
        });
    }

    /**
     * Estado de conciliación según los métodos esperados y los confirmados.
     *
     * @param  array<int, array{esperado:float}>  $esperados  keyed por id de método
     * @param  array<int, int>  $confirmados  ids de método con confirmado registrado
     */
    public function estadoConciliacion(array $esperados, array $confirmados): string
    {
        if ($esperados === []) {
            return 'no_aplica';
        }

        $idsEsperados = array_map('intval', array_keys($esperados));
        $idsConfirmados = array_map('intval', $confirmados);

        return array_diff($idsEsperados, $idsConfirmados) === [] ? 'conciliada' : 'pendiente';
    }

    /**
     * Persiste las filas de conciliación y devuelve el estado resultante.
     *
     * @param  array<int, array{codigo:string, nombre:string, esperado:float}>  $esperados
     * @param  array<int, float|string|null>  $lineas
     *
     * @throws \RuntimeException si un confirmado supera el límite de caja.
     */
    private function sincronizarConciliacion(Caja $caja, array $esperados, array $lineas, int $userId): string
    {
        foreach ($esperados as $metodoId => $data) {
            if (! array_key_exists($metodoId, $lineas)) {
                continue;
            }

            $valor = $lineas[$metodoId];
            if ($valor === null || $valor === '') {
                continue;
            }

            $confirmado = round((float) $valor, 2);

            if ($confirmado > self::LIMITE_MONTO_CAJA) {
                throw new \RuntimeException($this->mensajeLimite('El monto confirmado'));
            }

            CajaConciliacion::updateOrCreate(
                ['caja_id' => $caja->id, 'metodo_pago_id' => $metodoId],
                [
                    'esperado' => $data['esperado'],
                    'confirmado' => $confirmado,
                    'diferencia' => round($confirmado - $data['esperado'], 2),
                    'user_id' => $userId,
                ]
            );
        }

        // El estado mira todas las filas guardadas: conciliar por partes debe
        // acumular, no reiniciar los métodos ya confirmados.
        $confirmados = CajaConciliacion::where('caja_id', $caja->id)
            ->pluck('metodo_pago_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        return $this->estadoConciliacion($esperados, $confirmados);
    }

    /**
     * Registra un egreso manual en la caja activa.
     *
     * @param  Caja  $caja  La caja a la que se asocia el egreso.
     * @param  array  $data  Debe contener: monto, descripcion, tipo_pago.
     *                       Opcionalmente: categoria, trabajador_id, user_id
     *                       (si no se pasa, se usa el usuario autenticado).
     *                       La clasificación no altera el impacto financiero.
     *
     * @throws \RuntimeException si la caja está cerrada.
     */
    public function registrarEgreso(Caja $caja, array $data): EgresoCaja
    {
        if ($caja->estado === 'cerrada') {
            throw new \RuntimeException('No se pueden registrar egresos en una caja cerrada.');
        }

        $tipoPago = (string) ($data['tipo_pago'] ?? '');

        if (! in_array($tipoPago, self::TIPOS_PAGO_EGRESO, true)) {
            throw new \InvalidArgumentException("Tipo de pago no válido: {$tipoPago}");
        }

        return EgresoCaja::create([
            'caja_id' => $caja->id,
            'devolucion_id' => $data['devolucion_id'] ?? null,
            'monto' => $data['monto'],
            'descripcion' => $data['descripcion'],
            'tipo_pago' => $tipoPago,
            'categoria' => $data['categoria'] ?? null,
            'trabajador_id' => $data['trabajador_id'] ?? null,
            'user_id' => $data['user_id'] ?? auth()->id(),
        ]);
    }

    /**
     * Asocia una transacción existente (venta, cambio_aceite o ingreso) a la caja dada.
     *
     * @param  string  $tipo  Tipo de transacción: 'venta', 'cambio_aceite' o 'ingreso'.
     * @param  int  $transaccionId  ID del registro a asociar.
     * @param  Caja  $caja  La caja a la que se asocia la transacción.
     *
     * @throws \RuntimeException si la caja está cerrada o el tipo no es válido.
     */
    public function asociarTransaccion(string $tipo, int $transaccionId, Caja $caja): void
    {
        if ($caja->estado === 'cerrada') {
            throw new \RuntimeException('No se pueden asociar transacciones a una caja cerrada.');
        }

        $modelo = match ($tipo) {
            'venta' => Venta::class,
            'cambio_aceite' => CambioAceite::class,
            'ingreso' => Lavado::class,
            default => throw new \InvalidArgumentException("Tipo de transacción inválido: {$tipo}"),
        };

        $modelo::where('id', $transaccionId)->update(['caja_id' => $caja->id]);
    }

    /**
     * Calcula los totales mínimos de una caja.
     *
     * Es la variante segura para el panel operativo: no carga relaciones ni
     * distribuye ingresos por método de pago.
     *
     * @return array{
     *   total_ingresos: float,
     *   total_egresos: float,
     *   total_ventas: float,
     *   total_cambios: float,
     *   total_ingresos_vehiculares: float,
     * }
     */
    public function calcularTotales(Caja $caja): array
    {
        $cajaId = $caja->id;

        $totalVentas = (float) Venta::where('caja_id', $cajaId)->sum('total');
        $totalCambios = (float) CambioAceite::where('caja_id', $cajaId)->sum('total');
        $totalIngresosVehiculares = (float) Lavado::where('caja_id', $cajaId)
            ->where('estado', 'confirmado')
            ->sum('total');
        $totalEgresos = (float) EgresoCaja::where('caja_id', $cajaId)->sum('monto');

        return [
            'total_ingresos' => $totalVentas + $totalCambios + $totalIngresosVehiculares,
            'total_egresos' => $totalEgresos,
            'total_ventas' => $totalVentas,
            'total_cambios' => $totalCambios,
            'total_ingresos_vehiculares' => $totalIngresosVehiculares,
        ];
    }

    /**
     * Calcula el resumen financiero de la caja.
     *
     * Fórmula:
     *   total_ingresos = SUM(ventas.total) + SUM(cambio_aceites.total) + SUM(ingresos.total WHERE estado='confirmado')
     *   total_egresos  = SUM(egresos_caja.monto)
     *   balance_final  = monto_inicial + total_ingresos - total_egresos
     *
     * También calcula la distribución por método de pago para cada fuente de ingreso.
     *
     * @return array{
     *   total_ingresos: float,
     *   total_egresos: float,
     *   balance_final: float,
     *   monto_efectivo: float,
     *   monto_yape: float,
     *   monto_izipay: float,
     *   por_metodo: array<string, float>,
     * }
     */
    public function calcularResumen(Caja $caja): array
    {
        $totales = $this->calcularTotales($caja);
        $cajaId = $caja->id;

        $totalVentas = $totales['total_ventas'];
        $totalCambios = $totales['total_cambios'];
        $totalIngresos = $totales['total_ingresos_vehiculares'];
        $totalIngresosCaja = $totales['total_ingresos'];
        $totalEgresos = $totales['total_egresos'];

        // Balance final
        $balanceFinal = (float) $caja->monto_inicial + $totalIngresosCaja - $totalEgresos;

        // Distribución por método de pago desde las líneas (ventas + cambios + lavados confirmados).
        $porMetodo = [];
        $codigosEfectivo = MetodoPago::where('es_efectivo', true)->pluck('codigo')->all();

        $fuentes = [
            Venta::where('caja_id', $cajaId)->with('pagos.metodoPago')->get(),
            CambioAceite::where('caja_id', $cajaId)->with('pagos.metodoPago')->get(),
            Lavado::where('caja_id', $cajaId)->where('estado', 'confirmado')->with('pagos.metodoPago')->get(),
        ];

        foreach ($fuentes as $registros) {
            foreach ($registros as $registro) {
                foreach ($registro->pagos as $pago) {
                    $codigo = $pago->metodoPago?->codigo ?? '—';
                    $porMetodo[$codigo] = round(($porMetodo[$codigo] ?? 0) + (float) $pago->monto, 2);
                }
            }
        }

        $montoEfectivo = 0.0;
        foreach ($porMetodo as $codigo => $monto) {
            if (in_array($codigo, $codigosEfectivo, true)) {
                $montoEfectivo += $monto;
            }
        }

        return [
            'total_ingresos' => $totalIngresosCaja,
            'total_egresos' => $totalEgresos,
            'balance_final' => $balanceFinal,
            'monto_efectivo' => round($montoEfectivo, 2),
            'monto_yape' => round($porMetodo['yape'] ?? 0, 2),
            'monto_izipay' => round($porMetodo['izipay'] ?? 0, 2),
            'por_metodo' => $porMetodo,
            'total_ventas' => (float) $totalVentas,
            'total_cambios' => (float) $totalCambios,
            'total_ingresos_vehiculares' => (float) $totalIngresos,
        ];
    }

    /**
     * Registra un ingreso compensatorio (nota de crédito) en la caja activa.
     *
     * Se usa al anular una compra recibida: genera un ingreso que compensa
     * el egreso original de la compra.
     *
     * @param  Caja  $caja  La caja a la que se asocia el ingreso.
     * @param  array  $data  Debe contener: monto, descripcion, tipo_pago.
     *                       Opcionalmente: user_id (si no se pasa, se usa el usuario autenticado).
     *
     * @throws \RuntimeException si la caja está cerrada.
     */
    public function registrarIngresoCompensatorio(Caja $caja, array $data): EgresoCaja
    {
        if ($caja->estado === 'cerrada') {
            throw new \RuntimeException('No se pueden registrar ingresos compensatorios en una caja cerrada.');
        }

        // Usamos EgresoCaja con monto negativo para representar un ingreso (nota de crédito)
        // El campo tipo_pago se usa para clasificar: 'transferencia' por defecto para notas de crédito
        return EgresoCaja::create([
            'caja_id' => $caja->id,
            'devolucion_id' => $data['devolucion_id'] ?? null,
            'monto' => -abs($data['monto']), // Monto negativo = ingreso
            'descripcion' => $data['descripcion'],
            'tipo_pago' => $data['tipo_pago'] ?? 'transferencia',
            'categoria' => $data['categoria'] ?? null,
            'user_id' => $data['user_id'] ?? auth()->id(),
        ]);
    }

    /**
     * Mensaje de error uniforme para el límite de dinero en caja.
     */
    private function mensajeLimite(string $concepto): string
    {
        return $concepto.' no puede superar el límite de S/ '
            .number_format(self::LIMITE_MONTO_CAJA, 2).' dentro de la caja.';
    }
}
