<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AccountController extends Controller
{
    public function index(Request $r)
    {
        $user = $r->user();

        // Plans are shown only after the email is verified (or the gym verified it by hand).
        $memberships = collect();
        if ($user->isVerified()) {
            $memberships = DB::table('memberships as m')
                ->join('plans as p', 'p.id', '=', 'm.plan_id')
                ->where('m.user_id', $user->id)
                ->orderByDesc('m.id')
                ->select('m.*', 'p.name as plan_name')->get();
        }

        $orders = DB::table('orders as o')
            ->join('plans as p', 'p.id', '=', 'o.plan_id')
            ->where('o.user_id', $user->id)
            ->orderByDesc('o.id')->limit(20)
            ->select('o.*', 'p.name as plan_name')->get();

        return view('account', compact('user', 'memberships', 'orders'));
    }
}
