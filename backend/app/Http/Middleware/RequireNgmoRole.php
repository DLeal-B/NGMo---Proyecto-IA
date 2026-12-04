<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireNgmoRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->attributes->get('ngmoUser');

        if (! $user || strtolower((string) $user->rol) !== strtolower($role)) {
            return response()->json(['message' => 'No tienes permiso para esta acción'], 403);
        }

        return $next($request);
    }
}
