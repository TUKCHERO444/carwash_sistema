<?php

namespace Database\Seeders;

use App\Models\Cliente;
use App\Models\Lavado;
use App\Models\MetodoPago;
use App\Models\Servicio;
use App\Models\TipoVehiculo;
use App\Models\Trabajador;
use App\Models\User;
use App\Models\Vehiculo;
use App\Services\IA\Demo\GeneradorHistorial;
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

    private const MARCAS = [
        'Toyota', 'Hyundai', 'Kia', 'Nissan', 'Chevrolet',
        'Suzuki', 'Mazda', 'Volkswagen',
    ];

    /** @var array<string, bool> */
    private array $dnis = [];

    /** @var array<string, bool> */
    private array $placas = [];

    private int $secuenciaCliente = 0;

    private int $secuenciaPlaca = 0;

    public function run(): void
    {
        $this->verificarEntorno();

        $tipos = TipoVehiculo::query()->orderBy('id')->get(['id', 'precio']);
        $servicios = Servicio::query()->where('activo', true)->orderBy('id')->get(['id', 'precio']);
        $usuarios = User::query()->orderBy('id')->pluck('id')->all();
        $metodos = MetodoPago::query()->where('activo', true)->orderBy('orden')->orderBy('id')->pluck('id')->all();
        $trabajadores = Trabajador::query()->orderBy('id')->pluck('id')->all();

        $this->exigirCatalogo($tipos, $servicios, $usuarios, $metodos);

        $this->asegurarClientes();

        $clientes = Cliente::query()
            ->with(['vehiculos' => fn ($query) => $query->orderBy('placa')])
            ->orderBy('id')
            ->get()
            ->map(fn (Cliente $cliente) => [
                'id' => $cliente->id,
                'vehiculos' => $cliente->vehiculos->pluck('placa')->all(),
            ])
            ->filter(fn (array $cliente) => $cliente['vehiculos'] !== [])
            ->values()
            ->all();

        $generador = new GeneradorHistorial(
            dias: (int) config('ia.demo.dias', 300),
            baseDiaria: (int) config('ia.demo.base_diaria', 8),
            semilla: (int) config('ia.demo.semilla', 20261125),
        );

        $ordenes = $generador->generar([
            'clientes' => $clientes,
            'servicios' => $servicios->map(fn ($servicio) => [
                'id' => $servicio->id,
                'precio' => (float) $servicio->precio,
            ])->all(),
            'tipos' => $tipos->map(fn ($tipo) => [
                'id' => $tipo->id,
                'precio' => (float) $tipo->precio,
            ])->all(),
            'usuarios' => $usuarios,
        ]);

        $asistencias = $generador->planAsistencias($trabajadores);

        $this->persistir($ordenes, $asistencias, $metodos);

        // La historia cambió: el modelo cacheado ya no representa estos datos.
        Cache::forget('ia.eta.modelo.v1');

        $this->resumir($ordenes);
    }

    private function verificarEntorno(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException(
                'HistorialIaSeeder es solo para local/testing: no se ejecuta en producción.'
            );
        }

        if (Lavado::query()->where('estado', 'confirmado')->exists()) {
            throw new RuntimeException(
                'Ya existe historia confirmada. Para regenerar la demo usa '
                .'`php artisan migrate:fresh --seed` y luego este seeder.'
            );
        }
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

        foreach ($sinVehiculo as $cliente) {
            $this->crearVehiculo($cliente);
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

        $this->crearVehiculo($cliente);

        // Uno de cada cuatro clientes tiene un segundo vehículo.
        if ($indice % 4 === 0) {
            $this->crearVehiculo($cliente);
        }
    }

    private function crearVehiculo(Cliente $cliente): void
    {
        Vehiculo::create([
            'placa' => $this->siguientePlaca(),
            'cliente_id' => $cliente->id,
            'marca' => self::MARCAS[$this->secuenciaPlaca % count(self::MARCAS)],
            'modelo' => 'Modelo '.($this->secuenciaPlaca + 1),
            'color' => 'Blanco',
        ]);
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
     * @param  array<int, array<string, mixed>>  $ordenes
     * @param  array<int, array{trabajador_id: int, fecha: string, hora_entrada: string}>  $asistencias
     * @param  array<int, int>  $metodos
     */
    private function persistir(array $ordenes, array $asistencias, array $metodos): void
    {
        DB::transaction(function () use ($ordenes, $asistencias, $metodos) {
            $cantidadMetodos = count($metodos);

            foreach ($ordenes as $indice => $orden) {
                $inicio = CarbonImmutable::parse($orden['inicio']);
                $fin = CarbonImmutable::parse($orden['fin']);

                $lavado = new Lavado([
                    'cliente_id' => $orden['cliente_id'],
                    'vehiculo_id' => $orden['vehiculo_id'],
                    'tipo_vehiculo_id' => $orden['tipo_vehiculo_id'],
                    'fecha' => $orden['fecha'],
                    'estado' => 'confirmado',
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
