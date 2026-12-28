<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Zone extends Model
{
    use HasUuids;

    protected $fillable = ['name','type','parent_id','active'];
    protected $casts = ['active' => 'boolean'];
}
