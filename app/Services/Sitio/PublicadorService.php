<?php

namespace App\Services\Sitio;

use App\Models\Sitio\SitioAjuste;
use App\Models\Sitio\SitioPagina;
use App\Models\Sitio\SitioVersion;
use App\Services\AuditService;
use Illuminate\Support\Facades\DB;

/**
 * Publicación atómica de páginas y ajustes, con historial de versiones.
 */
class PublicadorService
{
    public function __construct(
        private readonly SitioWebService $sitio,
        private readonly SitioBorradorService $borrador,
        private readonly AuditService $auditoria,
    ) {}

    /**
     * Copia el borrador a publicado y guarda una versión.
     */
    public function publicar(SitioPagina $pagina, ?int $userId = null, string $motivo = 'Publicación'): SitioPagina
    {
        $documento = $pagina->borrador ?? $pagina->publicado ?? SitioDefaults::pagina($pagina->slug);
        $documento = $this->borrador->limpiarDocumento($pagina->slug, $documento);
        $versionAnterior = (int) $pagina->version;

        DB::transaction(function () use ($pagina, $documento, $versionAnterior, $userId, $motivo) {
            $this->auditoria->anotarAccion(
                'publicó la página '.$pagina->nombre,
                SitioPagina::class,
                $pagina->id
            );

            $pagina->publicado = $documento;
            $pagina->version = $versionAnterior + 1;
            $pagina->publicado_en = now();
            $pagina->updated_by = $userId;
            $pagina->save();

            SitioVersion::create([
                'sitio_pagina_id' => $pagina->id,
                'version' => $pagina->version,
                'snapshot' => $documento,
                'user_id' => $userId,
                'motivo' => $motivo,
            ]);
        });

        $this->sitio->olvidarCache($pagina->slug, $versionAnterior);
        $this->sitio->olvidarCache($pagina->slug, (int) $pagina->version);

        return $pagina->refresh();
    }

    /**
     * Descarta los cambios sin publicar.
     */
    public function descartar(SitioPagina $pagina): SitioPagina
    {
        $pagina->borrador = $pagina->publicado;
        $pagina->save();

        $this->sitio->olvidarCache($pagina->slug, (int) $pagina->version);

        return $pagina;
    }

    /**
     * Restaura una versión como borrador (no publica todavía).
     */
    public function restaurar(SitioPagina $pagina, SitioVersion $version, ?int $userId = null): SitioPagina
    {
        $pagina->borrador = $version->snapshot;
        $pagina->updated_by = $userId;
        $pagina->save();

        $this->sitio->olvidarCache($pagina->slug, (int) $pagina->version);

        return $pagina;
    }

    /**
     * Publica los ajustes globales de un grupo (identidad, contacto...).
     */
    public function publicarAjuste(string $clave, ?int $userId = null): void
    {
        $ajuste = SitioAjuste::firstOrCreate(['clave' => $clave]);
        $valor = $ajuste->borrador ?? $ajuste->valor;

        if ($valor === null) {
            return;
        }

        $this->auditoria->anotarAccion('publicó los ajustes de '.$clave, SitioAjuste::class, $ajuste->id);

        $ajuste->valor = $valor;
        $ajuste->save();

        $this->sitio->olvidarCache();
    }

    /**
     * ¿Hay cambios sin publicar en la página?
     */
    public function hayCambios(SitioPagina $pagina): bool
    {
        return $pagina->borrador !== null && $pagina->borrador !== $pagina->publicado;
    }
}
