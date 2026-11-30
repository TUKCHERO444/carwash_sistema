<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Canoniza las placas a mayúsculas y sin guiones (ABC-123 → ABC123).
 *
 * Actualiza también las FK de tickets. Falla con un mensaje explícito si
 * dos placas distintas colisionan al quitar el guion.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->exigirSinColisiones();

        $this->soltarFkVehiculo('lavados');
        $this->soltarFkVehiculo('cambio_aceites');

        DB::transaction(function () {
            DB::table('vehiculos')->update([
                'placa' => DB::raw("UPPER(REPLACE(placa, '-', ''))"),
            ]);

            DB::table('lavados')->whereNotNull('vehiculo_id')->update([
                'vehiculo_id' => DB::raw("UPPER(REPLACE(vehiculo_id, '-', ''))"),
            ]);

            DB::table('cambio_aceites')->whereNotNull('vehiculo_id')->update([
                'vehiculo_id' => DB::raw("UPPER(REPLACE(vehiculo_id, '-', ''))"),
            ]);
        });

        Schema::table('lavados', function (Blueprint $table) {
            $table->foreign('vehiculo_id')->references('placa')->on('vehiculos')->onDelete('set null');
        });

        Schema::table('cambio_aceites', function (Blueprint $table) {
            $table->foreign('vehiculo_id')->references('placa')->on('vehiculos')->onDelete('set null');
        });
    }

    public function down(): void
    {
        // La forma con guion no se reconstruye automáticamente: se documenta
        // que esta migración de datos es irreversible. Sí se restauran las FK.
        try {
            $this->soltarFkVehiculo('lavados');
        } catch (Throwable) {
        }

        try {
            $this->soltarFkVehiculo('cambio_aceites');
        } catch (Throwable) {
        }

        Schema::table('lavados', function (Blueprint $table) {
            $table->foreign('vehiculo_id')->references('placa')->on('vehiculos')->onDelete('set null');
        });

        Schema::table('cambio_aceites', function (Blueprint $table) {
            $table->foreign('vehiculo_id')->references('placa')->on('vehiculos')->onDelete('set null');
        });
    }

    /**
     * Suelta la FK de vehiculo_id usando su nombre real. La tabla lavados
     * conserva el nombre legado `ingresos_vehiculo_id_foreign`.
     */
    private function soltarFkVehiculo(string $tabla): void
    {
        foreach (Schema::getForeignKeys($tabla) as $fk) {
            $columnas = array_values((array) ($fk['columns'] ?? []));

            if ($columnas !== ['vehiculo_id']) {
                continue;
            }

            $nombre = $fk['name'] ?? null;

            if (is_string($nombre) && $nombre !== '') {
                Schema::table($tabla, function (Blueprint $table) use ($nombre) {
                    $table->dropForeign($nombre);
                });
            } else {
                Schema::table($tabla, function (Blueprint $table) {
                    $table->dropForeign(['vehiculo_id']);
                });
            }

            return;
        }
    }

    private function exigirSinColisiones(): void
    {
        if (! Schema::hasTable('vehiculos')) {
            return;
        }

        $colisiones = DB::table('vehiculos')
            ->selectRaw("UPPER(REPLACE(placa, '-', '')) AS canonica, COUNT(*) AS total")
            ->groupBy('canonica')
            ->havingRaw('COUNT(*) > 1')
            ->limit(10)
            ->get();

        if ($colisiones->isNotEmpty()) {
            $detalle = $colisiones
                ->map(fn ($fila) => "{$fila->canonica} (×{$fila->total})")
                ->implode(', ');

            throw new RuntimeException(
                "No se pueden canonizar las placas: hay colisiones al quitar el guion ({$detalle}). "
                .'Depure los vehículos duplicados y vuelva a ejecutar la migración.'
            );
        }
    }
};
