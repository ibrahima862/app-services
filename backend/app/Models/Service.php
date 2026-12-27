<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    use HasUuids;

    protected $fillable = ['category_id', 'name', 'description', 'price', 'delay_hours', 'active'];
    protected $casts = ['price' => 'integer', 'delay_hours' => 'integer', 'active' => 'boolean'];
}
