<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class UsersController extends Controller
{
    public function active(): JsonResponse
    {
        return response()->json(
            DB::table('Users as u')
                ->leftJoin('Avisos as a', 'u.IdUser', '=', 'a.IdUser')
                ->where(function ($query): void {
                    $query->whereNull('u.Rol')->orWhere('u.Rol', '!=', 'Policia');
                })
                ->groupBy('u.IdUser', 'u.Name', 'u.Rol')
                ->orderByDesc('Avisos')
                ->orderBy('u.Name')
                ->select('u.IdUser as idUser', 'u.Name as name', 'u.Rol as rol')
                ->selectRaw('COUNT(a.IdAvisos) as avisos')
                ->get()
        );
    }
}
