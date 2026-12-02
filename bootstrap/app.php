<?php

use App\Http\Middleware\CheckUserActivo;
use App\Http\Middleware\EnsureCliente;
use App\Http\Middleware\SecurityHeaders;
use App\Support\EliminacionBloqueada;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Spatie\Permission\Exceptions\UnauthorizedException;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustHosts();

        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
            'cliente' => EnsureCliente::class,
        ]);

        $middleware->appendToGroup('web', CheckUserActivo::class);
        $middleware->appendToGroup('web', SecurityHeaders::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Guest en la zona pública va al login de cuenta, no al operativo.
        $exceptions->render(function (AuthenticationException $e, $request) {
            if (($request->is('cuenta') || $request->is('cuenta/*')) && ! $request->expectsJson()) {
                return redirect()->guest(route('cuenta.login'));
            }
        });

        $exceptions->render(function (UnauthorizedException $e, $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'No tienes permisos para realizar esta acción.',
                ], 403);
            }

            return redirect()->route('dashboard')
                ->with('error', 'No tienes permisos para acceder a esta sección.');
        });

        // Red de seguridad: si una eliminación choca con una FK `restrict`, no
        // se muestra la excepción de Laravel; se avisa con el modal global de
        // "eliminación bloqueada" (resources/js/eliminacion-bloqueada.js).
        $exceptions->render(function (QueryException $e, $request) {
            if (! $request->isMethod('DELETE') || ! EliminacionBloqueada::esViolacionDeVinculos($e)) {
                return null;
            }

            return EliminacionBloqueada::respuesta($request);
        });
    })->create();
