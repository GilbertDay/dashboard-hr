<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class HrUser extends Authenticatable
{
    protected $table = 'hr_users';
    protected $keyType = 'string';
    public $incrementing = false;
    public $timestamps = false;

    protected $fillable = ['id', 'name', 'email', 'password', 'role', 'created_at'];

    protected $hidden = ['password', 'remember_token'];

    public function hasPrivilege(string $key): bool
    {
        // Admin selalu punya akses
        if ($this->role === 'admin') {
            return true;
        }

        return \Illuminate\Support\Facades\DB::table('role_privileges')
            ->join('privileges', 'privileges.id', '=', 'role_privileges.privilege_id')
            ->where('role_privileges.role', $this->role)
            ->where('privileges.key', $key)
            ->exists();
    }
}
