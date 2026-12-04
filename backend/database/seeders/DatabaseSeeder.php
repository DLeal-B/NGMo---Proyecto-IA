<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (DB::table('Users')->exists()) {
            return;
        }

        DB::table('Users')->insert([
            ['IdUser' => 1, 'Name' => 'admin', 'Contrasenya' => Hash::make('1234'), 'Rol' => 'Admin'],
            ['IdUser' => 2, 'Name' => 'policia', 'Contrasenya' => Hash::make('1234'), 'Rol' => 'Policia'],
            ['IdUser' => 3, 'Name' => 'user', 'Contrasenya' => Hash::make('1234'), 'Rol' => null],
        ]);
        DB::table('Delincuentes')->insert(['IdDelincuent' => 1, 'Name' => 'HustleHard']);
        DB::table('Avisos')->insert([
            [
                'IdAvisos' => 1,
                'TitolAvis' => 'Robo con fuerza',
                'Ubicacion' => 'Calle de Alcalá, Madrid',
                'Descripcion' => 'Aviso de demostración',
                'Type' => 'Robo',
                'Latitude' => 40.4168,
                'Longitude' => -3.7038,
                'Severity' => 'Muy grave',
                'FechaCreacion' => now()->utc()->subMinutes(18)->format('Y-m-d H:i:s'),
                'Verificado' => true,
                'IdUser' => 1,
                'IdDelincuent' => 1,
            ],
            [
                'IdAvisos' => 2,
                'TitolAvis' => 'Hurto de pertenencias',
                'Ubicacion' => 'Metro Sol, Madrid',
                'Descripcion' => 'Aviso de demostración',
                'Type' => 'Hurto',
                'Latitude' => 40.4185,
                'Longitude' => -3.6994,
                'Severity' => 'Leve',
                'FechaCreacion' => now()->utc()->subHour()->format('Y-m-d H:i:s'),
                'Verificado' => false,
                'IdUser' => 1,
                'IdDelincuent' => 1,
            ],
            [
                'IdAvisos' => 3,
                'TitolAvis' => 'Agresión en vía pública',
                'Ubicacion' => 'Plaza Elíptica, Madrid',
                'Descripcion' => 'Aviso de demostración',
                'Type' => 'Agresión',
                'Latitude' => 40.385,
                'Longitude' => -3.719,
                'Severity' => 'Medio',
                'FechaCreacion' => now()->utc()->subMinutes(42)->format('Y-m-d H:i:s'),
                'Verificado' => true,
                'IdUser' => 2,
                'IdDelincuent' => 1,
            ],
        ]);
    }
}
