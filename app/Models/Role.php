<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    // IDs fijos de los roles (ver RoleSeeder)
    public const ADMIN = 1;

    public const PROVIDER = 2;

    public const CLIENT = 3;

    public const DELIVERY = 4;

    protected $table = 'roles';

    protected $fillable = [
        'nombre',
        'descripcion',
    ];

    /*
    |--------------------------------------------------------------------------
    | RELACIONES
    |--------------------------------------------------------------------------
    */

    public function users()
    {
        return $this->hasMany(User::class);
    }
}
