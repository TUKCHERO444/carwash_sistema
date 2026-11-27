<?php

namespace Database\Seeders;

use App\Models\Cliente;
use App\Models\Lavado;
use App\Models\MetodoPago;
use App\Models\Pago;
use App\Models\Servicio;
use App\Models\TipoVehiculo;
use App\Models\Trabajador;
use App\Models\User;
use App\Models\Vehiculo;
use App\Services\IA\Demo\GeneradorHistorial;
use App\Services\IA\Demo\TiempoBaseVehiculo;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Historia sintética para demostrar los modelos de IA operativa.
 *
 * Genera 9-12 meses de lavados confirmados con tiempos de atención
 * coherentes, sus servicios y pagos. Es determinista y solo para
 * local/testing: nunca debe ejecutarse en producción.
 *
 * Uso:
 *   php artisan db:seed --class=HistorialIaSeeder
 *
 * Requiere que existan catálogos (tipos de vehículo, servicios activos,
 * usuarios y métodos de pago). Crea clientes y vehículos adicionales si
 * la base no tiene suficientes para que la distribución Pareto sea realista.
 */
class HistorialIaSeeder extends Seeder
{
    private const NOMBRES = [
        'Ana', 'Luis', 'María', 'Jorge', 'Rosa',
        'Carlos', 'Elena', 'Miguel', 'Lucía', 'Pedro',
    ];

    private const APELLIDOS = [
        'Quispe', 'Flores', 'Rojas', 'Vargas', 'Huamán',
        'Castillo', 'Ramos', 'Torres', 'Chávez', 'Salazar',
    ];

    /**
     * Modelos representativos por tipo de carrocería (solo demo).
     */
    private const MODELOS = [
        'moto' => [['Honda', 'Wave 110'], ['Yamaha', 'FZ 2.0']],
        'hatchback' => [['Toyota', 'Yaris'], ['Kia', 'Picanto']],
        'sedan compacto' => [['Hyundai', 'Accent'], ['Chevrolet', 'Sail']],
        'crossover' => [['Kia', 'Seltos'], ['Toyota', 'Corolla Cross']],
        'sedan medio' => [['Toyota', 'Corolla'], ['Honda', 'Civic']],
        'suv compacta' => [['Hyundai', 'Creta'], ['Mazda', 'CX 30']],
        'suv mediana' => [['Toyota', 'Fortuner'], ['Mitsubishi', 'Montero']],
        'pickup simple' => [['Toyota', 'Hilux'], ['Nissan', 'Frontier']],
        'pickup doble' => [['Ford', 'F150'], ['Toyota', 'Hilux DC']],
        'minivan' => [['Kia', 'Carnival'], ['Toyota', 'Hiace']],
        'suv grande' => [['Toyota', 'Land Cruiser'], ['Chevrolet', 'Tahoe']],
        'van comercial' => [['Hyundai', 'H1 Cargo'], ['Renault', 'Master']],
    ];

    /** @var array<string, bool> */
    private array $dnis = [];

    /** @var array<string, bool> */
    private array $placas = [];

    /** @var array<string, int> clave de flota => id de tipos_vehiculo */
    private array $tiposPorClave = [];

    /** @var array<string, int> placa => id de tipos_vehiculo */
    private array $tiposPorPlaca = [];

    private int $tipoFallback = 0;

    private int $secuenciaCliente = 0;

    private int $secuenciaPlaca = 0;

    public function run(): void
    {
        $this->verificarEntorno();

        if ((bool) env('IA_SEED_REEMPLAZAR', false)) {
            $this->purgarHistoriaDemo();
        }

        $this->verificarHistoriaExistente();

        $tipos = TipoVehiculo::query()->orderBy('id')->get(['id', 'nombre', 'precio']);
        $servicios = Servicio::query()->where('activo', true)->orderBy('id')->get(['id', 'precio']);
        $usuarios = User::query()->orderBy('id')->pluck('id')->all();
        $metodos = MetodoPago::query()->where('activo', true)->orderBy('orden')->orderBy('id')->pluck('id')->all();
        $this->asegurarTrabajadores();
        $trabajadores = Trabajador::query()->orderBy('id')->pluck('id')->all();

        $this->exigirCatalogo($tipos, $servicios, $usuarios, $metodos);

        $this->prepararTipos($tipos);
        $this->asegurarClientes();

        $indiceVehiculo = 0;
        $clientes = [];

        foreach (Cliente::query()->with('vehiculos')->orderBy('id')->get() as $cliente) {
            $vehiculos = [];

            foreach ($cliente->vehiculos->sortBy('placa') as $vehiculo) {
                $vehiculos[] = [
                    'placa' => $vehiculo->placa,
                    'tipo_id' => $this->tipoParaVehiculo($vehiculo, $indiceVehiculo++),
                ];
            }

            if ($vehiculos !== []) {
                $clientes[] = [
                    'id' => $cliente->id,
                    'vehiculos' => $vehiculos,
                ];
            }
        }

        $generador = new GeneradorHistorial(
            dias: (int) config('ia.demo.dias', 300),
            baseDiaria: (int) config('ia.demo.base_diaria', 8),
            semilla: (int) config('ia.demo.semilla', 20261125),
        );

        $asistencias = $generador->planAsistencias($trabajadores);
        $personalPorFecha = [];

        foreach ($asistencias as $fila) {
            $personalPorFecha[$fila['fecha']] = ($personalPorFecha[$fila['fecha']] ?? 0) + 1;
        }

        $ordenes = $generador->generar([
            'clientes' => $clientes,
            'servicios' => $servicios->map(fn ($servicio) => [
                'id' => $servicio->id,
                'precio' => (float) $servicio->precio,
            ])->all(),
            'tipos' => $tipos->map(fn ($tipo) => [
                'id' => (int) $tipo->id,
                'precio' => (float) $tipo->precio,
                'base' => TiempoBaseVehiculo::minutos($tipo->nombre),
            ])->all(),
            'usuarios' => $usuarios,
            'personal' => $personalPorFecha,
        ]);

        $this->persistir($ordenes, $asistencias, $metodos, $trabajadores);

        // La historia cambió: el modelo cacheado ya no representa estos datos.
        Cache::forget('ia.eta.modelo.v2');

        $this->resumir($ordenes);
    }

    private function verificarEntorno(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException(
                'HistorialIaSeeder es solo para local/testing: no se ejecuta en producción.'
            );
        }
    }

    private function verificarHistoriaExistente(): void
    {
        if (Lavado::query()->where('estado', 'confirmado')->exists()) {
            throw new RuntimeException(
                'Ya existe historia confirmada. Para regenerar la demo usa '
                .'`IA_SEED_REEMPLAZAR=true php artisan db:seed --class=HistorialIaSeeder` '
                .'o `php artisan migrate:fresh --seed` y luego este seeder.'
            );
        }
    }

    /**
     * Elimina las órdenes demo previas (confirmadas sin caja).
     *
     * En el flujo real, confirmar exige caja abierta; por eso `caja_id NULL`
     * identifica las filas generadas por este seeder y no toca datos reales.
     */
    private function purgarHistoriaDemo(): void
    {
        $ids = Lavado::query()
            ->where('estado', 'confirmado')
            ->whereNull('caja_id')
            ->pluck('id');

        if ($ids->isEmpty()) {
            return;
        }

        Pago::query()
            ->where('pagable_type', Lavado::class)
            ->whereIn('pagable_id', $ids->all())
            ->delete();

        DB::table('detalle_servicios')->whereIn('lavado_id', $ids->all())->delete();
        Lavado::query()->whereIn('id', $ids->all())->delete();
        Cache::forget('ia.eta.modelo.v2');

        $this->command?->warn(
            "Reemplazo demo: {$ids->count()} órdenes confirmadas sin caja fueron eliminadas."
        );
    }

    /**
     * @param  Collection<int, TipoVehiculo>  $tipos
     * @param  Collection<int, Servicio>  $servicios
     * @param  array<int, int>  $usuarios
     * @param  array<int, int>  $metodos
     */
    private function exigirCatalogo($tipos, $servicios, array $usuarios, array $metodos): void
    {
        $faltantes = [];

        if ($tipos->isEmpty()) {
            $faltantes[] = 'tipos de vehículo';
        }
        if ($servicios->isEmpty()) {
            $faltantes[] = 'servicios activos';
        }
        if ($usuarios === []) {
            $faltantes[] = 'usuarios';
        }
        if ($metodos === []) {
            $faltantes[] = 'métodos de pago activos';
        }

        if ($faltantes !== []) {
            throw new RuntimeException(
                'Faltan catálogos para generar la historia: '.implode(', ', $faltantes)
                .'. Ejecuta `php artisan migrate --seed` antes de este seeder.'
            );
        }
    }

    /**
     * Completa la cartera de clientes y garantiza que cada uno tenga vehículo.
     */
    private function asegurarClientes(): void
    {
        $this->dnis = Cliente::query()->whereNotNull('dni')->pluck('dni')->flip()->all();
        $this->placas = Vehiculo::query()->pluck('placa')->flip()->all();

        $minimos = max(1, (int) config('ia.demo.clientes_minimos', 90));
        $faltan = $minimos - Cliente::query()->count();

        for ($i = 0; $i < $faltan; $i++) {
            $this->crearCliente($i);
        }

        $sinVehiculo = Cliente::query()->doesntHave('vehiculos')->orderBy('id')->get();
        $indice = 0;

        foreach ($sinVehiculo as $cliente) {
            $this->crearVehiculo($cliente, $indice++);
        }
    }

    private function crearCliente(int $indice): void
    {
        $cliente = Cliente::create([
            'dni' => $this->siguienteDni(),
            'nombre' => self::NOMBRES[$indice % count(self::NOMBRES)],
            'apellido_paterno' => self::APELLIDOS[$indice % count(self::APELLIDOS)],
            'apellido_materno' => self::APELLIDOS[($indice + 3) % count(self::APELLIDOS)],
            'telefono' => '9'.str_pad((string) (10000000 + $indice * 137 % 90000000), 8, '0', STR_PAD_LEFT),
        ]);

        $this->crearVehiculo($cliente, $indice);

        // Uno de cada cuatro clientes tiene un segundo vehículo.
        if ($indice % 4 === 0) {
            $this->crearVehiculo($cliente, $indice + 1);
        }
    }

    private function crearVehiculo(Cliente $cliente, int $indiceTipo): void
    {
        $placa = $this->siguientePlaca();
        $claves = $this->clavesFlota();
        $clave = $claves[$indiceTipo % count($claves)];
        [$marca, $modelo] = $this->modeloPara($clave);

        // El tipo del vehículo se conserva para que todas sus órdenes usen
        // el mismo tiempo base (coherencia en la historia sintética).
        $this->tiposPorPlaca[$placa] = $this->tiposPorClave[$clave] ?? $this->tipoFallback;

        Vehiculo::create([
            'placa' => $placa,
            'cliente_id' => $cliente->id,
            'marca' => $marca,
            'modelo' => $modelo,
            'color' => 'Blanco',
        ]);
    }

    /**
     * Indexa los tipos disponibles por clave de flota.
     *
     * @param  Collection<int, TipoVehiculo>  $tipos
     */
    private function prepararTipos(Collection $tipos): void
    {
        $this->tipoFallback = (int) ($tipos->first()->id ?? 0);

        foreach ((array) config('ia.vehiculos.flota', []) as $item) {
            $clave = (string) $item['clave'];

            foreach ($tipos as $tipo) {
                if (TiempoBaseVehiculo::coincide($tipo->nombre, $clave)) {
                    $this->tiposPorClave[$clave] = (int) $tipo->id;
                    break;
                }
            }
        }
    }

    /**
     * Clave de flota para un punto de 0 a 99 (reparto determinista).
     */
    private function claveFlota(int $punto): string
    {
        $acumulado = 0;
        $ultima = 'sedan compacto';

        foreach ((array) config('ia.vehiculos.flota', []) as $item) {
            $ultima = (string) $item['clave'];
            $acumulado += (int) $item['peso'];

            if ($punto < $acumulado) {
                return $ultima;
            }
        }

        return $ultima;
    }

    /**
     * Ciclo de claves con cobertura primero (una de cada tipo) y luego el
     * peso relativo de la flota. Así los clientes más frecuentes (los
     * primeros por Pareto) cubren todas las carrocerías.
     *
     * @return array<int, string>
     */
    private function clavesFlota(): array
    {
        $flota = (array) config('ia.vehiculos.flota', []);
        $claves = [];

        foreach ($flota as $item) {
            $claves[] = (string) $item['clave'];
        }

        foreach ($flota as $item) {
            $repeticiones = max(1, (int) round(((int) $item['peso']) / 5));

            for ($i = 1; $i < $repeticiones; $i++) {
                $claves[] = (string) $item['clave'];
            }
        }

        return $claves;
    }

    /**
     * Tipo asignado a un vehículo.
     *
     * Los creados por el seeder ya lo tienen. Los preexistentes se reparten
     * por ciclo de flota (cobertura de todas las carrocerías) y, si no hay
     * índice, por hash de placa.
     */
    private function tipoParaVehiculo(Vehiculo $vehiculo, ?int $indice = null): int
    {
        if (isset($this->tiposPorPlaca[$vehiculo->placa])) {
            return $this->tiposPorPlaca[$vehiculo->placa];
        }

        if ($indice !== null) {
            $claves = $this->clavesFlota();
            $clave = $claves[$indice % count($claves)];
        } else {
            $clave = $this->claveFlota(crc32($vehiculo->placa) % 100);
        }

        return $this->tiposPorClave[$clave] ?? $this->tipoFallback;
    }

    /**
     * Marca y modelo representativos de la clave de flota.
     *
     * @return array{0: string, 1: string}
     */
    private function modeloPara(string $clave): array
    {
        $opciones = self::MODELOS[$clave] ?? [['Toyota', 'Corolla']];
        $indice = ($this->secuenciaPlaca + strlen($clave)) % count($opciones);

        return $opciones[$indice];
    }

    private function siguienteDni(): string
    {
        do {
            $this->secuenciaCliente++;
            $dni = (string) (70000000 + $this->secuenciaCliente);
        } while (isset($this->dnis[$dni]));

        $this->dnis[$dni] = true;

        return $dni;
    }

    private function siguientePlaca(): string
    {
        do {
            $this->secuenciaPlaca++;
            $letras = chr(65 + intdiv($this->secuenciaPlaca, 676) % 26)
                .chr(65 + intdiv($this->secuenciaPlaca, 26) % 26)
                .chr(65 + $this->secuenciaPlaca % 26);
            $numero = 100 + ($this->secuenciaPlaca * 37) % 900;
            $placa = $letras.'-'.str_pad((string) $numero, 3, '0', STR_PAD_LEFT);
        } while (isset($this->placas[$placa]));

        $this->placas[$placa] = true;

        return $placa;
    }

    /**
     * Completa la plantilla para que el reporte por trabajador tenga datos.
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
                $dni = (string) (71000000 + $secuencia++);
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
     * @param  array<int, array<string, mixed>>  $ordenes
     * @param  array<int, array{trabajador_id: int, fecha: string, hora_entrada: string}>  $asistencias
     * @param  array<int, int>  $metodos
     * @param  array<int, int>  $trabajadores
     */
    private function persistir(array $ordenes, array $asistencias, array $metodos, array $trabajadores): void
    {
        DB::transaction(function () use ($ordenes, $asistencias, $metodos, $trabajadores) {
            $cantidadMetodos = count($metodos);
            $asistenciasPorFecha = [];

            foreach ($asistencias as $fila) {
                $asistenciasPorFecha[$fila['fecha']][] = $fila['trabajador_id'];
            }

            foreach ($ordenes as $indice => $orden) {
                $inicio = CarbonImmutable::parse($orden['inicio']);
                $fin = CarbonImmutable::parse($orden['fin']);

                $lavado = new Lavado([
                    'cliente_id' => $orden['cliente_id'],
                    'vehiculo_id' => $orden['vehiculo_id'],
                    'tipo_vehiculo_id' => $orden['tipo_vehiculo_id'],
                    'fecha' => $orden['fecha'],
                    'estado' => 'confirmado',
                    'nivel_suciedad' => $orden['nivel_suciedad'] ?? 'normal',
                    'eta_estimado_minutos' => $orden['eta_estimado_minutos'] ?? null,
                    'eta_origen' => 'demo',
                    'eta_estimado_at' => $inicio,
                    'precio' => $orden['precio'],
                    'total' => $orden['total'],
                    'user_id' => $orden['user_id'],
                    'caja_id' => null,
                    'atencion_inicio_at' => $inicio,
                    'atencion_fin_at' => $fin,
                    'tiempo_atencion_minutos' => $orden['minutos'],
                ]);

                // Coherencia temporal: los timestamps del registro son los de
                // la atención, no el momento en que corre el seeder.
                $lavado->created_at = $inicio;
                $lavado->updated_at = $fin;
                $lavado->save();

                $lavado->servicios()->attach($orden['servicios']);
                $this->asignarTrabajadores($lavado, $orden, $indice, $asistenciasPorFecha, $trabajadores);

                $lavado->pagos()->create([
                    'metodo_pago_id' => $metodos[$indice % $cantidadMetodos],
                    'monto' => $orden['total'],
                    'user_id' => $orden['user_id'],
                    'caja_id' => null,
                ]);
            }

            foreach (array_chunk($asistencias, 400) as $bloque) {
                DB::table('asistencias')->insertOrIgnore($bloque);
            }
        });
    }

    /**
     * Asigna 1–2 trabajadores presentes ese día al lavado.
     *
     * @param  array<string, mixed>  $orden
     * @param  array<string, array<int, int>>  $asistenciasPorFecha
     * @param  array<int, int>  $trabajadores
     */
    private function asignarTrabajadores(
        Lavado $lavado,
        array $orden,
        int $indice,
        array $asistenciasPorFecha,
        array $trabajadores
    ): void {
        $disponibles = $asistenciasPorFecha[$orden['fecha']] ?? $trabajadores;

        if ($disponibles === []) {
            return;
        }

        $cantidad = min(count($disponibles), $indice % 3 === 0 ? 2 : 1);
        $asignados = [];

        for ($k = 0; $k < $cantidad; $k++) {
            $asignados[] = $disponibles[($indice + $k) % count($disponibles)];
        }

        $lavado->trabajadores()->sync(array_values(array_unique($asignados)));
    }

    /**
     * @param  array<int, array<string, mixed>>  $ordenes
     */
    private function resumir(array $ordenes): void
    {
        if ($this->command === null) {
            return;
        }

        $total = count($ordenes);

        if ($total === 0) {
            $this->command->warn('No se generaron órdenes: revisa los parámetros de demo.');

            return;
        }

        $minutos = array_sum(array_column($ordenes, 'minutos'));
        $servicios = array_sum(array_map(fn (array $orden) => count($orden['servicios']), $ordenes));

        $this->command->info(sprintf(
            'Historia IA generada: %d órdenes confirmadas (%s a %s), %.1f min de atención promedio, %.2f servicios por orden.',
            $total,
            $ordenes[0]['fecha'],
            $ordenes[$total - 1]['fecha'],
            $minutos / $total,
            $servicios / $total,
        ));

        $this->command->warn('Datos de demostración: no usar en producción.');
    }
}
