<?php
namespace App\Http\Controllers;

use App\Models\{Mission, Order, Provider, User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FeedbackController
{
    public function show(Request $r, Order $order)
    {
        [$me, $targets] = $this->context($r, $order);
        $rated = DB::table('reviews')->where('order_id', $order->id)->where('author_id', $me)->pluck('target_id');
        return [
            'targets' => User::whereIn('id', $targets)->get()->map(fn ($u) => [
                'id' => $u->id, 'name' => $u->full_name, 'rated' => $rated->contains($u->id),
            ]),
            'disputes' => DB::table('disputes')->where('order_id', $order->id)->where('opened_by', $me)
                ->get(['id', 'reason', 'resolution']),
        ];
    }

    public function review(Request $r, Order $order)
    {
        [$me, $targets] = $this->context($r, $order);
        $data = $r->validate([
            'target_id' => 'required|uuid', 'rating' => 'required|integer|between:1,5', 'comment' => 'nullable|string|max:500',
        ]);
        abort_unless($order->status === 'COMPLETED', 409, 'La commande n’est pas terminée.');
        abort_unless(in_array($data['target_id'], $targets, true), 403, 'Vous ne pouvez pas noter cette personne.');
        $added = DB::table('reviews')->insertOrIgnore($data + ['order_id' => $order->id, 'author_id' => $me, 'created_at' => now()]);
        abort_unless($added, 409, 'Vous avez déjà noté.');
        return response()->noContent();
    }

    public function dispute(Request $r, Order $order)
    {
        [$me] = $this->context($r, $order);
        $data = $r->validate(['reason' => 'required|string|min:10|max:1000']);
        $open = DB::table('disputes')->where('order_id', $order->id)->where('opened_by', $me)->whereNull('resolution');
        abort_if($open->exists(), 409, 'Une réclamation est déjà en cours.');
        DB::table('disputes')->insert($data + ['order_id' => $order->id, 'opened_by' => $me, 'created_at' => now(), 'updated_at' => now()]);
        return response()->noContent(201);
    }

    public function disputes()
    {
        return DB::table('disputes')->join('orders', 'orders.id', '=', 'disputes.order_id')
            ->join('users', 'users.id', '=', 'disputes.opened_by')->whereNull('resolution')->orderBy('disputes.id')
            ->get(['disputes.id', 'reason', 'orders.number', 'full_name', 'phone']);
    }

    public function resolve(Request $r, int $dispute)
    {
        $data = $r->validate(['resolution' => 'required|string|max:1000']);
        $changed = DB::table('disputes')->where('id', $dispute)->whereNull('resolution')->update($data + ['updated_at' => now()]);
        abort_unless($changed, 409, 'Réclamation déjà traitée.');
        return response()->noContent();
    }

    /** Participants seulement : le client note le pressing et les livreurs, le pressing note les livreurs. */
    private function context(Request $r, Order $order): array
    {
        $me = $r->user()->id;
        $owner = Provider::findOrFail($order->provider_id)->owner_id;
        $couriers = Mission::where('order_id', $order->id)->whereNotNull('courier_id')->pluck('courier_id')->unique()->values()->all();
        abort_unless($me === $order->client_id || $me === $owner || in_array($me, $couriers, true), 404);
        $targets = match (true) {
            $me === $order->client_id => [$owner, ...$couriers],
            $me === $owner => $couriers,
            default => [],
        };
        return [$me, $targets];
    }
}
