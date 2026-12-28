<?php
namespace App\Http\Controllers;

use App\Models\{Mission, Order, Provider};
use App\Services\Ledger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController
{
    public function pressing(Request $r)
    {
        $provider = Provider::where('owner_id', $r->user()->id)->firstOrFail();
        $orders = fn () => Order::where('provider_id', $provider->id);
        $done = $orders()->where('status', 'COMPLETED')->get(['subtotal', 'commission_rate']);

        return [
            'validation_status' => $provider->validation_status,
            'by_status' => $this->byStatus($orders()),
            'revenue' => (int) $done->sum('subtotal'),
            'commissions' => (int) $done->sum(fn ($o) => round($o->subtotal * $o->commission_rate / 100)),
            'deliveries' => Mission::where('status', 'DELIVERED')->whereIn('order_id', $orders()->select('id'))->count(),
            'balance' => Ledger::balance($r->user()->id),
            'recent' => $orders()->latest()->limit(8)->get(['id', 'number', 'status', 'total', 'created_at']),
        ];
    }

    public function admin()
    {
        $members = fn (string $role) => DB::table('user_roles')->join('users', 'users.id', '=', 'user_id')
            ->where('role', $role)->whereNotNull('phone_verified_at')->count();
        $settled = DB::table('ledger_entries')->whereNotNull('order_id')->select('order_id');
        $balances = DB::table('ledger_entries')->groupBy('user_id')->selectRaw('SUM(amount) AS total')->pluck('total');

        return [
            'clients' => $members('CLIENT'), 'pressings' => $members('PRESSING'), 'couriers' => $members('LIVREUR'),
            'by_status' => $this->byStatus(Order::query()),
            'deliveries' => Mission::where('status', 'DELIVERED')->count(),
            'volume' => (int) Order::where('status', 'COMPLETED')->sum('total'),
            'commission' => (int) Order::whereIn('id', $settled)->sum('total')
                - (int) DB::table('ledger_entries')->where('type', 'SHARE')->sum('amount'),
            'to_collect' => (int) -$balances->filter(fn ($b) => $b < 0)->sum(),
            'to_pay' => (int) $balances->filter(fn ($b) => $b > 0)->sum(),
            'todo' => [
                'validations' => DB::table('providers')->where('validation_status', 'pending')->count()
                    + DB::table('courier_profiles')->where('validation_status', 'pending')->count(),
                'payments' => DB::table('payments')->where('status', 'DECLARED')->count(),
                'disputes' => DB::table('disputes')->whereNull('resolution')->count(),
            ],
            'recent' => Order::latest()->limit(8)->get(['id', 'number', 'status', 'total', 'created_at']),
        ];
    }

    private function byStatus($query)
    {
        return (object) $query->groupBy('status')->selectRaw('status, COUNT(*) AS total')->pluck('total', 'status')->all();
    }
}
