<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Alinea las fotos de marcas y servicios con las de productos/lavados.
 *
 * Cloudinary devuelve `secure_url` y una URL con carpeta o transformación
 * puede superar los 255 caracteres; en esos casos MySQL estricto rechazaba
 * el guardado.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('marcas', function (Blueprint $table) {
            $table->text('foto')->nullable()->change();
        });

        Schema::table('servicios', function (Blueprint $table) {
            $table->text('imagen')->nullable()->change();
        });
    }

    public function down(): void
    {
        $expr = DB::getDriverName() === 'sqlite' ? 'LENGTH(%s)' : 'CHAR_LENGTH(%s)';

        $marcaLarga = DB::table('marcas')
            ->whereRaw(sprintf($expr, 'foto').' > 255')
            ->exists();

        $servicioLargo = DB::table('servicios')
            ->whereRaw(sprintf($expr, 'imagen').' > 255')
            ->exists();

        if ($marcaLarga || $servicioLargo) {
            throw new RuntimeException(
                'No se puede volver a varchar(255): hay URLs de imagen de más de 255 caracteres.'
            );
        }

        Schema::table('marcas', function (Blueprint $table) {
            $table->string('foto', 255)->nullable()->change();
        });

        Schema::table('servicios', function (Blueprint $table) {
            $table->string('imagen', 255)->nullable()->change();
        });
    }
};
