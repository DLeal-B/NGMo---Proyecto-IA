<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PDO;
use Tests\TestCase;

class ImportLegacySqliteTest extends TestCase
{
    use RefreshDatabase;

    public function test_legacy_rows_keep_their_ids_and_can_be_imported_repeatedly(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'ngmo-legacy-');
        $source = new PDO('sqlite:'.$path);
        $source->exec('CREATE TABLE Users (IdUser INTEGER PRIMARY KEY, Name TEXT, Contrasenya TEXT, Rol TEXT)');
        $source->exec('CREATE TABLE Delincuentes (IdDelincuent INTEGER PRIMARY KEY, Name TEXT)');
        $source->exec('CREATE TABLE Avisos (IdAvisos INTEGER PRIMARY KEY, TitolAvis TEXT, Ubicacion TEXT, Descripcion TEXT, FechaCreacion TEXT, Verificado INTEGER, IdUser INTEGER, IdDelincuent INTEGER, Type TEXT, Latitude REAL, Longitude REAL, Severity TEXT)');
        $source->exec('CREATE TABLE Sessions (Id INTEGER PRIMARY KEY, Token TEXT, CreatedAt TEXT, IdUser INTEGER)');
        $source->exec("INSERT INTO Users VALUES (27, 'legacy', 'old-password', 'Admin')");
        $source->exec("INSERT INTO Delincuentes VALUES (14, 'Legacy person')");
        $source->exec("INSERT INTO Avisos VALUES (53, 'Old report', 'Old street', 'Description', '2024-01-02T03:04:05.0000000Z', 1, 27, 14, 'Robo', 40.4, -3.7, 'Muy grave')");
        $source->exec("INSERT INTO Sessions VALUES (9, 'legacy-token', '2024-01-02T03:04:05.0000000Z', 27)");
        $source = null;

        try {
            $this->assertSame(0, Artisan::call('ngmo:import-sqlite', ['path' => $path]));
            $this->assertSame(0, Artisan::call('ngmo:import-sqlite', ['path' => $path]));

            $this->assertSame(27, DB::table('Users')->value('IdUser'));
            $this->assertTrue(Hash::check('old-password', DB::table('Users')->value('Contrasenya')));
            $this->assertSame(53, DB::table('Avisos')->value('IdAvisos'));
            $this->assertSame(9, DB::table('NgmoSessions')->value('Id'));
            $this->assertSame(1, DB::table('Avisos')->count());
        } finally {
            unlink($path);
        }
    }
}
