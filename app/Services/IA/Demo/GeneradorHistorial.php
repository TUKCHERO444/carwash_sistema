<?php

namespace App\Services\IA\Demo;

use Carbon\CarbonImmutable;
use InvalidArgumentException;

/**
 * Generador de historia sintética para la demo de IA operativa.
 *
 * No toca la base de datos: recibe el catálogo y devuelve un plan de órdenes.
 * Es determinista (misma semilla y mismo catálogo → mismo plan), lo que
 * permite probar la reproducibilidad sin depender del motor de BD.
 *
 * La duración se genera con coeficientes conocidos para que el modelo pueda
 * recuperarlos:
 *
 *   minutos = base_tipo + 5.5·servicios + 8.0·cola + 4.0·finde
 *             + 1.2·(precio/50) + suciedad + 2.0·(cola/personal) + N(0, 5)
 *
 * `personal` es el número de trabajadores que asistió ese día. El término de
 * carga por trabajador hace que el modelo pueda aprender el efecto del
 * personal; si no se pasa el plan de asistencias, el término se omite.
 *
 * `base_tipo` sale del estándar por carrocería (moto 15, hatchback 32,
 * pickup 50-58, van 65...). `suciedad` es una variable latente: el sistema
 * no puede verla, así que a veces un vehículo chico muy sucio supera a uno
 * grande limpio. El resultado se recorta a [10, 180] minutos.
 */
final class GeneradorHistorial
{
    /** Pesos por hora, de 7:00 a 19:00. Picos a media mañana y media tarde. */
    private const PESOS_HORA = [1, 2, 4, 7, 8, 5, 2, 3, 6, 7, 4, 2, 1];

    /** Popularidad relativa de los servicios del catálogo. */
    private const PESOS_SERVICIO = [18, 10, 12, 6, 5, 10, 4, 8, 3, 6, 10, 8];

    /** Pares que suelen contratarse juntos (índices 0-based). */
    private const COMBOS = [
        0 => [1, 11],
        1 => [0],
        2 => [3],
        3 => [2],
        5 => [0],
        6 => [0],
        9 => [1],
        11 => [0],
    ];

    private const MINUTOS_MINIMOS = 10;

    private const MINUTOS_MAXIMOS = 180;

    /** Estado del generador congruencial lineal local (no toca mt_rand). */
    private int $estado;

    public function __construct(
        private readonly int $dias = 300,
        private readonly int $baseDiaria = 8,
        private readonly int $semilla = 20261125,
    ) {
        if ($this->dias < 1) {
            throw new InvalidArgumentException('El número de días debe ser al menos 1.');
        }

        if ($this->baseDiaria < 1) {
            throw new InvalidArgumentException('La base diaria debe ser al menos 1.');
        }

        $this->estado = $this->semilla % 2147483648;
    }

    /**
     * Primer día del período generado (el último es ayer).
     */
    public function fechaInicio(): CarbonImmutable
    {
        return CarbonImmutable::today()->subDays($this->dias);
    }

    /**
     * Genera el plan de órdenes.
     *
     * @param  array{
     *   clientes: array<int, array{id: int, vehiculos: array<int, array{placa: string, tipo_id: int}>}>,
     *   servicios: array<int, array{id: int, precio: float}>,
     *   tipos: array<int, array{id: int, precio: float, base: float}>,
     *   usuarios: array<int, int>
     * }  $catalogo
     * @return array<int, array{
     *   cliente_id: int, vehiculo_id: string, tipo_vehiculo_id: int,
     *   fecha: string, inicio: string, fin: string, minutos: int,
     *   precio: float, total: float, user_id: int,
     *   servicios: array<int, int>, cola: int, nivel_suciedad: string,
     *   eta_estimado_minutos: int
     * }>
     */
    public function generar(array $catalogo): array
    {
        $clientes = $this->validar($catalogo, 'clientes');
        $servicios = $this->validar($catalogo, 'servicios');
        $tipos = $this->validar($catalogo, 'tipos');
        $usuarios = $this->validar($catalogo, 'usuarios');
        $personalPorFecha = (array) ($catalogo['personal'] ?? []);

        foreach ($clientes as $cliente) {
            if (($cliente['vehiculos'] ?? []) === []) {
                throw new InvalidArgumentException('Cada cliente del catálogo debe tener al menos un vehículo.');
            }

            foreach ($cliente['vehiculos'] as $vehiculo) {
                if (! is_array($vehiculo) || ! isset($vehiculo['placa'], $vehiculo['tipo_id'])) {
                    throw new InvalidArgumentException(
                        'Cada vehículo debe declarar placa y tipo_id (el tipo manda el tiempo base).'
                    );
                }
            }
        }

        $tiposPorId = [];
        foreach ($tipos as $tipo) {
            if (! isset($tipo['id'], $tipo['precio'])) {
                throw new InvalidArgumentException('Cada tipo de vehículo debe declarar id y precio.');
            }

            $tipo['base'] = (float) ($tipo['base'] ?? config('ia.vehiculos.fallback', 40));
            $tiposPorId[(int) $tipo['id']] = $tipo;
        }

        $tipoPorDefecto = $tiposPorId[array_key_first($tiposPorId)];

        $this->estado = $this->semilla % 2147483648;

        $pesosClientes = [];
        foreach (array_keys($clientes) as $indice) {
            $pesosClientes[$indice] = 1 / (($indice + 1) ** 0.9);
        }

        $inicioPeriodo = $this->fechaInicio();
        $ordenes = [];

        for ($dia = 0; $dia < $this->dias; $dia++) {
            $fecha = $inicioPeriodo->addDays($dia);
            $esperado = $this->baseDiaria
                * $this->factorSemanal($fecha)
                * (1 + 0.05 * ($dia / max(1, $this->dias - 1)));

            $cantidad = max(0, (int) round($esperado + $this->normal(0, sqrt($esperado))));

            $inicios = [];
            for ($i = 0; $i < $cantidad; $i++) {
                $hora = 7 + $this->elegirIndice(self::PESOS_HORA);
                $minuto = $this->entero(0, 59);
                if ($hora === 19 && $minuto > 29) {
                    $minuto = 29;
                }
                $inicios[] = $fecha->setTime($hora, $minuto);
            }

            usort($inicios, fn (CarbonImmutable $a, CarbonImmutable $b) => $a->getTimestamp() <=> $b->getTimestamp());

            $activos = [];

            foreach ($inicios as $inicio) {
                $instante = $inicio->getTimestamp();

                // Órdenes que siguen abiertas al momento de registrar esta.
                $activos = array_values(array_filter($activos, fn (int $fin) => $fin > $instante));
                $cola = count($activos) + 1; // la propia orden cuenta

                $cliente = $clientes[$this->elegirIndice($pesosClientes)];
                $vehiculo = $this->elegirVehiculo($cliente['vehiculos']);
                $tipo = $tiposPorId[(int) $vehiculo['tipo_id']] ?? $tipoPorDefecto;

                $servicioIds = [];
                $precioServicios = 0.0;
                foreach ($this->serviciosElegidos($servicios) as $indiceServicio) {
                    $servicioIds[] = $servicios[$indiceServicio]['id'];
                    $precioServicios += (float) $servicios[$indiceServicio]['precio'];
                }

                // Mismo criterio que LavadoController: precio del tipo + servicios.
                $precio = round(max(0.0, (float) $tipo['precio']) + $precioServicios, 2);
                if ($precio <= 0) {
                    $precio = 15.0;
                }

                $finde = $fecha->dayOfWeekIso >= 6 ? 1 : 0;
                [$nivelSuciedad, $extraSuciedad] = $this->suciedad();
                $personal = (int) ($personalPorFecha[$fecha->toDateString()] ?? 0);

                $esperado = (float) $tipo['base']
                    + 5.5 * count($servicioIds)
                    + 8.0 * $cola
                    + 4.0 * $finde
                    + 1.2 * ($precio / 50)
                    + $extraSuciedad
                    + ($personal > 0 ? 2.0 * ($cola / $personal) : 0.0);

                $minutos = (int) round(max(
                    self::MINUTOS_MINIMOS,
                    min(self::MINUTOS_MAXIMOS, $esperado + $this->normal(0, (float) config('ia.vehiculos.variabilidad', 5)))
                ));

                // Promesa simulada: el valor esperado sin el ruido del proceso.
                // Se marca como `demo` al persistir; no es una predicción real.
                $promesa = (int) round(max(self::MINUTOS_MINIMOS, min(self::MINUTOS_MAXIMOS, $esperado)));

                $descuento = $this->azar() < 0.12 ? $this->uniforme(0.05, 0.15) : 0.0;
                $total = round($precio * (1 - $descuento), 2);

                $fin = $inicio->addMinutes($minutos);
                $activos[] = $fin->getTimestamp();

                $ordenes[] = [
                    'cliente_id' => $cliente['id'],
                    'vehiculo_id' => $vehiculo['placa'],
                    'tipo_vehiculo_id' => $tipo['id'],
                    'fecha' => $fecha->toDateString(),
                    'inicio' => $inicio->format('Y-m-d H:i:s'),
                    'fin' => $fin->format('Y-m-d H:i:s'),
                    'minutos' => $minutos,
                    'eta_estimado_minutos' => $promesa,
                    'precio' => $precio,
                    'total' => $total,
                    'user_id' => $usuarios[$this->entero(0, count($usuarios) - 1)],
                    'servicios' => $servicioIds,
                    'cola' => $cola,
                    'nivel_suciedad' => $nivelSuciedad,
                ];
            }
        }

        return $ordenes;
    }

    /**
     * Plan de asistencias diarias (3 a 5 trabajadores rotando).
     *
     * @param  array<int, int>  $trabajadorIds
     * @return array<int, array{trabajador_id: int, fecha: string, hora_entrada: string}>
     */
    public function planAsistencias(array $trabajadorIds): array
    {
        $trabajadorIds = array_values(array_unique($trabajadorIds));
        sort($trabajadorIds);

        if ($trabajadorIds === []) {
            return [];
        }

        $inicio = $this->fechaInicio();
        $filas = [];

        for ($dia = 0; $dia < $this->dias; $dia++) {
            $cantidad = min(count($trabajadorIds), 3 + (($dia * 7) % 3));

            for ($k = 0; $k < $cantidad; $k++) {
                $filas[] = [
                    'trabajador_id' => $trabajadorIds[($dia + $k) % count($trabajadorIds)],
                    'fecha' => $inicio->addDays($dia)->toDateString(),
                    'hora_entrada' => '08:00:00',
                ];
            }
        }

        return $filas;
    }

    /**
     * @param  array<string, mixed>  $catalogo
     * @return array<int, mixed>
     */
    private function validar(array $catalogo, string $clave): array
    {
        $valor = $catalogo[$clave] ?? [];

        if (! is_array($valor) || $valor === []) {
            throw new InvalidArgumentException("El catálogo no puede estar vacío: {$clave}.");
        }

        return array_values($valor);
    }

    private function factorSemanal(CarbonImmutable $fecha): float
    {
        return match ($fecha->dayOfWeekIso) {
            1 => 0.85, // lunes
            2 => 0.70, // martes
            3 => 0.95, // miércoles
            4 => 1.00, // jueves
            5 => 1.20, // viernes
            6 => 1.80, // sábado
            7 => 1.30, // domingo
        };
    }

    /**
     * @param  array<int, array{placa: string, tipo_id: int}>  $vehiculos
     * @return array{placa: string, tipo_id: int}
     */
    private function elegirVehiculo(array $vehiculos): array
    {
        if (count($vehiculos) === 1) {
            return $vehiculos[0];
        }

        // El vehículo "favorito" concentra la mayoría de las visitas.
        return $this->azar() < 0.80
            ? $vehiculos[0]
            : $vehiculos[$this->entero(0, count($vehiculos) - 1)];
    }

    /**
     * Nivel de suciedad y minutos extra.
     *
     * 55 % limpio, 30 % normal (+8) y 15 % muy sucio (+18 a +32). El nivel se
     * persiste en el ticket para que el modelo pueda aprender su efecto; el
     * extra es lo que alarga la atención en la historia sintética.
     *
     * @return array{0: string, 1: float}
     */
    private function suciedad(): array
    {
        $config = (array) config('ia.vehiculos.suciedad', []);
        $azar = $this->azar();

        if ($azar < (float) ($config['limpio_hasta'] ?? 0.55)) {
            return ['limpio', 0.0];
        }

        if ($azar < (float) ($config['normal_hasta'] ?? 0.85)) {
            return ['normal', (float) ($config['extra_normal'] ?? 8)];
        }

        return [
            'muy_sucio',
            $this->uniforme(
                (float) ($config['extra_sucio_min'] ?? 18),
                (float) ($config['extra_sucio_max'] ?? 32)
            ),
        ];
    }

    /**
     * @param  array<int, array{id: int, precio: float}>  $servicios
     * @return array<int, int> índices 0-based del catálogo
     */
    private function serviciosElegidos(array $servicios): array
    {
        $total = count($servicios);
        $pesos = $this->pesosServicio($total);
        $elegidos = [$this->elegirIndice($pesos)];

        $objetivo = 1;
        if ($total > 1 && $this->azar() < 0.65) {
            $objetivo++;
        }
        if ($total > 2 && $this->azar() < 0.30) {
            $objetivo++;
        }
        if ($total > 3 && $this->azar() < 0.10) {
            $objetivo++;
        }

        if ($objetivo > 1) {
            $segundo = null;
            $combo = self::COMBOS[$elegidos[0]] ?? [];

            if ($combo !== [] && $this->azar() < 0.70) {
                foreach ($combo as $indice) {
                    if ($indice < $total && ! in_array($indice, $elegidos, true)) {
                        $segundo = $indice;
                        break;
                    }
                }
            }

            $segundo ??= $this->elegirDistinto($pesos, $elegidos);

            if ($segundo !== null) {
                $elegidos[] = $segundo;
            }
        }

        while (count($elegidos) < $objetivo) {
            $siguiente = $this->elegirDistinto($pesos, $elegidos);

            if ($siguiente === null) {
                break;
            }

            $elegidos[] = $siguiente;
        }

        return $elegidos;
    }

    /**
     * @return array<int, float>
     */
    private function pesosServicio(int $total): array
    {
        if ($total <= count(self::PESOS_SERVICIO)) {
            return array_slice(self::PESOS_SERVICIO, 0, $total);
        }

        $pesos = [];
        for ($i = 0; $i < $total; $i++) {
            $pesos[$i] = 1 / ($i + 1);
        }

        return $pesos;
    }

    /**
     * @param  array<int, float>  $pesos
     * @param  array<int, int>  $excluir
     */
    private function elegirDistinto(array $pesos, array $excluir): ?int
    {
        $filtrados = [];
        foreach ($pesos as $indice => $peso) {
            if (! in_array($indice, $excluir, true)) {
                $filtrados[$indice] = $peso;
            }
        }

        return $filtrados === [] ? null : $this->elegirIndice($filtrados);
    }

    /**
     * Elige una clave de un mapa de pesos de forma ponderada.
     *
     * @param  array<int, float>  $pesos
     */
    private function elegirIndice(array $pesos): int
    {
        $total = array_sum($pesos);
        $objetivo = $this->azar() * $total;

        foreach ($pesos as $indice => $peso) {
            $objetivo -= $peso;

            if ($objetivo <= 0) {
                return $indice;
            }
        }

        return array_key_last($pesos);
    }

    /**
     * Generador congruencial lineal local (reproducible en cualquier
     * plataforma). No usa `mt_rand` para no alterar el estado global del
     * proceso ni el de otros seeders o pruebas.
     */
    private function azar(): float
    {
        $this->estado = (1103515245 * $this->estado + 12345) % 2147483648;

        return $this->estado / 2147483648;
    }

    private function entero(int $minimo, int $maximo): int
    {
        if ($maximo <= $minimo) {
            return $minimo;
        }

        return min(
            $maximo,
            $minimo + (int) floor($this->azar() * ($maximo - $minimo + 1))
        );
    }

    private function uniforme(float $minimo, float $maximo): float
    {
        return $minimo + $this->azar() * ($maximo - $minimo);
    }

    /**
     * Ruido normal por Box-Muller.
     */
    private function normal(float $media, float $desviacion): float
    {
        $u1 = max(1e-9, $this->azar());
        $u2 = $this->azar();

        $z = sqrt(-2 * log($u1)) * cos(2 * M_PI * $u2);

        return $media + $desviacion * $z;
    }
}
