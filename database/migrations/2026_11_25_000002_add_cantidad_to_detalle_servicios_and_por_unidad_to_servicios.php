<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Servicios cobrables por unidad (p. ej. pulido de faros): `por_unidad`
     * marca el servicio y `cantidad` guarda cuántas unidades se agregaron a
     * cada lavado. El resto de servicios mantiene cantidad 1.
     */
    public function up(): void
    {
        Schema::table('servicios', function (Blueprint $table) {
            $table->boolean('por_unidad')->default(false)->after('precio');
        });

        Schema::table('detalle_servicios', function (Blueprint $table) {
            $table->unsignedSmallInteger('cantidad')->default(1)->after('servicio_id');
        });
    }

    public function down(): void
    {
        Schema::table('detalle_servicios', function (Blueprint $table) {
            $table->dropColumn('cantidad');
        });

        Schema::table('servicios', function (Blueprint $table) {
            $table->dropColumn('por_unidad');
        });
    }
};
