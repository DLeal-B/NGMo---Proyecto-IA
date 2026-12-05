<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class RequireNgmoRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = DB::table('Users')
            ->where('IdUser', $request->session()->get('ngmo_user_id'))
            ->first();

        if (! $user || strtolower((string) $user->Rol) !== strtolower($role)) {
            abort(403, 'No tienes permiso para esta acción');
        }

        return $next($request);
    }
}
