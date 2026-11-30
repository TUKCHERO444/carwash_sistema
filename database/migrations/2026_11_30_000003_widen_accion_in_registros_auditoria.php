<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Amplía `registros_auditoria.accion` de varchar(30) a varchar(150).
 *
 * Las acciones compuestas del editor del sitio ("publicó la página
 * Quiénes somos", "publicó los ajustes de identidad") superan los 30
 * caracteres y en MySQL estricto provocaban un error de longitud.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('registros_auditoria', function (Blueprint $table) {
            $table->string('accion', 150)->change();
        });
    }

    public function down(): void
    {
        $expr = DB::getDriverName() === 'sqlite' ? 'LENGTH(accion)' : 'CHAR_LENGTH(accion)';

        $hayAccionesLargas = DB::table('registros_auditoria')
            ->whereRaw("{$expr} > 30")
            ->exists();

        if ($hayAccionesLargas) {
            throw new RuntimeException(
                'No se puede volver a varchar(30): existen acciones de más de 30 caracteres. '
                .'Limpie o archive esos registros antes de revertir.'
            );
        }

        Schema::table('registros_auditoria', function (Blueprint $table) {
            $table->string('accion', 30)->change();
        });
    }
};
