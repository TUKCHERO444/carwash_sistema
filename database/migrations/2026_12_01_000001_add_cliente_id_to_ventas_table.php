<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Asocia cada venta a un cliente.
 *
 * La columna queda nullable para ventas históricas y pruebas que crean ventas
 * sin cliente; la aplicación exige cliente en las ventas nuevas. El backfill
 * asigna el cliente genérico 00000001 a las ventas existentes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ventas', function (Blueprint $table) {
            $table->foreignId('cliente_id')
                ->nullable()
                ->after('user_id')
                ->constrained('clientes')
                ->restrictOnDelete();
        });

        if (! DB::table('ventas')->exists()) {
            return;
        }

        $genericoId = DB::table('clientes')->where('dni', '00000001')->value('id');

        if ($genericoId === null) {
            $genericoId = DB::table('clientes')->insertGetId([
                'dni' => '00000001',
                'nombre' => 'Cliente genérico',
                'apellido_paterno' => null,
                'apellido_materno' => null,
                'telefono' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        DB::table('ventas')
            ->whereNull('cliente_id')
            ->update(['cliente_id' => $genericoId]);
    }

    public function down(): void
    {
        Schema::table('ventas', function (Blueprint $table) {
            $table->dropForeign(['cliente_id']);
            $table->dropColumn('cliente_id');
        });
    }
};
