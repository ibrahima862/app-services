<?php
namespace App\Http\Controllers;

use App\Models\{Mission, Order, Provider};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UnblockController
{
    /** Désistement du livreur, avant la collecte. */
    public function withdraw(Request $r, Mission $mission)
    {
        abort_unless($mission->courier_id === $r->user()->id, 404);
        return $this->release($r, $mission);
    }

    /** Le pressing retire un livreur qui ne se présente pas. */
    public function remove(Request $r, Mission $mission)
    {
        $this->owns($r, $mission);
        return $this->release($r, $mission);
    }

    public function reschedule(Request $r, Mission $mission)
    {
        $this->owns($r, $mission);
        $data = $r->validate(['scheduled_at' => 'required|date|after:now']);
        abort_unless(Mission::where('id', $mission->id)->where('status', 'PUBLISHED')->update($data), 409, 'Mission déjà attribuée.');
        return response()->noContent();
    }

    public function locked()
    {
        $orders = Order::where('status', 'READY')->where('code_attempts', '>=', 5)->get(['id', 'number'])
            ->map(fn ($o) => ['id' => $o->id, 'number' => $o->number, 'kind' => 'orders']);
        $missions = Mission::join('orders', 'orders.id', '=', 'missions.order_id')->where('missions.code_attempts', '>=', 5)
            ->where('missions.status', '<>', 'DELIVERED')->get(['missions.id', 'orders.number'])
            ->map(fn ($m) => ['id' => $m->id, 'number' => $m->number, 'kind' => 'missions']);
        return $orders->concat($missions)->values();
    }

    /** Un nouveau code est tiré : les essais précédents ne servent plus à rien. */
    public function unlockMission(Mission $mission)
    {
        $mission->forceFill(['code' => (string) random_int(1000, 9999), 'code_attempts' => 0])->save();
        return response()->noContent();
    }

    public function unlockOrder(Order $order)
    {
        abort_unless($order->pickup_code, 409, 'Aucun code à débloquer.');
        $order->forceFill(['pickup_code' => (string) random_int(1000, 9999), 'code_attempts' => 0])->save();
        return response()->noContent();
    }

    private function release(Request $r, Mission $mission)
    {
        $reason = $r->validate(['reason' => 'required|string|max:255'])['reason'];
        DB::transaction(function () use ($r, $mission, $reason) {
            $m = Mission::lockForUpdate()->findOrFail($mission->id);
            abort_unless($m->status === 'ASSIGNED' && $m->courier_id === $mission->courier_id, 409, 'La mission ne peut plus être libérée.');
            DB::table('mission_releases')->insert(['mission_id' => $m->id, 'courier_id' => $m->courier_id,
                'actor_id' => $r->user()->id, 'reason' => $reason, 'created_at' => now()]);
            DB::table('applications')->where('mission_id', $m->id)
                ->whereNotIn('courier_id', DB::table('mission_releases')->where('mission_id', $m->id)->select('courier_id'))
                ->update(['status' => 'PENDING']);
            DB::table('applications')->where('mission_id', $m->id)->where('courier_id', $m->courier_id)->update(['status' => 'REFUSED']);
            $m->forceFill(['status' => 'PUBLISHED', 'courier_id' => null,
                'code' => (string) random_int(1000, 9999), 'code_attempts' => 0])->save();
        });
        return response()->noContent();
    }

    private function owns(Request $r, Mission $mission): void
    {
        $order = Order::findOrFail($mission->order_id);
        abort_unless(Provider::where('id', $order->provider_id)->where('owner_id', $r->user()->id)->exists(), 404);
    }
}
