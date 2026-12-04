<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('Users', function (Blueprint $table): void {
            $table->increments('IdUser');
            $name = $table->string('Name', 100);
            if (DB::connection()->getDriverName() === 'mysql') {
                $name->collation('utf8mb4_bin');
            }
            $table->unique('Name');
            $table->string('Contrasenya', 255);
            $table->string('Rol', 20)->nullable();
        });

        Schema::create('Delincuentes', function (Blueprint $table): void {
            $table->increments('IdDelincuent');
            $table->string('Name', 100);
        });

        Schema::create('Avisos', function (Blueprint $table): void {
            $table->increments('IdAvisos');
            $table->string('TitolAvis', 200);
            $table->string('Ubicacion', 200);
            $table->text('Descripcion');
            $table->string('Type', 50);
            $table->double('Latitude');
            $table->double('Longitude');
            $table->string('Severity', 50)->default('Pendiente');
            $table->dateTime('FechaCreacion');
            $table->boolean('Verificado')->default(false);
            $table->unsignedInteger('IdUser');
            $table->unsignedInteger('IdDelincuent');

            $table->foreign('IdUser')->references('IdUser')->on('Users')->restrictOnDelete();
            $table->foreign('IdDelincuent')->references('IdDelincuent')->on('Delincuentes')->restrictOnDelete();
        });

        Schema::create('NgmoSessions', function (Blueprint $table): void {
            $table->increments('Id');
            $table->string('Token', 64)->unique();
            $table->dateTime('CreatedAt');
            $table->unsignedInteger('IdUser');
            $table->foreign('IdUser')->references('IdUser')->on('Users')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('NgmoSessions');
        Schema::dropIfExists('Avisos');
        Schema::dropIfExists('Delincuentes');
        Schema::dropIfExists('Users');
    }
};
