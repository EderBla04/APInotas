<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Identifica al usuario actual a partir del header `X-User-Id`.
 *
 * Es un sustituto simple de un sistema de autenticación real (Sanctum/JWT).
 * Toda la lógica de propiedad usa $request->user(), así que cambiar a un
 * guard de verdad no requiere tocar los controladores.
 */
class IdentifyUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $userId = $request->header('X-User-Id');

        $user = $userId ? User::find($userId) : null;

        if (! $user) {
            return response()->json([
                'message' => 'Falta o es inválido el header X-User-Id.',
            ], 401);
        }

        $request->setUserResolver(fn () => $user);

        return $next($request);
    }
}
