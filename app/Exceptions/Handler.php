<?php

namespace App\Exceptions;

use Throwable;
use Illuminate\Http\Request;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Auth\Access\AuthorizationException;
use Spatie\Permission\Exceptions\UnauthorizedException as SpatieUnauthorized;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class Handler extends ExceptionHandler
{
    public function register(): void
    {
        // Manejo de errores 419 - CSRF Token expirado
        $this->renderable(function (TokenMismatchException $e, Request $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Tu sesión expiró. Vuelve a iniciar sesión.'], 419);
            }

            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            return redirect()->guest(route('login'))
                ->with('status', 'Tu sesión expiró por inactividad.');
        });

        // Manejo ÚNICO y CONSOLIDADO de todos los errores 403 (Forbidden)
        $this->renderable(function (Throwable $e, Request $request) {
            // Verificar si es un error 403 de cualquier tipo
            $is403 = $e instanceof AuthorizationException
                || $e instanceof SpatieUnauthorized
                || $e instanceof AccessDeniedHttpException
                || ($e instanceof HttpExceptionInterface && $e->getStatusCode() === 403);

            if (!$is403) {
                return null; // No manejar esta excepción, dejar que continúe
            }

            // Es un 403, proceder con el manejo
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Forbidden'], 403);
            }

            // Detectar peticiones de Livewire
            // CORRECCIÓN: Solo verificar existencia del header, sin usar filled()
            if ($request->hasHeader('X-Livewire')) {
                return redirect()->route('dashboard');
            }

            // Para peticiones HTTP normales
            return redirect()->route('dashboard')
                ->with('warning', 'No tienes permisos para acceder a esa página.');
        });
    }

    protected function unauthenticated($request, AuthenticationException $exception)
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => 'No autenticado.'], 401);
        }
        return redirect()->guest(route('login'));
    }

    public function render($request, Throwable $e)
    {
        // Simplificado: sin duplicación de lógica
        // Los renderable() ya manejan los casos específicos
        return parent::render($request, $e);
    }
}
