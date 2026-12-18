<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function show(Request $r, string $orderNo)
    {
        $order = DB::table('orders as o')
            ->join('plans as p', 'p.id', '=', 'o.plan_id')
            ->where('o.order_no', $orderNo)->where('o.user_id', $r->user()->id)
            ->select('o.*', 'p.name as plan_name', 'p.sessions', 'p.valid_days')
            ->first();
        abort_if(!$order, 404);

        $rejected = DB::table('payments')
            ->where('order_id', $order->id)->where('status', 'rejected')
            ->orderByDesc('id')->first();

        return view('orders.show', compact('order', 'rejected'));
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
            if ($order->status !== 'pending' || $expired) {
                $error = 'This order can no longer accept a receipt. Please contact the gym: ' . config('gym.contact_phone');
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
                ->update(['status' => 'awaiting_verification', 'updated_at' => now()]);
        });

        if ($error) {
            return back()->withErrors(['receipt' => $error]);
        }
        return redirect()->route('orders.show', $orderNo)
            ->with('notice', 'Receipt received. The gym will check your payment and confirm your plan.');
    }
}
