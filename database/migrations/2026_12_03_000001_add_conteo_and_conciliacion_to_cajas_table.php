<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Agrega el conteo declarado (cierre ciego) y el estado de conciliación
 * digital a `cajas`.
 *
 * `efectivo_contado` pasa a ser el conteo declarado por quien cierra; el
 * cierre ciego lo congela antes de revelar el esperado. Todo nullable para
 * no romper cajas cerradas antes de este cambio.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cajas', function (Blueprint $table) {
            $table->foreignId('conteo_user_id')->nullable()->after('observacion_arqueo')
                ->constrained('users')->onDelete('restrict');
            $table->dateTime('fecha_conteo')->nullable()->after('conteo_user_id');
            $table->decimal('conteo_declarado', 10, 2)->nullable()->after('fecha_conteo');
            $table->string('conciliacion_estado', 20)->nullable()->after('conteo_declarado')->index();
        });
    }

    public function down(): void
    {
        Schema::table('cajas', function (Blueprint $table) {
            $table->dropIndex(['conciliacion_estado']);
            $table->dropForeign(['conteo_user_id']);
            $table->dropColumn(['conteo_user_id', 'fecha_conteo', 'conteo_declarado', 'conciliacion_estado']);
        });
    }
};
