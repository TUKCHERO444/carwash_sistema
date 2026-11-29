<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Actualiza la dirección publicada en el editor del sitio (ajuste "contacto").
 *
 * Solo reemplaza el valor anterior exacto para no pisar una dirección que el
 * negocio haya personalizado después.
 */
return new class extends Migration
{
    private const ANTERIOR = 'Chaclacayo, Lima, Perú';

    private const NUEVA = 'Prol. Av. Bolognesi Lote 07, Prj. Los ARENALES. CHICLAYO';

    public function up(): void
    {
        $this->reemplazar(self::ANTERIOR, self::NUEVA);
    }

    public function down(): void
    {
        $this->reemplazar(self::NUEVA, self::ANTERIOR);
    }

    private function reemplazar(string $anterior, string $nueva): void
    {
        if (! Schema::hasTable('sitio_ajustes')) {
            return;
        }

        $fila = DB::table('sitio_ajustes')->where('clave', 'contacto')->first();

        if ($fila === null) {
            return;
        }

        $cambios = [];

        foreach (['valor', 'borrador'] as $columna) {
            $datos = json_decode((string) $fila->{$columna}, true);

            if (! is_array($datos)) {
                continue;
            }

            $direccion = trim((string) ($datos['direccion'] ?? ''));

            if ($direccion !== $anterior) {
                continue;
            }

            $datos['direccion'] = $nueva;
            $cambios[$columna] = json_encode($datos, JSON_UNESCAPED_UNICODE);
        }

        if ($cambios !== []) {
            $cambios['updated_at'] = now();

            DB::table('sitio_ajustes')->where('id', $fila->id)->update($cambios);
        }
    }
};
