<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class NgmoWebTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_users_are_seeded_with_hashed_passwords_and_lowercase_roles(): void
    {
        $this->seed();

        $users = DB::table('Users')->orderBy('IdUser')->get();

        $this->assertCount(3, $users);
        $this->assertSame(['admin', 'policia', 'user'], $users->pluck('Name')->all());
        $this->assertSame(['admin', 'policia', null], $users->pluck('Rol')->all());
        $this->assertTrue(Hash::check('admin', $users[0]->Contrasenya));
        $this->assertTrue(Hash::check('policia', $users[1]->Contrasenya));
        $this->assertTrue(Hash::check('user', $users[2]->Contrasenya));
        $tables = array_map(
            fn (object $table): string => $table->name,
            DB::select("SELECT name FROM sqlite_master WHERE type = 'table' AND name IN ('Avisos', 'Delincuentes', 'Users') ORDER BY name"),
        );
        $this->assertSame(['Avisos', 'Delincuentes', 'Users'], $tables);
        $this->assertFalse(Schema::hasTable('NgmoSessions'));
    }

    public function test_registration_stores_a_hashed_password_and_no_role(): void
    {
        $this->post('/register', ['name' => 'new-user', 'password' => 'secret'])
            ->assertRedirect('/');

        $user = DB::table('Users')->where('Name', 'new-user')->first();
        $this->assertNotNull($user);
        $this->assertNull($user->Rol);
        $this->assertTrue(Hash::check('secret', $user->Contrasenya));
        $this->assertSame((int) $user->IdUser, session('ngmo_user_id'));
    }

    public function test_login_uses_the_laravel_session_and_the_api_routes_are_not_registered(): void
    {
        $this->seed();

        $this->post('/login', ['name' => 'admin', 'password' => 'admin'])
            ->assertRedirect('/');
        $this->assertSame(1, session('ngmo_user_id'));
        $this->get('/')
            ->assertOk()
            ->assertSee('window.NGMO_INITIAL_DATA')
            ->assertSee('admin', false);
        $this->get('/api/avisos')->assertNotFound();
    }

    public function test_authenticated_user_creates_report_and_role_routes_enforce_permissions(): void
    {
        $this->seed();
        $userId = DB::table('Users')->where('Name', 'user')->value('IdUser');

        $this->withSession(['ngmo_user_id' => $userId])
            ->post('/avisos', [
                'type' => 'Robo',
                'description' => 'Incidente sin nombre',
                'latitude' => 40.4,
                'longitude' => -3.7,
            ])
            ->assertSessionHasErrors('delinquent');
        $this->assertSame(0, DB::table('Avisos')->count());

        $this->withSession(['ngmo_user_id' => $userId])
            ->post('/avisos', [
                'type' => 'Robo',
                'delinquent' => 'Nombre reservado',
                'description' => 'Incidente de prueba',
                'latitude' => 40.4,
                'longitude' => -3.7,
            ])
            ->assertRedirect('/')
            ->assertSessionHas('status');

        $incident = DB::table('Avisos')->first();
        $this->assertSame((int) $userId, (int) $incident->IdUser);
        $this->assertSame(0, (int) $incident->Verificado);
        $delinquent = DB::table('Delincuentes')->where('Name', 'Nombre reservado')->first();
        $this->assertNotNull($delinquent);
        $this->assertSame((int) $delinquent->IdDelincuent, (int) $incident->IdDelincuent);
        $this->withSession(['ngmo_user_id' => $userId])
            ->get('/')
            ->assertOk()
            ->assertSee('Robo reportado por la comunidad', false)
            ->assertDontSee('Nombre reservado', false);

        $this->withSession(['ngmo_user_id' => $userId])
            ->delete("/avisos/{$incident->IdAvisos}")
            ->assertForbidden();
        $this->withSession(['ngmo_user_id' => $userId])
            ->patch("/avisos/{$incident->IdAvisos}/verify")
            ->assertForbidden();

        $policeId = DB::table('Users')->where('Name', 'policia')->value('IdUser');
        $this->withSession(['ngmo_user_id' => $policeId])
            ->get('/')
            ->assertOk()
            ->assertSee('Nombre reservado', false);
        $this->withSession(['ngmo_user_id' => $policeId])
            ->patch("/avisos/{$incident->IdAvisos}/verify")
            ->assertRedirect('/')
            ->assertSessionHas('status');
        $this->assertSame(1, (int) DB::table('Avisos')->value('Verificado'));
        $this->withSession(['ngmo_user_id' => $userId])
            ->get('/')
            ->assertOk()
            ->assertSee('Nombre reservado', false);

        $adminId = DB::table('Users')->where('Name', 'admin')->value('IdUser');
        $this->withSession(['ngmo_user_id' => $adminId])
            ->put("/avisos/{$incident->IdAvisos}", [
                'title' => 'Aviso actualizado',
                'type' => 'Robo',
                'place' => 'Calle Mayor',
                'severity' => 'Medio',
                'latitude' => 40.5,
                'longitude' => -3.8,
            ])
            ->assertRedirect('/');
        $this->assertSame('Aviso actualizado', DB::table('Avisos')->value('TitolAvis'));

        $this->withSession(['ngmo_user_id' => $adminId])
            ->delete("/avisos/{$incident->IdAvisos}")
            ->assertRedirect('/');
        $this->assertSame(0, DB::table('Avisos')->count());
    }
}
