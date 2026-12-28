<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Order extends Model
{
    use HasUuids;

    protected $guarded = ['id'];

    public function record(User $actor): void
    {
        DB::table('order_status_history')->insert([
            'order_id' => $this->id, 'status' => $this->status, 'actor_id' => $actor->id, 'created_at' => now(),
        ]);
    }
}
