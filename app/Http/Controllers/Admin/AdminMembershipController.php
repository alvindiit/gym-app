<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Fix a customer's sessions by hand: deduct or return a number of sessions (1 to 50), always with a remark
 * (e.g. "came late, joined the 4pm class"). The number is always positive; the button says which way.
 * Saved in audit_log as one 'session_adjusted' line with who did it, so every change can be checked later.
 */
class AdminMembershipController extends Controller
{
    public const MAX_AT_ONCE = 50;

    public function adjust(Request $r, int $id)
    {
        $v = $r->validate([
            'direction' => 'required|in:deduct,return',
            'amount'    => 'required|integer|min:1|max:' . self::MAX_AT_ONCE,
            'remark'    => 'required|string|min:3|max:200',
        ], [
            'remark.required' => __('Please write a remark: why are you changing the sessions?'),
        ], ['remark' => __('remark'), 'amount' => __('number of sessions')]);

        // back to the membership page it was done from (or the customer page, for an old plan without a code)
        $back = function () use ($r, $id) {
            $m = DB::table('memberships')->where('id', $id)->first(['qr_token', 'user_id']);
            abort_if(!$m, 404);
            return $m->qr_token
                ? redirect()->route('admin.scan.show', array_filter([$m->qr_token, 'from' => $r->input('from') === 'user' ? 'user' : null]))
                : redirect()->route('admin.users.show', [$m->user_id, 'tab' => 'plans']);
        };

        $deduct = $v['direction'] === 'deduct';
        $n = (int) $v['amount'];

        $result = DB::transaction(function () use ($r, $id, $v, $deduct, $n) {
            // locked, so a scan or a booking at the same moment cannot change the numbers under us
            $m = DB::table('memberships')->where('id', $id)->lockForUpdate()->first();
            abort_if(!$m, 404);
            $left = $m->sessions_total - $m->sessions_used;

            if ($deduct && $n > $left) {
                return $left > 0
                    ? trans_choice('Only :count session left to deduct.|Only :count sessions left to deduct.', $left)
                    : __('No sessions left to deduct.');
            }
            if (!$deduct && $n > $m->sessions_used) {
                return $m->sessions_used > 0
                    ? trans_choice('Only :count used session can be returned.|Only :count used sessions can be returned.', $m->sessions_used)
                    : __('No used sessions to return: this plan already has all its sessions.');
            }

            DB::table('memberships')->where('id', $id)->update(['sessions_used' => $m->sessions_used + ($deduct ? $n : -$n)]);

            DB::table('audit_log')->insert([
                'actor_id'   => $r->user()->id,
                'action'     => 'session_adjusted',
                'order_id'   => $m->order_id,
                'note'       => mb_substr(($deduct ? 'Deducted ' : 'Returned ') . $n . '. Sessions left: ' . ($left + ($deduct ? -$n : $n))
                    . '. Remark: ' . trim($v['remark']), 0, 255),
                'created_at' => now(),
            ]);
            return null;
        });

        if ($result !== null) {
            return $back()->withInput()->with('error', $result)->with('adjust_error', true);
        }
        return $back()->with('notice', $deduct
            ? trans_choice(':count session deducted.|:count sessions deducted.', $n)
            : trans_choice(':count session returned.|:count sessions returned.', $n));
    }
}
