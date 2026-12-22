<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Support\Notifier;

class OrderController extends Controller
{
    public function show(Request $r, string $orderNo)
    {
        $order = DB::table('orders as o')
            ->join('plans as p', 'p.id', '=', 'o.plan_id')
            ->where('o.order_no', $orderNo)->where('o.user_id', $r->user()->id)
            ->select(array_merge(['o.*', 'p.name as plan_name'], \App\Support\OrderTerms::selectColumns()))
            ->first();
        abort_if(!$order, 404);

        $rejected = DB::table('payments')
            ->where('order_id', $order->id)->where('status', 'rejected')
            ->orderByDesc('id')->first();

        // Receipts this customer uploaded for this order (newest first).
        $receipts = DB::table('payments')
            ->where('order_id', $order->id)->whereNotNull('receipt_path')
            ->orderByDesc('id')->get();

        // The plan this order bought (only exists once the gym confirmed the payment).
        $membership = DB::table('memberships')->where('order_id', $order->id)->first();

        // An online bill was started but not paid: the button says "Continue payment" and reopens it.
        $openBill = DB::table('payments')
            ->where('order_id', $order->id)->where('method', 'billplz')->where('status', 'initiated')->exists();

        return view('orders.show', compact('order', 'rejected', 'receipts', 'membership', 'openBill'));
    }

    /** A customer can only open receipts of their own orders. */
    public function viewReceipt(Request $r, string $orderNo, int $paymentId)
    {
        $payment = DB::table('payments as p')
            ->join('orders as o', 'o.id', '=', 'p.order_id')
            ->where('p.id', $paymentId)
            ->where('o.order_no', $orderNo)
            ->where('o.user_id', $r->user()->id)
            ->select('p.receipt_path')->first();

        abort_if(!$payment || !$payment->receipt_path, 404);
        abort_unless(Storage::disk('local')->exists($payment->receipt_path), 404);

        return Storage::disk('local')->response($payment->receipt_path, null, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control'          => 'private, max-age=0, no-store',
        ]);
    }

    public function uploadReceipt(Request $r, string $orderNo)
    {
        $r->validate(['receipt' => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120']);
        $user = $r->user();
        $error = null;

        DB::transaction(function () use ($r, $orderNo, $user, &$error) {
            $order = DB::table('orders')
                ->where('order_no', $orderNo)->where('user_id', $user->id)
                ->lockForUpdate()->first();
            abort_if(!$order, 404);

            $expired = $order->expires_at && Carbon::parse($order->expires_at)->isPast();
            if (!in_array($order->status, ['pending', 'rejected'], true) || $expired) {
                $error = __('This order can no longer accept a receipt. Please contact the gym: :phone', ['phone' => config('gym.contact_phone')]);
                return;
            }

            // Stored on the private disk (storage/app/private), never in a public folder.
            $path = $r->file('receipt')->store('receipts', 'local');

            DB::table('payments')->insert([
                'order_id'     => $order->id,
                'method'       => 'manual',
                'amount_sen'   => $order->amount_sen,
                'receipt_path' => $path,
                'status'       => 'submitted',
                'created_at'   => now(),
            ]);
            DB::table('orders')->where('id', $order->id)
                ->update(['status' => 'awaiting_verification', 'pay_method' => 'manual', 'updated_at' => now()]);
        });

        if ($error) {
            return back()->withErrors(['receipt' => $error]);
        }
        Notifier::receiptSubmitted($orderNo);   // WhatsApp alert for the boss (never blocks the customer)
        return redirect()->route('orders.show', $orderNo)
            ->with('notice', __('Receipt received. The gym will check your payment and confirm your plan.'));
    }

    /** Customer cancels an order that is still waiting for payment. The record is kept (status = cancelled). */
    public function cancel(Request $r, string $orderNo)
    {
        $user = $r->user();
        $msg = null;

        DB::transaction(function () use ($orderNo, $user, &$msg) {
            $order = DB::table('orders')
                ->where('order_no', $orderNo)->where('user_id', $user->id)
                ->lockForUpdate()->first();
            abort_if(!$order, 404);

            if (!in_array($order->status, ['pending', 'rejected', 'awaiting_verification'], true)) {
                $msg = __('This order cannot be cancelled now (status: :status). Please contact the gym: :phone', ['status' => __(ucfirst(str_replace('_', ' ', $order->status))), 'phone' => config('gym.contact_phone')]);
                return;
            }

            DB::table('orders')->where('id', $order->id)
                ->update(['status' => 'cancelled', 'updated_at' => now()]);
            DB::table('audit_log')->insert([
                'actor_id' => $user->id, 'action' => 'order_cancelled_by_customer',
                'order_id' => $order->id, 'note' => $orderNo, 'created_at' => now(),
            ]);
        });

        if ($msg) {
            return back()->with('error', $msg);
        }
        return redirect()->route('account')->with('notice', __('Order :no was cancelled.', ['no' => $orderNo]));
    }
}
