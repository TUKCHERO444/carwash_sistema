<?php

namespace App\Http\Controllers\Sitio;

use App\Http\Controllers\Controller;
use App\Http\Controllers\PaginaInicioController;
use App\Services\Sitio\SitioWebService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Renderiza una página pública con el borrador del panel.
 *
 * La URL llega firmada y temporal; solo un usuario con permiso puede
 * generarla. Además se marca como noindex para que no se indexe.
 */
class SitioWebPreviewController extends Controller
{
    public function __construct(private readonly SitioWebService $sitio) {}

    public function show(Request $request, string $pagina): Response
    {
        $acciones = [
            'inicio' => ['index', []],
            'servicios' => ['servicios', []],
            'productos' => ['productos', [$request]],
            'marcas' => ['marcas', []],
            'quienes-somos' => ['quienesSomos', []],
            'cotiza' => ['cotiza', []],
            'legal-terminos' => ['terminos', []],
            'legal-privacidad' => ['privacidad', []],
            'legal-reclamaciones' => ['reclamaciones', []],
        ];

        abort_unless(isset($acciones[$pagina]), 404);

        [$metodo, $parametros] = $acciones[$pagina];

        $this->sitio->activarPreview(true);
        config(['sitio.preview' => true]);

        try {
            $respuesta = app(PaginaInicioController::class)->{$metodo}(...$parametros);

            if ($respuesta instanceof View) {
                $respuesta = response($respuesta->render());
            }
        } finally {
            $this->sitio->activarPreview(false);
            config(['sitio.preview' => false]);
        }

        $respuesta->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $respuesta;
    }
}
