<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Creates the membership (and its QR code) for a paid order. Used by admin confirm and online payment. */
class Memberships
{
    public static function activate(object $order, Carbon $now): void
    {
        $plan = DB::table('plans')->where('id', $order->plan_id)->first();
        // what the customer bought: the order's own copy, not the plan as it may have been edited since
        $terms = OrderTerms::of($order, $plan);

        // memberships.order_id is UNIQUE, so one order can never create two memberships.
        DB::table('memberships')->insert([
            'user_id'        => $order->user_id,
            'order_id'       => $order->id,
            'plan_id'        => $plan->id,
            'sessions_total' => $terms['sessions'],
            'sessions_used'  => 0,
            'starts_at'      => $now,
            'expires_at'     => $terms['valid_days'] ? $now->copy()->addDays($terms['valid_days']) : null,
            'qr_token'       => QrToken::unique(),
        ]);
    }
}
