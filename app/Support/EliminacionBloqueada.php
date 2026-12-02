<?php

namespace App\Support;

use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Aviso global de "eliminación bloqueada" por integridad referencial.
 *
 * La base de datos usa FK `restrict` para proteger los registros que ya tienen
 * vínculos (ventas, compras, pagos, caja, inventario, auditoría, etc.). Antes,
 * cuando un controlador no lo verificaba, la excepción de la base de datos
 * llegaba a la pantalla como error 500. Ahora el sistema responde con un flash
 * que `resources/js/eliminacion-bloqueada.js` convierte en un modal de
 * advertencia, sin exponer la excepción al usuario.
 */
final class EliminacionBloqueada
{
    /**
     * Clave de sesión que consume `resources/js/eliminacion-bloqueada.js`.
     */
    public const FLASH_KEY = 'eliminacion_bloqueada';

    /**
     * Mensaje usado cuando el bloqueo se detecta en el manejador global y no
     * se conoce el nombre del registro que se intentó eliminar.
     */
    public const MENSAJE_GENERICO = 'No se puede eliminar este registro porque tiene datos vinculados en otros módulos del sistema.';

    /**
     * Añade el aviso de eliminación bloqueada a un redirect.
     *
     * Se mantiene también el flash `error` para que el banner de las vistas
     * siga funcionando aunque el JavaScript no esté disponible.
     */
    public static function adjuntar(RedirectResponse $redirect, ?string $mensaje = null): RedirectResponse
    {
        $mensaje ??= self::MENSAJE_GENERICO;

        return $redirect
            ->with('error', $mensaje)
            ->with(self::FLASH_KEY, ['mensaje' => $mensaje]);
    }

    /**
     * Redirect a una ruta/URL con el aviso de eliminación bloqueada.
     */
    public static function redirigir(string $url, ?string $mensaje = null): RedirectResponse
    {
        return self::adjuntar(redirect($url), $mensaje);
    }

    /**
     * Indica si la excepción corresponde a una FK que impide borrar el
     * registro. Se comprueba el SQLSTATE 23000 y el mensaje del motor, porque
     * el mismo estado se usa para otros constraints (por ejemplo, NOT NULL).
     *
     * Cubre SQLite, MySQL/MariaDB, PostgreSQL y SQL Server.
     */
    public static function esViolacionDeVinculos(QueryException $e): bool
    {
        $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());

        if ($sqlState !== '23000') {
            return false;
        }

        return preg_match('/foreign key|parent row|reference constraint/i', $e->getMessage()) === 1;
    }

    /**
     * Respuesta estándar ante una eliminación bloqueada: redirect con el
     * flash para el modal o JSON 409 si la petición es AJAX.
     */
    public static function respuesta(Request $request): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'message' => self::MENSAJE_GENERICO,
                'vinculado' => true,
            ], 409);
        }

        return self::adjuntar(redirect()->back(fallback: route('dashboard')));
    }
}
