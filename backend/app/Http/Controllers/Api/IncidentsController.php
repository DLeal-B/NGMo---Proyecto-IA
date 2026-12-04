<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class IncidentsController extends Controller
{
    public function index(): JsonResponse
    {
        $incidents = DB::table('Avisos as a')
            ->join('Users as u', 'a.IdUser', '=', 'u.IdUser')
            ->join('Delincuentes as d', 'a.IdDelincuent', '=', 'd.IdDelincuent')
            ->orderByDesc('a.FechaCreacion')
            ->select('a.*', 'u.Name as UserName', 'd.Name as DelincuentName')
            ->get()
            ->map(fn (object $incident): array => $this->responseData($incident));

        return response()->json($incidents);
    }

    public function show(int $id): JsonResponse
    {
        $incident = $this->findIncident($id);

        return $incident
            ? response()->json($this->responseData($incident))
            : response()->json(['message' => 'Aviso no encontrado'], 404);
    }

    public function store(Request $request): JsonResponse
    {
        $input = $this->validatedIncident($request);
        $user = $request->attributes->get('ngmoUser');

        if ((int) $input['idUser'] !== (int) $user->id) {
            return response()->json(['message' => 'El usuario indicado no coincide con la sesión'], 403);
        }
        if (! DB::table('Delincuentes')->where('IdDelincuent', $input['idDelincuent'])->exists()) {
            return response()->json(['message' => 'El delincuente no existe'], 400);
        }

        $id = DB::table('Avisos')->insertGetId([
            ...$this->incidentData($input),
            'FechaCreacion' => now()->utc()->format('Y-m-d H:i:s'),
            'Verificado' => false,
        ], 'IdAvisos');

        return $this->show($id);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $incident = DB::table('Avisos')->where('IdAvisos', $id)->first();
        if (! $incident) {
            return response()->json(['message' => 'Aviso no encontrado'], 404);
        }

        $input = $this->validatedIncident($request);
        if (! DB::table('Users')->where('IdUser', $input['idUser'])->exists()
            || ! DB::table('Delincuentes')->where('IdDelincuent', $input['idDelincuent'])->exists()) {
            return response()->json(['message' => 'Las relaciones indicadas no existen'], 400);
        }

        DB::table('Avisos')->where('IdAvisos', $id)->update($this->incidentData($input));

        return $this->show($id);
    }

    public function verify(int $id): JsonResponse
    {
        $updated = DB::table('Avisos')->where('IdAvisos', $id)->update(['Verificado' => true]);
        if (! $updated && ! DB::table('Avisos')->where('IdAvisos', $id)->exists()) {
            return response()->json(['message' => 'Aviso no encontrado'], 404);
        }

        return $this->show($id);
    }

    public function destroy(int $id): JsonResponse
    {
        $deleted = DB::table('Avisos')->where('IdAvisos', $id)->delete();

        return $deleted
            ? response()->json(null, 204)
            : response()->json(['message' => 'Aviso no encontrado'], 404);
    }

    private function validatedIncident(Request $request): array
    {
        return $request->validate([
            'titolAvis' => ['required', 'string', 'max:200'],
            'ubicacion' => ['required', 'string', 'max:200'],
            'descripcion' => ['required', 'string'],
            'type' => ['required', 'string', 'max:50'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'severity' => ['required', 'string', 'max:50'],
            'idUser' => ['required', 'integer'],
            'idDelincuent' => ['required', 'integer'],
        ]);
    }

    private function incidentData(array $input): array
    {
        return [
            'TitolAvis' => trim($input['titolAvis']),
            'Ubicacion' => trim($input['ubicacion']),
            'Descripcion' => trim($input['descripcion']),
            'Type' => trim($input['type']),
            'Latitude' => $input['latitude'],
            'Longitude' => $input['longitude'],
            'Severity' => trim($input['severity']),
            'IdUser' => $input['idUser'],
            'IdDelincuent' => $input['idDelincuent'],
        ];
    }

    private function findIncident(int $id): ?object
    {
        return DB::table('Avisos as a')
            ->join('Users as u', 'a.IdUser', '=', 'u.IdUser')
            ->join('Delincuentes as d', 'a.IdDelincuent', '=', 'd.IdDelincuent')
            ->where('a.IdAvisos', $id)
            ->select('a.*', 'u.Name as UserName', 'd.Name as DelincuentName')
            ->first();
    }

    private function responseData(object $incident): array
    {
        return [
            'idAvisos' => (int) $incident->IdAvisos,
            'titolAvis' => $incident->TitolAvis,
            'ubicacion' => $incident->Ubicacion,
            'descripcion' => $incident->Descripcion,
            'type' => $incident->Type,
            'latitude' => (float) $incident->Latitude,
            'longitude' => (float) $incident->Longitude,
            'severity' => $incident->Severity,
            'fechaCreacion' => Carbon::parse($incident->FechaCreacion, 'UTC')->toISOString(),
            'verificado' => (bool) $incident->Verificado,
            'idUser' => (int) $incident->IdUser,
            'userName' => $incident->UserName,
            'idDelincuent' => (int) $incident->IdDelincuent,
            'delincuentName' => $incident->DelincuentName,
        ];
    }
}
