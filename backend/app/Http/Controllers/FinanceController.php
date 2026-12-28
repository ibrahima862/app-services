<?php
namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Ledger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FinanceController
{
    public function mine(Request $r)
    {
        return [
            'balance' => Ledger::balance($r->user()->id),
            'entries' => DB::table('ledger_entries')->leftJoin('orders', 'orders.id', '=', 'ledger_entries.order_id')
                ->where('user_id', $r->user()->id)->orderByDesc('ledger_entries.id')->limit(100)
                ->get(['ledger_entries.id', 'type', 'amount', 'orders.number', 'ledger_entries.created_at']),
        ];
    }

    public function overview()
    {
        $settled = DB::table('ledger_entries')->whereNotNull('order_id')->select('order_id');
        return [
            'commission' => (int) DB::table('orders')->whereIn('id', $settled)->sum('total')
                - (int) DB::table('ledger_entries')->where('type', 'SHARE')->sum('amount'),
            'accounts' => DB::table('ledger_entries')->join('users', 'users.id', '=', 'ledger_entries.user_id')
                ->groupBy('users.id', 'full_name', 'phone')->havingRaw('SUM(amount) <> 0')
                ->selectRaw('users.id, full_name, phone, SUM(amount)::int AS balance')->get(),
        ];
    }

    /** Enregistre un virement déjà effectué dans Wave ; ne déplace pas d'argent. */
    public function settle(Request $r, User $user)
    {
        $data = $r->validate(['amount' => 'required|integer|min:1', 'reference' => 'required|string|max:60']);
        return DB::transaction(function () use ($r, $user, $data) {
            User::lockForUpdate()->findOrFail($user->id);
            $balance = Ledger::balance($user->id);
            abort_unless($balance !== 0 && $data['amount'] <= abs($balance), 422, 'Montant supérieur au solde.');
            $payout = $balance > 0;
            $added = DB::table('ledger_entries')->insertOrIgnore([
                'user_id' => $user->id, 'type' => $payout ? 'PAYOUT' : 'REPAYMENT',
                'amount' => $payout ? -$data['amount'] : $data['amount'],
                'key' => 'wave:'.$data['reference'], 'recorded_by' => $r->user()->id, 'created_at' => now(),
            ]);
            abort_unless($added, 409, 'Cette référence est déjà enregistrée.');
            return ['balance' => Ledger::balance($user->id)];
        });
    }
}
