<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\OrderTerms;
use App\Support\QrToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AdminOrderController extends Controller
{
    public function index(Request $r)
    {
        $allowed = ['awaiting_verification', 'pending', 'rejected', 'paid', 'expired', 'cancelled'];
        $status = in_array($r->query('status'), $allowed, true) ? $r->query('status') : 'awaiting_verification';

        $orders = DB::table('orders as o')
            ->join('users as u', 'u.id', '=', 'o.user_id')
            ->join('plans as p', 'p.id', '=', 'o.plan_id')
            ->where('o.status', $status)
            ->orderByDesc('o.id')->limit(200)
            ->select('o.*', 'u.name as user_name', 'u.phone', 'u.email', 'u.email_verified_at', 'p.name as plan_name')
            ->get();

        $counts = DB::table('orders')->select('status', DB::raw('COUNT(*) as n'))
            ->groupBy('status')->pluck('n', 'status');

        return view('admin.orders.index', compact('orders', 'status', 'counts'));
    }

    public function show(int $id)
    {
        $order = DB::table('orders as o')
            ->join('users as u', 'u.id', '=', 'o.user_id')
            ->join('plans as p', 'p.id', '=', 'o.plan_id')
            ->where('o.id', $id)
            ->select(array_merge(['o.*', 'u.id as uid', 'u.name as user_name', 'u.phone', 'u.email', 'u.email_verified_at',
                     'p.name as plan_name'], OrderTerms::selectColumns()))
            ->first();
        abort_if(!$order, 404);

        $payments = DB::table('payments')->where('order_id', $id)->orderByDesc('id')->get();
        return view('admin.orders.show', compact('order', 'payments'));
    }

    /** Receipts are only served to admins through this route. */
    public function receipt(int $id)
    {
        $payment = DB::table('payments')->where('id', $id)->first();
        abort_if(!$payment || !$payment->receipt_path, 404);
        abort_unless(Storage::disk('local')->exists($payment->receipt_path), 404);
        return Storage::disk('local')->response($payment->receipt_path, null, ['X-Content-Type-Options' => 'nosniff']);
    }

    public function confirm(Request $r, int $id)
    {
        $admin = $r->user();
        $msg = null;

        DB::transaction(function () use ($id, $admin, &$msg) {
            $order = DB::table('orders')->where('id', $id)->lockForUpdate()->first();
            abort_if(!$order, 404);

            if ($order->status !== 'awaiting_verification') {
                $msg = __('This order is not waiting for confirmation (status: :status).', ['status' => __(ucfirst(str_replace('_', ' ', $order->status)))]);
                return;
            }
            $payment = DB::table('payments')->where('order_id', $id)->where('status', 'submitted')
                ->orderByDesc('id')->first();
            if (!$payment) {
                $msg = __('No submitted receipt found for this order.');
                return;
            }

            $plan = DB::table('plans')->where('id', $order->plan_id)->first();
            // what the customer bought: the order's own copy, not the plan as it may have been edited since
            $terms = OrderTerms::of($order, $plan);
            $now = now();

            DB::table('payments')->where('id', $payment->id)->update([
                'status' => 'confirmed', 'confirmed_by' => $admin->id, 'confirmed_at' => $now,
            ]);
            DB::table('orders')->where('id', $id)->update(['status' => 'paid', 'updated_at' => $now]);

            // memberships.order_id is UNIQUE, so one order can never create two memberships.
            DB::table('memberships')->insert([
                'user_id'        => $order->user_id,
                'order_id'       => $id,
                'plan_id'        => $plan->id,
                'sessions_total' => $terms['sessions'],
                'sessions_used'  => 0,
                'starts_at'      => $now,
                'expires_at'     => $terms['valid_days'] ? $now->copy()->addDays($terms['valid_days']) : null,
                'qr_token'       => QrToken::unique(),
            ]);

            DB::table('audit_log')->insert([
                'actor_id' => $admin->id, 'action' => 'order_confirmed', 'order_id' => $id,
                'note' => 'Amount sen: ' . $order->amount_sen, 'created_at' => $now,
            ]);
        });

        if ($msg) {
            return back()->with('error', $msg);
        }
        return redirect()->route('admin.orders.index')->with('notice', __('Order confirmed and plan activated.'));
    }

    /** Reject = the receipt is not accepted. The customer can upload a new one. */
    public function reject(Request $r, int $id)
    {
        $data = $r->validate(['reason' => 'required|string|max:255']);
        $admin = $r->user();
        $msg = null;

        DB::transaction(function () use ($id, $admin, $data, &$msg) {
            $order = DB::table('orders')->where('id', $id)->lockForUpdate()->first();
            abort_if(!$order, 404);

            if ($order->status !== 'awaiting_verification') {
                $msg = __('This order is not waiting for confirmation (status: :status).', ['status' => __(ucfirst(str_replace('_', ' ', $order->status)))]);
                return;
            }
            $now = now();

            DB::table('payments')->where('order_id', $id)->where('status', 'submitted')->update([
                'status' => 'rejected', 'reject_reason' => $data['reason'],
                'confirmed_by' => $admin->id, 'confirmed_at' => $now,
            ]);
            DB::table('orders')->where('id', $id)->update([
                'status' => 'rejected',
                'expires_at' => $now->copy()->addHours(config('gym.order_expiry_hours')),
                'updated_at' => $now,
            ]);
            DB::table('audit_log')->insert([
                'actor_id' => $admin->id, 'action' => 'order_rejected', 'order_id' => $id,
                'note' => $data['reason'], 'created_at' => $now,
            ]);
        });

        if ($msg) {
            return back()->with('error', $msg);
        }
        return redirect()->route('admin.orders.index')->with('notice', __('Receipt rejected. The customer can upload a new one.'));
    }

    /** For customers whose email code never arrives. */
    public function verifyUser(Request $r, int $userId)
    {
        $admin = $r->user();
        $user = DB::table('users')->where('id', $userId)->first();
        abort_if(!$user, 404);

        DB::table('users')->where('id', $userId)->update([
            'email_verified_at' => now(),
            'status'            => $user->status === 'blocked' ? 'blocked' : 'active',
            'verified_by'       => $admin->id,
        ]);
        DB::table('audit_log')->insert([
            'actor_id' => $admin->id, 'action' => 'user_verified_manually', 'order_id' => null,
            'note' => 'User id ' . $userId, 'created_at' => now(),
        ]);
        return back()->with('notice', __('Customer marked as verified.'));
    }
}
