<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateNgmoUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $userId = $request->session()->get('ngmo_user_id');
        if (! $userId || ! DB::table('Users')->where('IdUser', $userId)->exists()) {
            $request->session()->forget('ngmo_user_id');

            return redirect()->route('home')->withErrors([
                'auth' => 'Inicia sesión para realizar esta acción',
            ]);
        }

        return $next($request);
    }
}
