<?php
namespace App\Http\Controllers;

use App\Models\{CourierProfile, Mission, Order, Provider};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MissionController
{
    // --- Pressing ---
    public function publish(Request $r, Order $order)
    {
        $this->owns($r, $order);
        $data = $r->validate(['scheduled_at' => 'required|date|after:now']);
        return DB::transaction(function () use ($order, $data) {
            $order = Order::lockForUpdate()->findOrFail($order->id);
            $leg = match (true) {
                $order->status === 'ACCEPTED' && $order->inbound_mode === 'pickup' => 'PICKUP',
                $order->status === 'READY' && $order->outbound_mode === 'delivery' => 'RETURN',
                default => abort(409, 'Aucune mission à publier.'),
            };
            $paid = DB::table('payments')->where('order_id', $order->id)
                ->where(fn ($q) => $q->where('status', 'CONFIRMED')->orWhere('method', 'cash'))->exists();
            abort_unless($paid, 409, 'En attente du paiement du client.');
            abort_if(Mission::where('order_id', $order->id)->where('leg', $leg)->exists(), 409, 'Mission déjà publiée.');
            $legs = (int) ($order->inbound_mode === 'pickup') + (int) ($order->outbound_mode === 'delivery');
            $fee = intdiv($order->delivery_fee, $legs);
            return response()->json(Mission::create([
                'order_id' => $order->id, 'leg' => $leg, 'status' => 'PUBLISHED', 'fee' => $fee,
                'commission' => (int) round($fee * $order->delivery_commission_rate / 100),
                'scheduled_at' => $data['scheduled_at'], 'code' => (string) random_int(1000, 9999),
            ]), 201);
        });
    }

    public function select(Request $r, Mission $mission)
    {
        $this->owns($r, Order::findOrFail($mission->order_id));
        $data = $r->validate(['application_id' => 'required|uuid']);
        return DB::transaction(function () use ($mission, $data) {
            $mission = Mission::lockForUpdate()->findOrFail($mission->id);
            abort_unless($mission->status === 'PUBLISHED', 409, 'Un livreur est déjà choisi.');
            $application = DB::table('applications')->where('id', $data['application_id'])
                ->where('mission_id', $mission->id)->first();
            abort_unless($application && $this->eligible($application->courier_id), 409, 'Ce livreur n’est plus disponible.');
            DB::table('applications')->where('mission_id', $mission->id)->update(['status' => 'REFUSED', 'updated_at' => now()]);
            DB::table('applications')->where('id', $application->id)->update(['status' => 'ACCEPTED']);
            $mission->update(['status' => 'ASSIGNED', 'courier_id' => $application->courier_id]);
            return $mission;
        });
    }

    public function receive(Request $r, Mission $mission)
    {
        $order = Order::findOrFail($mission->order_id);
        $this->owns($r, $order);
        $data = $r->validate(['received_count' => 'required|integer|min:1|max:500', 'anomalies' => 'nullable|string|max:500']);
        return DB::transaction(function () use ($r, $mission, $order, $data) {
            $changed = Mission::where('id', $mission->id)->where('leg', 'PICKUP')->where('status', 'COLLECTED')
                ->update(['status' => 'DELIVERED'] + $data);
            abort_unless($changed, 409, 'Rien à réceptionner.');
            $order->update(['status' => 'RECEIVED', 'received_count' => $data['received_count']]);
            $order->record($r->user());
            return $mission->refresh();
        });
    }

    // --- Livreur ---
    public function profile(Request $r)
    {
        return CourierProfile::where('user_id', $r->user()->id)->firstOrFail();
    }

    public function available(Request $r)
    {
        $courier = $this->profile($r);
        if (! $this->eligible($r->user()->id)) {
            return [];
        }
        $applied = DB::table('applications')->where('courier_id', $r->user()->id)->pluck('mission_id');
        return $this->query()->where('missions.status', 'PUBLISHED')->whereIn('providers.zone_id', \App\Services\Zones::family(\App\Services\Zones::department($courier->zone_id)))
            ->orderBy('scheduled_at')->limit(50)->get()
            ->map(fn ($m) => $this->summary($m) + ['applied' => $applied->contains($m->id)]);
    }

    public function apply(Request $r, Mission $mission)
    {
        abort_unless($this->eligible($r->user()->id), 403, 'Vous devez être approuvé et disponible.');
        abort_if(\App\Services\Ledger::overDebt($r->user()->id), 403, 'Réglez vos commissions avant de postuler.');
        $zone = DB::table('orders')->join('providers', 'providers.id', '=', 'orders.provider_id')
            ->where('orders.id', $mission->order_id)->value('providers.zone_id');
        abort_unless(\App\Services\Zones::department($zone) === \App\Services\Zones::department($this->profile($r)->zone_id), 404);
        return DB::transaction(function () use ($r, $mission) {
            abort_unless(Mission::lockForUpdate()->findOrFail($mission->id)->status === 'PUBLISHED', 409, 'Mission déjà attribuée.');
            DB::table('applications')->insertOrIgnore([
                'id' => (string) Str::uuid7(), 'mission_id' => $mission->id, 'courier_id' => $r->user()->id,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            return response()->noContent();
        });
    }

    /** L'adresse et le téléphone du client ne sont visibles que du livreur choisi, pendant la mission. */
    public function mine(Request $r)
    {
        return $this->query()->where('missions.courier_id', $r->user()->id)->orderByDesc('scheduled_at')->limit(50)->get()
            ->map(function ($m) {
                $open = $m->status !== 'DELIVERED';
                return $this->summary($m) + [
                    'client_name' => $open ? $m->client_name : null,
                    'client_phone' => $open ? $m->client_phone : null,
                    'client_address' => $open ? $m->client_address : null,
                    'cash_to_collect' => $open && $m->leg === 'RETURN' && DB::table('payments')
                        ->where('order_id', $m->order_id)->where('method', 'cash')->exists() ? $m->total : null,
                ];
            });
    }

    public function collect(Request $r, Mission $mission)
    {
        abort_unless($mission->courier_id === $r->user()->id, 404);
        $data = $r->validate(['code' => 'required|digits:4', 'item_count' => 'required|integer|min:1|max:500']);
        abort_unless($mission->leg === 'PICKUP' && $mission->status === 'ASSIGNED', 409, 'Collecte impossible.');
        $this->checkCode($mission, $data['code']);
        $mission->update(['status' => 'COLLECTED', 'item_count' => $data['item_count']]);
        return $mission;
    }

    /** Retour : le pressing confirme la remise des vêtements au livreur choisi. */
    public function handover(Request $r, Mission $mission)
    {
        $this->owns($r, Order::findOrFail($mission->order_id));
        $changed = Mission::where('id', $mission->id)->where('leg', 'RETURN')->where('status', 'ASSIGNED')
            ->update(['status' => 'COLLECTED']);
        abort_unless($changed, 409, 'Remise impossible.');
        return $mission->refresh();
    }

    /** Retour : le code du client prouve la livraison et termine la commande. */
    public function deliver(Request $r, Mission $mission)
    {
        abort_unless($mission->courier_id === $r->user()->id, 404);
        $data = $r->validate(['code' => 'required|digits:4']);
        abort_unless($mission->leg === 'RETURN' && $mission->status === 'COLLECTED', 409, 'Livraison impossible.');
        $this->checkCode($mission, $data['code']);
        DB::transaction(function () use ($r, $mission) {
            $mission->update(['status' => 'DELIVERED']);
            $order = Order::findOrFail($mission->order_id);
            $order->update(['status' => 'COMPLETED']);
            $order->record($r->user());
            \App\Services\Ledger::settle($order);
        });
        return $mission;
    }

    /** Cinq essais ; le compteur est enregistré même quand le code est faux. */
    private function checkCode(Mission $mission, string $code): void
    {
        abort_unless(Mission::where('id', $mission->id)->where('code_attempts', '<', 5)->increment('code_attempts'),
            429, 'Code bloqué. Contactez l’administrateur.');
        abort_unless(hash_equals($mission->code, $code), 422, 'Code incorrect.');
        Mission::where('id', $mission->id)->update(['code_attempts' => 0]);
    }

    private function eligible(string $userId): bool
    {
        return CourierProfile::where('user_id', $userId)->where('validation_status', 'approved')->where('available', true)
            ->whereIn('user_id', DB::table('users')->where('status', 'active')->select('id'))->exists();
    }

    private function owns(Request $r, Order $order): void
    {
        abort_unless(Provider::where('id', $order->provider_id)->where('owner_id', $r->user()->id)->exists(), 404);
    }

    private function query()
    {
        return Mission::query()->join('orders', 'orders.id', '=', 'missions.order_id')
            ->join('providers', 'providers.id', '=', 'orders.provider_id')
            ->join('users', 'users.id', '=', 'orders.client_id')
            ->select('missions.*', 'orders.number', 'orders.total', 'orders.address as client_address', 'providers.trade_name',
                'providers.address as pressing_address', 'users.full_name as client_name', 'users.phone as client_phone');
    }

    private function summary(Mission $m): array
    {
        return [
            'id' => $m->id, 'order_id' => $m->order_id, 'leg' => $m->leg, 'number' => $m->number, 'status' => $m->status, 'scheduled_at' => $m->scheduled_at,
            'net' => $m->fee - $m->commission, 'pressing_name' => $m->trade_name, 'pressing_address' => $m->pressing_address,
        ];
    }
}
