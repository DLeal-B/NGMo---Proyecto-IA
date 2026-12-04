<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $input = $request->validate([
            'name' => ['required', 'string'],
            'contrasenya' => ['required', 'string'],
        ]);
        $user = DB::table('Users')->where('Name', mb_strtolower(trim($input['name'])))->first();

        if (! $user || ! Hash::check($input['contrasenya'], $user->Contrasenya)) {
            return response()->json(['message' => 'Usuario o contraseña incorrectos'], 401);
        }

        return $this->createSession($user);
    }

    public function register(Request $request): JsonResponse
    {
        $input = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'contrasenya' => ['required', 'string', 'max:256'],
        ]);
        $name = mb_strtolower(trim($input['name']));

        if (DB::table('Users')->where('Name', $name)->exists()) {
            return response()->json(['message' => 'Ese usuario ya existe'], 409);
        }

        $id = DB::table('Users')->insertGetId([
            'Name' => $name,
            'Contrasenya' => Hash::make($input['contrasenya']),
            'Rol' => null,
        ], 'IdUser');
        $user = DB::table('Users')->where('IdUser', $id)->first();

        return $this->createSession($user);
    }

    public function session(Request $request): JsonResponse
    {
        return response()->json($this->userResponse($request->attributes->get('ngmoUser')));
    }

    public function logout(Request $request): JsonResponse
    {
        DB::table('NgmoSessions')->where('Token', $request->cookie('ngmo-session'))->delete();

        return response()->json(null, 204)->withCookie(cookie()->forget('ngmo-session'));
    }

    private function createSession(object $user): JsonResponse
    {
        $token = Str::random(64);
        DB::table('NgmoSessions')->insert([
            'Token' => $token,
            'CreatedAt' => now()->utc()->format('Y-m-d H:i:s'),
            'IdUser' => $user->IdUser,
        ]);

        return response()->json($this->userResponse($user))
            ->cookie(cookie('ngmo-session', $token, 0, '/', null, false, true, false, 'lax'));
    }

    private function userResponse(object $user): array
    {
        $id = property_exists($user, 'id') ? $user->id : $user->IdUser;
        $name = property_exists($user, 'name') ? $user->name : $user->Name;
        $role = property_exists($user, 'rol') ? $user->rol : $user->Rol;

        return [
            'id' => (int) $id,
            'name' => $name,
            'rol' => $role === null ? null : mb_strtolower($role),
        ];
    }
}
