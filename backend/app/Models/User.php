<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasUuids;

    protected $fillable = ['phone', 'email', 'full_name', 'password'];
    protected $hidden = ['password'];
    protected $casts = ['password' => 'hashed', 'phone_verified_at' => 'datetime'];

    public function roles(): array
    {
        return DB::table('user_roles')->where('user_id', $this->id)->pluck('role')->all();
    }

    public function addRole(string $role): void
    {
        DB::table('user_roles')->insertOrIgnore(['user_id' => $this->id, 'role' => $role]);
    }
}
