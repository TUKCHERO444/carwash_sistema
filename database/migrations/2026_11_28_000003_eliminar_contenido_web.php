<?php

use App\Services\Sitio\SitioLegadoService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Importa los datos del panel histórico `contenido-web` y elimina la tabla.
     *
     * La importación se hace antes del drop para no perder textos/toggles de
     * instalaciones antiguas. Solo pisa páginas que siguen con el contenido
     * por defecto; las ya editadas en el panel nuevo se respetan.
     */
    public function up(): void
    {
        if (! Schema::hasTable('contenido_web')) {
            return;
        }

        if (DB::table('contenido_web')->exists()) {
            app(SitioLegadoService::class)->importar();
        }

        Schema::dropIfExists('contenido_web');
    }

    /**
     * Recrea la estructura vacía (los datos no se restauran).
     */
    public function down(): void
    {
        if (Schema::hasTable('contenido_web')) {
            return;
        }

        Schema::create('contenido_web', function (Blueprint $table) {
            $table->id();
            $table->string('clave', 100)->unique();
            $table->text('valor')->nullable();
            $table->string('tipo', 10)->default('string');
            $table->timestamps();
        });
    }
};
