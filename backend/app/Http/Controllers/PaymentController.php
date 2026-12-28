<?php
namespace App\Http\Controllers;

use App\Models\{Order, Payment};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaymentController
{
    /** Le client choisit son moyen de paiement. Une déclaration Wave ne vaut jamais paiement. */
    public function declare(Request $r, Order $order)
    {
        abort_unless($order->client_id === $r->user()->id, 404);
        $data = $r->validate([
            'method' => 'required|in:wave,cash',
            'reference' => ['exclude_if:method,cash', 'required', 'string', 'regex:/^[A-Za-z0-9_\-]{6,60}$/', 'unique:payments,reference'],
        ]);
        abort_if(in_array($order->status, ['SENT', 'REFUSED', 'CANCELLED'], true), 409, 'La commande doit d’abord être acceptée.');

        return DB::transaction(function () use ($order, $data) {
            Order::lockForUpdate()->findOrFail($order->id);
            $payment = Payment::firstOrNew(['order_id' => $order->id]);
            abort_if($payment->exists && $payment->status !== 'REJECTED', 409, 'Un paiement est déjà enregistré.');
            $payment->fill([
                'method' => $data['method'], 'reference' => $data['reference'] ?? null, 'amount' => $order->total,
                'status' => $data['method'] === 'wave' ? 'DECLARED' : 'PENDING',
                'decided_by' => null, 'decided_at' => null,
            ])->save();
            return $payment;
        });
    }

    public function toCheck()
    {
        return Payment::join('orders', 'orders.id', '=', 'payments.order_id')->where('payments.status', 'DECLARED')
            ->orderBy('payments.updated_at')->get(['payments.id', 'payments.amount', 'payments.reference', 'orders.number']);
    }

    public function decide(Request $r, Payment $payment)
    {
        $status = $r->validate(['decision' => 'required|in:CONFIRMED,REJECTED'])['decision'];
        $changed = Payment::where('id', $payment->id)->where('status', 'DECLARED')
            ->update(['status' => $status, 'decided_by' => $r->user()->id, 'decided_at' => now()]);
        abort_unless($changed, 409, 'Paiement déjà traité.');
        return $payment->refresh();
    }
}
