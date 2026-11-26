<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Nivel de suciedad declarado al registrar el ticket.
 *
 * Es la única variable del estado del vehículo que el sistema puede observar
 * (el resto —barro, interior, clima— no se captura). Se usa como feature del
 * modelo ETA y permite que un auto sucio se estime distinto de uno limpio.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lavados', function (Blueprint $table) {
            $table->string('nivel_suciedad', 20)
                ->default('normal')
                ->after('estado');
        });
    }

    public function down(): void
    {
        Schema::table('lavados', function (Blueprint $table) {
            $table->dropColumn('nivel_suciedad');
        });
    }
};
