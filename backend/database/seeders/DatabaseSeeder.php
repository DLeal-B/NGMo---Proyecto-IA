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
        DB::table('Users')->insert([
            ['Name' => 'admin', 'Contrasenya' => Hash::make('admin'), 'Rol' => 'admin'],
            ['Name' => 'policia', 'Contrasenya' => Hash::make('policia'), 'Rol' => 'policia'],
            ['Name' => 'user', 'Contrasenya' => Hash::make('user'), 'Rol' => null],
        ]);
    }
}
