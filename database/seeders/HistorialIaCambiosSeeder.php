<?php

namespace Database\Seeders;

use App\Models\Asistencia;
use App\Models\CambioAceite;
use App\Models\CambioProducto;
use App\Models\Cliente;
use App\Models\MetodoPago;
use App\Models\Pago;
use App\Models\Producto;
use App\Models\Trabajador;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Historia sintética de cambios de aceite para la demo de IA.
 *
 * Sigue las convenciones de HistorialIaSeeder (determinista, solo
 * local/testing, no se mezcla con datos reales), pero cada proceso tiene sus
 * propias reglas:
 *  - el ticket pide productos (aceite/filtros), no servicios;
 *  - la duración depende del número de productos, de la cola y de la carga
 *    por trabajador;
 *  - el precio es la suma de líneas de producto;
 *  - los trabajadores se vinculan al pivote del cambio.
 *
 * Uso:
 *   php artisan db:seed --class=HistorialIaCambiosSeeder
 *   IA_SEED_REEMPLAZAR=true php artisan db:seed --class=HistorialIaCambiosSeeder
 */
class HistorialIaCambiosSeeder extends Seeder
{
    private int $estado = 0;

    public function run(): void
    {
        $this->verificarEntorno();

        if ((bool) env('IA_SEED_REEMPLAZAR', false)) {
            $this->purgarHistoriaDemo();
        }

        $this->verificarHistoriaExistente();

        $clientes = $this->clientesConVehiculos();
        $productos = $this->productosVendibles();
        $usuarios = User::query()->orderBy('id')->pluck('id')->all();
        $metodos = MetodoPago::query()->where('activo', true)->orderBy('orden')->orderBy('id')->pluck('id')->all();

        if ($usuarios === [] || $metodos === []) {
            throw new RuntimeException('Faltan usuarios o métodos de pago activos. Ejecuta `migrate --seed` primero.');
        }

        $this->asegurarTrabajadores();
        $trabajadores = Trabajador::query()->orderBy('id')->pluck('id')->all();
        $asistencias = $this->asistenciasPorFecha();

        $plan = $this->generar($clientes, $productos, $usuarios, $trabajadores, $asistencias);
        $this->persistir($plan, $metodos);

        Cache::forget('ia.demanda.pronostico.v1|7');
        Cache::forget('ia.demanda.duracion_media.v1');
        Cache::forget('ia.eta_cambio.modelo.v2');
        Cache::forget('ia.duracion_atencion.v1|'.CarbonImmutable::today()->toDateString());

        $this->resumir($plan);
    }

    private function verificarEntorno(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException(
                'HistorialIaCambiosSeeder es solo para local/testing: no se ejecuta en producción.'
            );
        }
    }

    private function verificarHistoriaExistente(): void
    {
        if (CambioAceite::query()->where('estado', 'confirmado')->exists()) {
            throw new RuntimeException(
                'Ya existe historia confirmada de cambios. Para regenerar la demo usa '
                .'`IA_SEED_REEMPLAZAR=true php artisan db:seed --class=HistorialIaCambiosSeeder`.'
            );
        }
    }

    /**
     * Elimina solo los cambios demo (confirmados sin caja).
     */
    private function purgarHistoriaDemo(): void
    {
        $ids = CambioAceite::query()
            ->where('estado', 'confirmado')
            ->whereNull('caja_id')
            ->pluck('id')
            ->all();

        if ($ids === []) {
            return;
        }

        Pago::query()
            ->where('pagable_type', CambioAceite::class)
            ->whereIn('pagable_id', $ids)
            ->delete();

        CambioProducto::query()->whereIn('cambio_aceite_id', $ids)->delete();
        DB::table('cambio_aceite_trabajadores')->whereIn('cambio_aceite_id', $ids)->delete();
        CambioAceite::query()->whereIn('id', $ids)->delete();

        Cache::forget('ia.demanda.pronostico.v1|7');
        Cache::forget('ia.demanda.duracion_media.v1');
        Cache::forget('ia.eta_cambio.modelo.v2');
        Cache::forget('ia.duracion_atencion.v1|'.CarbonImmutable::today()->toDateString());

        $this->command?->warn(
            'Reemplazo demo: '.count($ids).' cambios de aceite confirmados sin caja fueron eliminados.'
        );
    }

    /**
     * @return array<int, array{id: int, vehiculos: array<int, string>}>
     */
    private function clientesConVehiculos(): array
    {
        $clientes = Cliente::query()
            ->with(['vehiculos' => fn ($query) => $query->orderBy('placa')])
            ->orderBy('id')
            ->get()
            ->map(fn (Cliente $cliente) => [
                'id' => (int) $cliente->id,
                'vehiculos' => $cliente->vehiculos->pluck('placa')->all(),
            ])
            ->filter(fn (array $cliente) => $cliente['vehiculos'] !== [])
            ->values()
            ->all();

        if ($clientes === []) {
            throw new RuntimeException(
                'No hay clientes con vehículos. Ejecuta `php artisan db:seed --class=HistorialIaSeeder` primero.'
            );
        }

        return $clientes;
    }

    /**
     * @return array<int, array{id: int, precio: float}>
     */
    private function productosVendibles(): array
    {
        $productos = Producto::query()
            ->where('activo', true)
            ->where('destino', 'comercial')
            ->whereNotNull('precio_venta')
            ->where('precio_venta', '>', 0)
            ->orderBy('id')
            ->get(['id', 'precio_venta']);

        if ($productos->isEmpty()) {
            $productos = Producto::query()
                ->whereNotNull('precio_venta')
                ->where('precio_venta', '>', 0)
                ->orderBy('id')
                ->get(['id', 'precio_venta']);
        }

        if ($productos->isEmpty()) {
            throw new RuntimeException(
                'No hay productos vendibles con precio. Ejecuta el seeder de productos primero.'
            );
        }

        return $productos->map(fn ($producto) => [
            'id' => (int) $producto->id,
            'precio' => (float) $producto->precio_venta,
        ])->all();
    }

    /**
     * Crea una plantilla mínima si la base no tiene trabajadores.
     */
    private function asegurarTrabajadores(int $minimos = 6): void
    {
        $faltan = $minimos - Trabajador::query()->count();

        if ($faltan <= 0) {
            return;
        }

        $nombres = ['Carlos', 'Luis', 'Jorge', 'Miguel', 'Pedro', 'José', 'Raúl', 'Víctor'];
        $apellidos = ['Quispe', 'Flores', 'Rojas', 'Vargas', 'Huamán', 'Castillo'];
        $secuencia = 0;

        for ($i = 0; $i < $faltan; $i++) {
            do {
                $dni = (string) (72000000 + $secuencia++);
            } while (Trabajador::query()->where('dni', $dni)->exists());

            Trabajador::create([
                'nombre' => $nombres[$i % count($nombres)],
                'apellido_paterno' => $apellidos[$i % count($apellidos)],
                'apellido_materno' => $apellidos[($i + 2) % count($apellidos)],
                'dni' => $dni,
                'estado' => true,
                'pago_diario' => 55,
            ]);
        }
    }

    /**
     * @return array<string, array<int, int>>
     */
    private function asistenciasPorFecha(): array
    {
        $mapa = [];

        foreach (Asistencia::query()->get(['fecha', 'trabajador_id']) as $fila) {
            $fecha = $fila->fecha instanceof \DateTimeInterface
                ? $fila->fecha->format('Y-m-d')
                : substr((string) $fila->fecha, 0, 10);

            $mapa[$fecha][] = (int) $fila->trabajador_id;
        }

        return $mapa;
    }

    /**
     * @param  array<int, array{id: int, vehiculos: array<int, string>}>  $clientes
     * @param  array<int, array{id: int, precio: float}>  $productos
     * @param  array<int, int>  $usuarios
     * @param  array<int, int>  $trabajadores
     * @param  array<string, array<int, int>>  $asistencias
     * @return array<int, array<string, mixed>>
     */
    private function generar(
        array $clientes,
        array $productos,
        array $usuarios,
        array $trabajadores,
        array $asistencias
    ): array {
        $dias = max(1, (int) config('ia.demo.dias', 300));
        $base = max(1, (int) config('ia.demo.cambios_base_diaria', 3));
        $this->estado = ((int) config('ia.demo.semilla', 20261125) + 17) % 2147483648;

        $pesosClientes = [];
        foreach (array_keys($clientes) as $indice) {
            $pesosClientes[$indice] = 1 / (($indice + 1) ** 0.9);
        }

        $inicioPeriodo = CarbonImmutable::today()->subDays($dias);
        $plan = [];

        for ($dia = 0; $dia < $dias; $dia++) {
            $fecha = $inicioPeriodo->addDays($dia);

            $factor = match ($fecha->dayOfWeekIso) {
                1 => 0.85,
                2 => 0.75,
                3 => 0.95,
                4 => 1.00,
                5 => 1.20,
                6 => 1.50,
                7 => 1.10,
            };

            $esperado = $base * $factor * (1 + 0.04 * ($dia / max(1, $dias - 1)));
            $cantidad = max(0, (int) round($esperado + $this->normal(0, sqrt($esperado))));

            $inicios = [];
            for ($i = 0; $i < $cantidad; $i++) {
                $hora = $this->entero(8, 18);
                $minuto = $this->entero(0, 59);

                if ($hora === 18 && $minuto > 30) {
                    $minuto = 30;
                }

                $inicios[] = $fecha->setTime($hora, $minuto);
            }

            usort($inicios, fn (CarbonImmutable $a, CarbonImmutable $b) => $a->getTimestamp() <=> $b->getTimestamp());

            $activos = [];

            foreach ($inicios as $inicio) {
                $instante = $inicio->getTimestamp();
                $activos = array_values(array_filter($activos, fn (int $fin) => $fin > $instante));
                $cola = count($activos) + 1;

                $cliente = $clientes[$this->elegirIndice($pesosClientes)];
                $vehiculo = $this->elegirVehiculo($cliente['vehiculos']);

                $lineas = $this->elegirProductos($productos);
                $total = 0.0;

                foreach ($lineas as $linea) {
                    $total += $linea['total'];
                }

                $total = round(max(20.0, $total), 2);
                $finde = $fecha->dayOfWeekIso >= 6 ? 1 : 0;
                $disponibles = $asistencias[$fecha->toDateString()] ?? $trabajadores;
                $personal = count($disponibles);

                $esperado = 45.0
                    + 9.0 * count($lineas)
                    + 6.0 * $cola
                    + 3.0 * $finde
                    + 2.0 * ($cola / max(1, $personal));

                $minutos = (int) round(max(20, min(180, $esperado + $this->normal(0, 6))));
                $promesa = (int) round(max(20, min(180, $esperado)));
                $fin = $inicio->addMinutes($minutos);
                $activos[] = $fin->getTimestamp();

                $asignados = [];

                if ($disponibles !== []) {
                    $cuantos = min(count($disponibles), $this->azar() < 0.35 ? 2 : 1);

                    for ($k = 0; $k < $cuantos; $k++) {
                        $asignados[] = $disponibles[$this->entero(0, count($disponibles) - 1)];
                    }
                }

                $plan[] = [
                    'cliente_id' => $cliente['id'],
                    'vehiculo_id' => $vehiculo,
                    'fecha' => $fecha->toDateString(),
                    'inicio' => $inicio->format('Y-m-d H:i:s'),
                    'fin' => $fin->format('Y-m-d H:i:s'),
                    'minutos' => $minutos,
                    'eta_estimado_minutos' => $promesa,
                    'total' => $total,
                    'descripcion' => 'Cambio de aceite y filtro',
                    'user_id' => $usuarios[$this->entero(0, count($usuarios) - 1)],
                    'lineas' => $lineas,
                    'trabajadores' => array_values(array_unique($asignados)),
                ];
            }
        }

        return $plan;
    }

    /**
     * @param  array<int, array{id: int, precio: float}>  $productos
     * @return array<int, array{producto_id: int, cantidad: int, precio: float, total: float}>
     */
    private function elegirProductos(array $productos): array
    {
        $total = count($productos);
        $cuantos = 1;

        if ($total > 1 && $this->azar() < 0.55) {
            $cuantos++;
        }
        if ($total > 2 && $this->azar() < 0.25) {
            $cuantos++;
        }

        $elegidos = [];
        $intentos = 0;

        while (count($elegidos) < $cuantos && $intentos < 20) {
            $intentos++;
            $indice = $this->entero(0, $total - 1);

            if (in_array($indice, array_column($elegidos, 'indice'), true)) {
                continue;
            }

            $producto = $productos[$indice];
            $cantidad = $this->entero(1, 4);
            $precio = round((float) $producto['precio'], 2);

            $elegidos[] = [
                'indice' => $indice,
                'producto_id' => $producto['id'],
                'cantidad' => $cantidad,
                'precio' => $precio,
                'total' => round($cantidad * $precio, 2),
            ];
        }

        return array_map(function (array $linea) {
            unset($linea['indice']);

            return $linea;
        }, $elegidos);
    }

    /**
     * @param  array<int, array<string, mixed>>  $plan
     * @param  array<int, int>  $metodos
     */
    private function persistir(array $plan, array $metodos): void
    {
        DB::transaction(function () use ($plan, $metodos) {
            $cantidadMetodos = count($metodos);

            foreach ($plan as $indice => $orden) {
                $inicio = CarbonImmutable::parse($orden['inicio']);
                $fin = CarbonImmutable::parse($orden['fin']);

                $cambio = new CambioAceite([
                    'cliente_id' => $orden['cliente_id'],
                    'vehiculo_id' => $orden['vehiculo_id'],
                    'fecha' => $orden['fecha'],
                    'precio' => $orden['total'],
                    'total' => $orden['total'],
                    'descripcion' => $orden['descripcion'],
                    'user_id' => $orden['user_id'],
                    'caja_id' => null,
                    'estado' => 'confirmado',
                    'atencion_inicio_at' => $inicio,
                    'atencion_fin_at' => $fin,
                    'tiempo_atencion_minutos' => $orden['minutos'],
                    'eta_estimado_minutos' => $orden['eta_estimado_minutos'] ?? null,
                    'eta_origen' => 'demo',
                    'eta_estimado_at' => $inicio,
                ]);

                $cambio->created_at = $inicio;
                $cambio->updated_at = $fin;
                $cambio->save();

                foreach ($orden['lineas'] as $linea) {
                    CambioProducto::create([
                        'cambio_aceite_id' => $cambio->id,
                        'producto_id' => $linea['producto_id'],
                        'cantidad' => $linea['cantidad'],
                        'precio' => $linea['precio'],
                        'total' => $linea['total'],
                    ]);
                }

                if ($orden['trabajadores'] !== []) {
                    $cambio->trabajadores()->sync($orden['trabajadores']);
                }

                $cambio->pagos()->create([
                    'metodo_pago_id' => $metodos[$indice % $cantidadMetodos],
                    'monto' => $orden['total'],
                    'user_id' => $orden['user_id'],
                    'caja_id' => null,
                ]);
            }
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $plan
     */
    private function resumir(array $plan): void
    {
        if ($this->command === null) {
            return;
        }

        $total = count($plan);

        if ($total === 0) {
            $this->command->warn('No se generaron cambios de aceite: revisa los parámetros de demo.');

            return;
        }

        $minutos = array_sum(array_column($plan, 'minutos'));
        $lineas = array_sum(array_map(fn (array $orden) => count($orden['lineas']), $plan));

        $this->command->info(sprintf(
            'Historia IA de cambios de aceite: %d tickets confirmados (%s a %s), %.1f min de atención promedio, %.2f productos por ticket.',
            $total,
            $plan[0]['fecha'],
            $plan[$total - 1]['fecha'],
            $minutos / $total,
            $lineas / $total,
        ));

        $this->command->warn('Datos de demostración: no usar en producción.');
    }

    /**
     * @param  array<int, string>  $vehiculos
     */
    private function elegirVehiculo(array $vehiculos): string
    {
        if (count($vehiculos) === 1) {
            return $vehiculos[0];
        }

        return $this->azar() < 0.80
            ? $vehiculos[0]
            : $vehiculos[$this->entero(0, count($vehiculos) - 1)];
    }

    /**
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

        return min($maximo, $minimo + (int) floor($this->azar() * ($maximo - $minimo + 1)));
    }

    private function normal(float $media, float $desviacion): float
    {
        $u1 = max(1e-9, $this->azar());
        $u2 = $this->azar();

        return $media + $desviacion * sqrt(-2 * log($u1)) * cos(2 * M_PI * $u2);
    }
}
