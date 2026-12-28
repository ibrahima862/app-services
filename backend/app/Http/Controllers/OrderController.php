<?php
namespace App\Http\Controllers;

use App\Models\{Mission, Order, Provider, Service, User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderController
{
    public function store(Request $r)
    {
        $data = $r->validate([
            'provider_id' => 'required|uuid',
            'inbound_mode' => 'required|in:pickup,dropoff',
            'outbound_mode' => 'required|in:delivery,collect',
            'address' => 'nullable|required_if:inbound_mode,pickup|required_if:outbound_mode,delivery|string|max:255',
            'items' => 'required|array|min:1|max:50',
            'items.*.service_id' => 'required|uuid|distinct',
            'items.*.quantity' => 'required|integer|min:1|max:100',
            'expected_total' => 'required|integer',
        ]);

        $provider = Provider::where('id', $data['provider_id'])->where('validation_status', 'approved')
            ->whereIn('owner_id', User::where('status', 'active')->select('id'))->first();
        abort_unless($provider, 422, 'Pressing indisponible.');
        abort_if(\App\Services\Ledger::overDebt($provider->owner_id), 422, 'Ce pressing ne prend pas de commandes pour le moment.');

        // Les prix viennent toujours de la base, jamais du navigateur.
        $services = Service::where('provider_id', $provider->id)->where('active', true)
            ->whereIn('id', array_column($data['items'], 'service_id'))->get()->keyBy('id');
        abort_unless($services->count() === count($data['items']), 422, 'Une prestation n’est plus disponible.');

        $items = array_map(fn ($i) => [
            'service_id' => $i['service_id'], 'name' => $services[$i['service_id']]->name,
            'unit_price' => $services[$i['service_id']]->price, 'quantity' => (int) $i['quantity'],
        ], $data['items']);
        $subtotal = array_sum(array_map(fn ($i) => $i['unit_price'] * $i['quantity'], $items));
        $legs = (int) ($data['inbound_mode'] === 'pickup') + (int) ($data['outbound_mode'] === 'delivery');
        $fee = $legs * \App\Services\Zones::deliveryFee($provider->zone_id);
        abort_unless($subtotal + $fee === (int) $data['expected_total'], 409, 'Les prix ont changé. Rechargez la page.');

        $order = DB::transaction(function () use ($r, $data, $provider, $items, $subtotal, $fee, $legs) {
            $order = Order::create([
                'number' => 'CMD-'.Str::upper(Str::random(8)),
                'client_id' => $r->user()->id, 'provider_id' => $provider->id, 'status' => 'SENT',
                'inbound_mode' => $data['inbound_mode'], 'outbound_mode' => $data['outbound_mode'],
                'address' => $legs ? $data['address'] : null,
                'subtotal' => $subtotal, 'delivery_fee' => $fee, 'total' => $subtotal + $fee,
                'commission_rate' => \App\Services\Settings::get('commission_rate'),
                'delivery_commission_rate' => \App\Services\Settings::get('delivery_commission_rate'),
            ]);
            DB::table('order_items')->insert(array_map(fn ($i) => $i + ['order_id' => $order->id], $items));
            $order->record($r->user());
            return $order;
        });

        return response()->json($order, 201);
    }

    public function mine(Request $r)
    {
        return $this->withDetails(Order::where('client_id', $r->user()->id), false);
    }

    public function received(Request $r)
    {
        return $this->withDetails(Order::where('provider_id', $this->providerId($r)), true);
    }

    public function cancel(Request $r, Order $order)
    {
        abort_unless($order->client_id === $r->user()->id, 404);
        return $this->transition($r, $order, 'CANCELLED');
    }

    public function decide(Request $r, Order $order)
    {
        abort_unless($order->provider_id === $this->providerId($r), 404);
        \Illuminate\Support\Facades\Artisan::call('orders:expire');
        $data = $r->validate([
            'decision' => 'required|in:ACCEPTED,REFUSED',
            'reason' => 'nullable|required_if:decision,REFUSED|string|max:255',
        ]);
        return $this->transition($r, $order, $data['decision'],
            ['refusal_reason' => $data['decision'] === 'REFUSED' ? $data['reason'] : null]);
    }

    /** Mise à jour conditionnelle : une commande n'est traitée qu'une fois, même en cas de double clic. */
    private function transition(Request $r, Order $order, string $status, array $extra = [])
    {
        return DB::transaction(function () use ($r, $order, $status, $extra) {
            $changed = Order::where('id', $order->id)->where('status', 'SENT')->update(['status' => $status] + $extra);
            abort_unless($changed, 409, 'Cette commande a déjà été traitée.');
            $order->refresh()->record($r->user());
            return $order;
        });
    }

    private function providerId(Request $r): string
    {
        return Provider::where('owner_id', $r->user()->id)->firstOrFail()->id;
    }

    private function withDetails($query, bool $pressing)
    {
        $orders = $query->latest()->limit(100)->get();
        $items = DB::table('order_items')->whereIn('order_id', $orders->pluck('id'))->get()->groupBy('order_id');
        $clients = User::whereIn('id', $orders->pluck('client_id'))->get()->keyBy('id');
        $names = Provider::whereIn('id', $orders->pluck('provider_id'))->pluck('trade_name', 'id');

        $missions = Mission::whereIn('order_id', $orders->pluck('id'))->orderBy('leg')->get()->keyBy('order_id'); // RETURN l'emporte sur PICKUP

        $payments = DB::table('payments')->whereIn('order_id', $orders->pluck('id'))->get()->keyBy('order_id');

        return $orders->map(fn ($o) => $o->toArray() + [
            'payment' => ($p = $payments->get($o->id)) ? ['method' => $p->method, 'status' => $p->status] : null,
            'wave_link' => $pressing ? null : config('payments.wave_link'),
            'mission' => $this->mission($missions->get($o->id), $pressing),
            'items' => $items->get($o->id, collect())->values(),
            'pickup_code' => ! $pressing && $o->status === 'READY' && $o->outbound_mode === 'collect' ? $o->pickup_code : null,
            'client_name' => $clients[$o->client_id]->full_name,
            'client_phone' => $clients[$o->client_id]->phone,
            'pressing_name' => $names[$o->provider_id],
        ]);
    }

    /** Le code n'est montré qu'au client ; les candidatures qu'au pressing. */
    private function mission(?Mission $m, bool $pressing): ?array
    {
        if (! $m) {
            return null;
        }
        $data = $m->toArray();
        $courier = $m->courier_id ? User::find($m->courier_id) : null;
        $data['courier'] = $courier ? ['name' => $courier->full_name, 'phone' => $courier->phone] : null;
        if (! $pressing) {
            $visible = $m->leg === 'PICKUP' ? ['ASSIGNED'] : ['ASSIGNED', 'COLLECTED'];
            $data['code'] = in_array($m->status, $visible, true) ? $m->code : null;
            return $data;
        }
        $data['applications'] = $m->status !== 'PUBLISHED' ? [] : DB::table('applications')
            ->join('users', 'users.id', '=', 'applications.courier_id')
            ->join('courier_profiles', 'courier_profiles.user_id', '=', 'users.id')
            ->where('mission_id', $m->id)->where('applications.status', 'PENDING')
            ->get(['applications.id', 'users.id as courier_id', 'full_name', 'vehicle_type'])
            ->map(fn ($a) => (array) $a + [
                'rating' => ($avg = DB::table('reviews')->where('target_id', $a->courier_id)->avg('rating')) === null ? null : round((float) $avg, 1),
                'completed' => Mission::where('courier_id', $a->courier_id)->where('status', 'DELIVERED')->count(),
            ]);
        return $data;
    }
}
