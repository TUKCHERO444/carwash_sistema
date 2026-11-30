<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Exige nombre en clientes.
 *
 * Antes de aplicar NOT NULL verifica que no queden nombres nulos/vacíos y
 * falla con un mensaje explícito si aún existen. La limpieza de esos datos
 * es manual (no se borran ni se inventan nombres automáticamente).
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->exigirNombres();

        Schema::table('clientes', function (Blueprint $table) {
            $table->string('nombre', 50)->nullable(false)->change();
        });

        if (DB::getDriverName() === 'mysql') {
            try {
                DB::statement(
                    'ALTER TABLE clientes ADD CONSTRAINT clientes_nombre_no_vacio '
                    ."CHECK (nombre IS NOT NULL AND nombre <> '')"
                );
            } catch (Throwable) {
                // MySQL/MariaDB antiguos pueden no aplicar CHECK: la validación
                // de aplicación y el NOT NULL siguen protegiendo el dato.
            }
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            try {
                DB::statement('ALTER TABLE clientes DROP CHECK clientes_nombre_no_vacio');
            } catch (Throwable) {
                try {
                    DB::statement('ALTER TABLE clientes DROP CONSTRAINT clientes_nombre_no_vacio');
                } catch (Throwable) {
                }
            }
        }

        Schema::table('clientes', function (Blueprint $table) {
            $table->string('nombre', 50)->nullable()->change();
        });
    }

    private function exigirNombres(): void
    {
        if (! Schema::hasTable('clientes')) {
            return;
        }

        $faltantes = DB::table('clientes')
            ->where(function ($query) {
                $query->whereNull('nombre')->orWhereRaw("TRIM(nombre) = ''");
            })
            ->pluck('id');

        if ($faltantes->isNotEmpty()) {
            throw new RuntimeException(
                'No se puede aplicar NOT NULL en clientes.nombre: hay clientes sin nombre (IDs: '
                .$faltantes->implode(', ')
                .'). Complete o elimine esos registros antes de ejecutar la migración.'
            );
        }
    }
};
