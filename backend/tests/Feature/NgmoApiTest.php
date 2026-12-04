<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class NgmoApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_restores_a_session_and_returns_the_legacy_shape(): void
    {
        $userId = DB::table('Users')->insertGetId([
            'Name' => 'admin',
            'Contrasenya' => Hash::make('1234'),
            'Rol' => 'Admin',
        ], 'IdUser');

        $login = $this->postJson('/api/login', [
            'name' => 'admin',
            'contrasenya' => '1234',
        ]);
        $login->assertOk()->assertJson([
            'id' => $userId,
            'name' => 'admin',
            'rol' => 'admin',
        ]);
        $cookie = $login->getCookie('ngmo-session', false);
        $this->assertNotNull($cookie);

        $this->withCredentials()->withUnencryptedCookie('ngmo-session', $cookie->getValue())
            ->getJson('/api/session')
            ->assertOk()
            ->assertJson(['id' => $userId, 'name' => 'admin', 'rol' => 'admin']);
    }

    public function test_registered_user_can_create_an_incident_with_legacy_response_fields(): void
    {
        $login = $this->postJson('/api/register', [
            'name' => 'community-user',
            'contrasenya' => 'pass1234',
        ])->assertOk();
        $cookie = $login->getCookie('ngmo-session', false);
        $userId = $login->json('id');
        $delinquentId = DB::table('Delincuentes')->insertGetId(['Name' => 'Sample'], 'IdDelincuent');

        $this->withCredentials()->withUnencryptedCookie('ngmo-session', $cookie->getValue())
            ->postJson('/api/avisos', [
                'titolAvis' => 'Robo reportado',
                'ubicacion' => 'Calle Mayor',
                'descripcion' => 'Aviso de prueba',
                'type' => 'Robo',
                'latitude' => 40.4,
                'longitude' => -3.7,
                'severity' => 'Pendiente',
                'idUser' => $userId,
                'idDelincuent' => $delinquentId,
            ])
            ->assertOk()
            ->assertJsonPath('idUser', $userId)
            ->assertJsonPath('userName', 'community-user')
            ->assertJsonPath('idDelincuent', $delinquentId)
            ->assertJsonPath('verificado', false);
    }

    public function test_only_police_can_verify_and_only_admin_can_delete_incidents(): void
    {
        $userId = DB::table('Users')->insertGetId([
            'Name' => 'policia',
            'Contrasenya' => Hash::make('1234'),
            'Rol' => 'Policia',
        ], 'IdUser');
        $delinquentId = DB::table('Delincuentes')->insertGetId(['Name' => 'Sample'], 'IdDelincuent');
        $incidentId = DB::table('Avisos')->insertGetId([
            'TitolAvis' => 'Test',
            'Ubicacion' => 'Test street',
            'Descripcion' => 'Test',
            'Type' => 'Robo',
            'Latitude' => 40.4,
            'Longitude' => -3.7,
            'Severity' => 'Leve',
            'FechaCreacion' => now()->utc()->format('Y-m-d H:i:s'),
            'Verificado' => false,
            'IdUser' => $userId,
            'IdDelincuent' => $delinquentId,
        ], 'IdAvisos');
        $policeLogin = $this->postJson('/api/login', ['name' => 'policia', 'contrasenya' => '1234']);
        $policeCookie = $policeLogin->getCookie('ngmo-session', false);
        $this->withCredentials()->withUnencryptedCookie('ngmo-session', $policeCookie->getValue())
            ->patchJson("/api/avisos/{$incidentId}/verify")
            ->assertOk()
            ->assertJsonPath('verificado', true);
        $this->withCredentials()->withUnencryptedCookie('ngmo-session', $policeCookie->getValue())
            ->deleteJson("/api/avisos/{$incidentId}")
            ->assertForbidden();
    }
}
