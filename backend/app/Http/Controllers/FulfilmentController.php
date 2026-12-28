<?php
namespace App\Http\Controllers;

use App\Models\{Order, Provider};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FulfilmentController
{
    /** Chaque statut n'est accessible que depuis le précédent. */
    private const PREVIOUS = [
        'CHECKING' => 'RECEIVED', 'CLEANING' => 'CHECKING', 'IRONING' => 'CLEANING',
        'CLEANED' => 'IRONING', 'READY' => 'CLEANED',
    ];

    public function receiveDropoff(Request $r, Order $order)
    {
        $this->owns($r, $order);
        $data = $r->validate(['received_count' => 'required|integer|min:1|max:500']);
        abort_unless($order->inbound_mode === 'dropoff', 409, 'Cette commande est collectée par un livreur.');
        return $this->move($r, $order, 'ACCEPTED', 'RECEIVED', $data);
    }

    public function advance(Request $r, Order $order)
    {
        $this->owns($r, $order);
        $status = $r->validate(['status' => 'required|in:'.implode(',', array_keys(self::PREVIOUS))])['status'];
        $extra = [];
        if ($status === 'READY' && $order->outbound_mode === 'collect') {
            $order->pickup_code = (string) random_int(1000, 9999);
            $extra['pickup_code'] = $order->getAttributes()['pickup_code']; // valeur chiffrée
        }
        return $this->move($r, $order, self::PREVIOUS[$status], $status, $extra);
    }

    public function handToClient(Request $r, Order $order)
    {
        $this->owns($r, $order);
        $code = $r->validate(['code' => 'required|digits:4'])['code'];
        abort_unless($order->status === 'READY' && $order->outbound_mode === 'collect', 409, 'Retrait impossible.');
        $paid = DB::table('payments')->where('order_id', $order->id)
            ->where(fn ($q) => $q->where('status', 'CONFIRMED')->orWhere('method', 'cash'))->exists();
        abort_unless($paid, 409, 'En attente du paiement du client.');
        abort_unless(Order::where('id', $order->id)->where('code_attempts', '<', 5)->increment('code_attempts'),
            429, 'Code bloqué. Contactez l’administrateur.');
        abort_unless(hash_equals($order->pickup_code, $code), 422, 'Code incorrect.');
        return $this->move($r, $order, 'READY', 'COMPLETED');
    }

    private function move(Request $r, Order $order, string $from, string $to, array $extra = [])
    {
        return DB::transaction(function () use ($r, $order, $from, $to, $extra) {
            $changed = Order::where('id', $order->id)->where('status', $from)->update(['status' => $to] + $extra);
            abort_unless($changed, 409, 'Étape impossible pour cette commande.');
            $order->refresh()->record($r->user());
            \App\Services\Ledger::settle($order);
            return $order;
        });
    }

    private function owns(Request $r, Order $order): void
    {
        abort_unless(Provider::where('id', $order->provider_id)->where('owner_id', $r->user()->id)->exists(), 404);
    }
}
