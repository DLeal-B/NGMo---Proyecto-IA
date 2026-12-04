<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $table = 'Users';

    protected $primaryKey = 'IdUser';

    public $timestamps = false;

    protected $fillable = ['Name', 'Contrasenya', 'Rol'];

    protected $hidden = ['Contrasenya'];

    public function getAuthPasswordName(): string
    {
        return 'Contrasenya';
    }
}
