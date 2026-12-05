<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class NgmoController extends Controller
{
    public function index(Request $request): View
    {
        $user = $this->currentUser($request);
        $canViewUnverifiedNames = $user && in_array($user['rol'], ['admin', 'policia'], true);
        $incidents = DB::table('Avisos as a')
            ->join('Users as u', 'a.IdUser', '=', 'u.IdUser')
            ->join('Delincuentes as d', 'a.IdDelincuent', '=', 'd.IdDelincuent')
            ->orderByDesc('a.FechaCreacion')
            ->select('a.*', 'u.Name as UserName', 'd.Name as DelincuentName')
            ->get()
            ->map(fn (object $incident): array => $this->incidentData($incident, $canViewUnverifiedNames))
            ->all();

        return view('ngmo', [
            'bootstrap' => [
                'incidents' => $incidents,
                'user' => $user,
                'flashMessage' => $request->session()->get('status'),
                'errorMessage' => $request->session()->get('errors')?->first(),
            ],
        ]);
    }

    public function styles(): BinaryFileResponse
    {
        return response()->file(base_path('../styles.css'), ['Content-Type' => 'text/css']);
    }

    public function script(): BinaryFileResponse
    {
        return response()->file(base_path('../dist/app.js'), ['Content-Type' => 'text/javascript']);
    }

    public function login(Request $request): RedirectResponse
    {
        $input = $request->validate([
            'name' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);
        $name = mb_strtolower(trim($input['name']));
        $user = DB::table('Users')->whereRaw('LOWER(Name) = ?', [$name])->first();

        if (! $user || ! Hash::check($input['password'], $user->Contrasenya)) {
            return back()->withErrors(['login' => 'Usuario o contraseña incorrectos']);
        }

        $request->session()->regenerate();
        $request->session()->put('ngmo_user_id', (int) $user->IdUser);

        return redirect()->route('home')->with('status', 'Sesión iniciada correctamente');
    }

    public function register(Request $request): RedirectResponse
    {
        $input = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'password' => ['required', 'string', 'min:4', 'max:256'],
        ]);
        $name = mb_strtolower(trim($input['name']));

        if (DB::table('Users')->whereRaw('LOWER(Name) = ?', [$name])->exists()) {
            return back()->withErrors(['register' => 'Ese usuario ya existe']);
        }

        $userId = DB::table('Users')->insertGetId([
            'Name' => $name,
            'Contrasenya' => Hash::make($input['password']),
            'Rol' => null,
        ], 'IdUser');

        $request->session()->regenerate();
        $request->session()->put('ngmo_user_id', (int) $userId);

        return redirect()->route('home')->with('status', 'Cuenta creada; ya puedes publicar avisos');
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->forget('ngmo_user_id');
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('status', 'Sesión cerrada correctamente');
    }

    public function store(Request $request): RedirectResponse
    {
        $input = $request->validate([
            'type' => ['required', 'in:Robo,Agresión,Vandalismo,Hurto'],
            'delinquent' => ['required', 'string', 'max:100'],
            'description' => ['required', 'string', 'max:5000'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);
        $userId = (int) $request->session()->get('ngmo_user_id');
        $delinquentName = trim($input['delinquent']);

        DB::transaction(function () use ($input, $userId, $delinquentName): void {
            $delinquentId = DB::table('Delincuentes')
                ->whereRaw('LOWER(Name) = ?', [mb_strtolower($delinquentName)])
                ->value('IdDelincuent');
            if (! $delinquentId) {
                $delinquentId = DB::table('Delincuentes')->insertGetId([
                    'Name' => $delinquentName,
                ], 'IdDelincuent');
            }

            DB::table('Avisos')->insert([
                'TitolAvis' => $input['type'].' reportado por la comunidad',
                'Ubicacion' => sprintf('%.5f, %.5f', $input['latitude'], $input['longitude']),
                'Descripcion' => trim($input['description']),
                'Type' => $input['type'],
                'Latitude' => $input['latitude'],
                'Longitude' => $input['longitude'],
                'Severity' => 'Pendiente',
                'FechaCreacion' => now()->utc()->format('Y-m-d H:i:s'),
                'Verificado' => false,
                'IdUser' => $userId,
                'IdDelincuent' => $delinquentId,
            ]);
        });

        return redirect()->route('home')->with('status', 'Aviso publicado y añadido al mapa');
    }

    public function verify(int $id): RedirectResponse
    {
        $updated = DB::table('Avisos')
            ->where('IdAvisos', $id)
            ->update(['Verificado' => true]);
        abort_unless($updated || DB::table('Avisos')->where('IdAvisos', $id)->exists(), 404);

        return redirect()->route('home')->with('status', 'Aviso certificado correctamente');
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $input = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'type' => ['required', 'in:Robo,Agresión,Vandalismo,Hurto'],
            'place' => ['required', 'string', 'max:200'],
            'severity' => ['required', 'in:Leve,Medio,Muy grave,Pendiente'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);
        $incident = DB::table('Avisos')->where('IdAvisos', $id)->first();
        abort_unless($incident, 404);

        DB::table('Avisos')->where('IdAvisos', $id)->update([
            'TitolAvis' => trim($input['title']),
            'Type' => $input['type'],
            'Ubicacion' => trim($input['place']),
            'Severity' => $input['severity'],
            'Latitude' => $input['latitude'],
            'Longitude' => $input['longitude'],
        ]);

        return redirect()->route('home')->with('status', 'Aviso actualizado');
    }

    public function destroy(int $id): RedirectResponse
    {
        abort_unless(DB::table('Avisos')->where('IdAvisos', $id)->delete(), 404);

        return redirect()->route('home')->with('status', 'Aviso eliminado');
    }

    private function currentUser(Request $request): ?array
    {
        $user = DB::table('Users')
            ->where('IdUser', $request->session()->get('ngmo_user_id'))
            ->first();

        return $user ? [
            'id' => (int) $user->IdUser,
            'name' => $user->Name,
            'rol' => $user->Rol,
        ] : null;
    }

    private function incidentData(object $incident, bool $canViewUnverifiedNames): array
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
            'delincuentName' => $incident->Verificado || $canViewUnverifiedNames ? $incident->DelincuentName : null,
        ];
    }
}
