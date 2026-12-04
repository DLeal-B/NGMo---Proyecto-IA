<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DelincuentesController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(
            DB::table('Delincuentes')
                ->orderBy('Name')
                ->get(['IdDelincuent as idDelincuent', 'Name as name'])
        );
    }

    public function store(Request $request): JsonResponse
    {
        $input = $request->validate(['name' => ['required', 'string', 'max:100']]);
        $id = DB::table('Delincuentes')->insertGetId(['Name' => trim($input['name'])], 'IdDelincuent');

        return response()->json([
            'idDelincuent' => $id,
            'name' => trim($input['name']),
        ], 201);
    }
}
