<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Provider extends Model
{
    use HasUuids;

    protected $fillable = ['owner_id','zone_id','trade_name','address'];
}
