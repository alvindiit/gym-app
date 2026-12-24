<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AccountController extends Controller
{
    /** My account: the customer's orders, with a mini QR on orders whose plan can still be used. */
    public function index(Request $r)
    {
        $user = $r->user();

        $orders = DB::table('orders as o')
            ->join('plans as p', 'p.id', '=', 'o.plan_id')
            // LEFT JOIN: unpaid orders have no membership, but must still be listed
            ->leftJoin('memberships as m', 'm.order_id', '=', 'o.id')
            ->where('o.user_id', $user->id)
            ->orderByDesc('o.id')->limit(20)
            ->select('o.*', 'p.name as plan_name',
                'm.qr_token', 'm.sessions_total', 'm.sessions_used', 'm.expires_at as plan_expires_at')
            ->get();

        // class bookings: what is coming up, then the last few that are over or cancelled
        $bookingQuery = fn () => DB::table('bookings as b')
            ->join('class_slots as s', 's.id', '=', 'b.slot_id')
            ->join('classes as c', 'c.id', '=', 's.class_id')
            ->where('b.user_id', $user->id)
            ->select('b.*', 's.starts_at', 's.ends_at', 'c.name as class_name', 'c.coach');
        $upcoming = $bookingQuery()->where('b.status', 'booked')->where('s.ends_at', '>', now())
            ->orderBy('s.starts_at')->get();
        $pastBookings = $bookingQuery()->where(fn ($q) => $q->where('b.status', '!=', 'booked')->orWhere('s.ends_at', '<=', now()))
            ->orderByDesc('s.starts_at')->limit(5)->get();

        // Plans and QR codes are shown whether or not the email is verified:
        // the gym already checked the payment, so the customer should be able to use what they paid for.
        return view('account', compact('user', 'orders', 'upcoming', 'pastBookings'));
    }

    /**
     * Payment history: every payment this customer made (online or bank transfer).
     * Online payments that were started but never paid ('initiated') are not payments, so they are left out.
     */
    public function payments(Request $r)
    {
        $user = $r->user();
        $perPage = 50;
        $page = max(1, (int) $r->query('page', 1));

        // only rows for THIS customer's orders
        $base = DB::table('payments as pay')
            ->join('orders as o', 'o.id', '=', 'pay.order_id')
            ->where('o.user_id', $user->id)
            ->where('pay.status', '!=', 'initiated');

        $total = (clone $base)->count();
        $paidSen = (clone $base)->where('pay.status', 'confirmed')->sum('pay.amount_sen');

        $rows = (clone $base)
            ->join('plans as p', 'p.id', '=', 'o.plan_id')
            ->orderByDesc('pay.id')
            ->offset(($page - 1) * $perPage)->limit($perPage)
            ->select('pay.method', 'pay.status', 'pay.amount_sen', 'pay.gateway_ref', 'pay.reject_reason',
                'pay.created_at', 'pay.confirmed_at', 'o.order_no', 'p.name as plan_name')
            ->get();

        $pages = max(1, (int) ceil($total / $perPage));

        return view('account-payments', compact('rows', 'total', 'paidSen', 'page', 'pages'));
    }

    /** Session history: every time the gym used one of this customer's sessions. */
    public function history(Request $r)
    {
        $user = $r->user();
        $perPage = 50;
        $page = max(1, (int) $r->query('page', 1));

        // only rows for THIS customer's orders, so nobody can see someone else's visits
        $base = DB::table('audit_log as a')
            ->join('orders as o', 'o.id', '=', 'a.order_id')
            ->whereIn('a.action', \App\Http\Controllers\Admin\AdminScanController::SESSION_ACTIONS)
            ->where('o.user_id', $user->id);

        $total = (clone $base)->count();

        $rows = (clone $base)
            ->join('plans as p', 'p.id', '=', 'o.plan_id')
            ->orderByDesc('a.id')
            ->offset(($page - 1) * $perPage)->limit($perPage)
            ->select('a.created_at', 'a.action', 'a.note', 'o.order_no', 'p.name as plan_name')
            ->get();

        $pages = max(1, (int) ceil($total / $perPage));

        return view('account-history', compact('rows', 'total', 'page', 'pages'));
    }
}
