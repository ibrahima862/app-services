<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Mission extends Model
{
    use HasUuids;

    protected $guarded = ['id'];
    protected $hidden = ['code', 'code_attempts'];
    protected $casts = ['code' => 'encrypted', 'scheduled_at' => 'datetime'];
}
