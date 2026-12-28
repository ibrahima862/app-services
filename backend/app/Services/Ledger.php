<?php
namespace App\Services;

use App\Models\{Mission, Order, Payment, Provider};
use Illuminate\Support\Facades\DB;

class Ledger
{
    public static function balance(string $userId): int
    {
        return (int) DB::table('ledger_entries')->where('user_id', $userId)->sum('amount');
    }

    public static function overDebt(string $userId): bool
    {
        return self::balance($userId) <= -config('pricing.debt_cap', 10000);
    }

    /** Écritures d'une commande terminée. Sans effet si elles existent déjà. */
    public static function settle(Order $order): void
    {
        $payment = Payment::where('order_id', $order->id)->first();
        if ($order->status !== 'COMPLETED' || ! $payment) {
            return;
        }
        $owner = Provider::findOrFail($order->provider_id)->owner_id;
        $rows = [[$owner, 'SHARE', $order->subtotal - (int) round($order->subtotal * $order->commission_rate / 100), 'pressing']];
        $collector = $owner; // espèces : le pressing encaisse au retrait...
        foreach (Mission::where('order_id', $order->id)->where('status', 'DELIVERED')->get() as $m) {
            $rows[] = [$m->courier_id, 'SHARE', $m->fee - $m->commission, $m->leg];
            if ($m->leg === 'RETURN') {
                $collector = $m->courier_id; // ... sinon le livreur retour.
            }
        }
        if ($payment->method === 'cash') {
            $rows[] = [$collector, 'CASH', -$order->total, 'cash'];
        }
        DB::table('ledger_entries')->insertOrIgnore(array_map(fn ($r) => [
            'user_id' => $r[0], 'order_id' => $order->id, 'type' => $r[1], 'amount' => $r[2],
            'key' => "$order->id:$r[3]", 'created_at' => now(),
        ], $rows));
    }
}
