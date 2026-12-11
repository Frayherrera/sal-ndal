<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Restringe un grupo de rutas a ciertos roles (uso: `rol:admin` o `rol:vendedor,admin`).
 *
 * - Usuario desactivado: cierra la sesión y vuelve al login.
 * - Rol no permitido: un GET va a la pantalla de inicio de su rol; lo demás responde 403.
 */
class VerificarRol
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        /** @var User|null $user */
        $user = $request->user();

        if (! $user) {
            return redirect()->guest(route('login'));
        }

        if (! $user->activo) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors(['email' => 'Tu cuenta está desactivada. Habla con el administrador.']);
        }

        if (! in_array($user->rol, $roles, true)) {
            abort_unless($request->isMethod('GET') || $request->isMethod('HEAD'), 403);

            return redirect()->route($user->rutaInicio());
        }

        return $next($request);
    }
}
