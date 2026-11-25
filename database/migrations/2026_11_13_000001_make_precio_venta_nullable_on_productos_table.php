<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Los productos de consumo interno no tienen precio de venta: el campo
     * queda en NULL y el listado lo muestra como "-".
     */
    public function up(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->decimal('precio_venta', 10, 2)->nullable()->change();
        });
    }

    /**
     * Revierte el cambio. Los productos sin precio pasan a 0 para poder
     * restaurar la restricción NOT NULL.
     */
    public function down(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->decimal('precio_venta', 10, 2)->nullable(false)->change();
        });
    }
};
