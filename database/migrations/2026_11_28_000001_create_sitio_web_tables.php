<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Fundaciones del "Estudio del sitio": documentos por página con borrador
     * y publicación, historial de versiones, biblioteca de medios, ajustes
     * globales y equipo de la web.
     *
     * Feature: sitio-web-editor.
     */
    public function up(): void
    {
        Schema::create('sitio_paginas', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 60)->unique();
            $table->string('nombre', 80);
            $table->json('publicado')->nullable();
            $table->json('borrador')->nullable();
            $table->unsignedInteger('version')->default(0);
            $table->timestamp('publicado_en')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('sitio_versiones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sitio_pagina_id')->constrained('sitio_paginas')->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->json('snapshot');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('motivo', 120)->default('Publicación');
            $table->timestamps();

            $table->index(['sitio_pagina_id', 'version']);
        });

        Schema::create('sitio_medios', function (Blueprint $table) {
            $table->id();
            $table->string('disco', 20)->default('cloudinary');
            $table->string('url', 500);
            $table->string('public_id', 200)->nullable();
            $table->string('alt', 160)->nullable();
            $table->unsignedInteger('ancho')->nullable();
            $table->unsignedInteger('alto')->nullable();
            $table->string('mime', 40)->nullable();
            $table->unsignedBigInteger('bytes')->nullable();
            $table->foreignId('subido_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('sitio_ajustes', function (Blueprint $table) {
            $table->id();
            $table->string('clave', 60)->unique();
            $table->json('valor')->nullable();
            $table->json('borrador')->nullable();
            $table->timestamps();
        });

        Schema::create('equipo_web', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trabajador_id')->nullable()->constrained('trabajadores')->nullOnDelete();
            $table->string('nombre', 80);
            $table->string('rol', 80);
            $table->text('detalle')->nullable();
            $table->string('foto', 500)->nullable();
            $table->string('icono', 30)->nullable();
            $table->boolean('visible')->default(true);
            $table->unsignedInteger('orden')->default(0);
            $table->timestamps();
        });

        Schema::table('categorias', function (Blueprint $table) {
            $table->boolean('visible_web')->default(true)->after('descripcion');
            $table->unsignedInteger('orden')->default(0)->after('visible_web');
            $table->string('icono', 30)->nullable()->after('orden');
            $table->string('imagen', 500)->nullable()->after('icono');
        });

        Schema::table('marcas', function (Blueprint $table) {
            $table->boolean('visible_web')->default(true)->after('foto');
            $table->unsignedInteger('orden')->default(0)->after('visible_web');
        });

        // La curaduría histórica vivía en contenido_web.marcas_web (JSON).
        // Se traslada a columnas para permitir edición con arrastre.
        if (Schema::hasTable('contenido_web')) {
            $curaduria = DB::table('contenido_web')->where('clave', 'marcas_web')->value('valor');
            $items = is_string($curaduria) ? json_decode($curaduria, true) : null;

            if (is_array($items) && $items !== []) {
                $ids = collect($items)->pluck('marca_id')->filter()->map(fn ($id) => (int) $id);

                DB::table('marcas')->update(['visible_web' => false]);

                foreach ($items as $item) {
                    if (! isset($item['marca_id'])) {
                        continue;
                    }

                    DB::table('marcas')
                        ->where('id', (int) $item['marca_id'])
                        ->update([
                            'visible_web' => true,
                            'orden' => (int) ($item['orden'] ?? 0),
                        ]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::table('marcas', function (Blueprint $table) {
            $table->dropColumn(['visible_web', 'orden']);
        });

        Schema::table('categorias', function (Blueprint $table) {
            $table->dropColumn(['visible_web', 'orden', 'icono', 'imagen']);
        });

        Schema::dropIfExists('equipo_web');
        Schema::dropIfExists('sitio_ajustes');
        Schema::dropIfExists('sitio_medios');
        Schema::dropIfExists('sitio_versiones');
        Schema::dropIfExists('sitio_paginas');
    }
};
