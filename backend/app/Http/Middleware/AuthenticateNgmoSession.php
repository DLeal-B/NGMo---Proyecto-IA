<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateNgmoSession
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->cookie('ngmo-session');
        $session = $token
            ? DB::table('NgmoSessions')
                ->join('Users', 'NgmoSessions.IdUser', '=', 'Users.IdUser')
                ->where('NgmoSessions.Token', $token)
                ->select('Users.IdUser as id', 'Users.Name as name', 'Users.Rol as rol')
                ->first()
            : null;

        if (! $session) {
            return response()->json(['message' => 'No hay una sesión activa'], 401);
        }

        $request->attributes->set('ngmoUser', $session);

        return $next($request);
    }
}
