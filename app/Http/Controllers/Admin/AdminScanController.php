<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\QrToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * The counter: scan a customer's QR code (or type its 6 characters),
 * see their plan, and use 1 session.
 */
class AdminScanController extends Controller
{
    /** audit_log actions that change a membership's sessions */
    public const SESSION_ACTIONS = ['session_used', 'session_adjusted', 'class_booked', 'class_cancelled'];

    /** The scan page: camera + a box to type the code. */
    public function index()
    {
        return view('admin.scan.index');
    }

    /** Every time a session was used, newest first (from audit_log). */
    public function history(Request $r)
    {
        $perPage = 50;
        $page = max(1, (int) $r->query('page', 1));

        $q = trim((string) $r->query('q', ''));

        $base = DB::table('audit_log as a')
            ->join('orders as o', 'o.id', '=', 'a.order_id')
            ->join('users as c', 'c.id', '=', 'o.user_id')          // c = the customer
            ->leftJoin('memberships as m', 'm.order_id', '=', 'o.id')  // m = the plan, for its QR code
            ->whereIn('a.action', self::SESSION_ACTIONS);

        // ?user=2 → only this customer's history (opened from their customer page)
        $customer = null;
        if ($r->filled('user')) {
            $customer = DB::table('users')->where('id', (int) $r->query('user'))->first(['id', 'name']);
            abort_if(!$customer, 404);
            $base->where('c.id', $customer->id);
        }

        // the totals at the top are before the search (for this customer only, if one is chosen)
        $total = (clone $base)->where('a.action', 'session_used')->count();   // the totals count gym visits only
        $today = (clone $base)->where('a.action', 'session_used')->where('a.created_at', '>=', now()->startOfDay())->count();

        // search: customer name, email, phone, or the QR code under the QR picture
        if ($q !== '') {
            // escape % and _ so they are searched as normal characters
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';
            $base->where(function ($w) use ($like) {
                $w->where('c.name', 'like', $like)->orWhere('c.email', 'like', $like)->orWhere('c.phone', 'like', $like)
                  ->orWhere('m.qr_token', 'like', $like);
            });
        }
        $found = (clone $base)->count();

        $rows = (clone $base)
            ->join('plans as p', 'p.id', '=', 'o.plan_id')
            ->leftJoin('users as s', 's.id', '=', 'a.actor_id')     // s = the staff who pressed the button
            ->orderByDesc('a.id')
            ->offset(($page - 1) * $perPage)->limit($perPage)
            ->select('a.created_at', 'a.action', 'a.note', 'o.id as order_id', 'o.order_no',
                'c.id as customer_id', 'c.name as customer_name', 'c.email', 'c.phone', 'p.name as plan_name',
                'm.qr_token', 's.name as staff_name')
            ->get();

        $pages = max(1, (int) ceil($found / $perPage));

        return view('admin.scan.history', compact('rows', 'total', 'today', 'found', 'q', 'page', 'pages', 'customer'));
    }

    /** Staff typed a code by hand: clean it up and open that membership. */
    public function find(Request $r)
    {
        $code = QrToken::normalize((string) $r->input('code'));

        if (!preg_match('/^[A-Z0-9]{' . QrToken::LENGTH . '}$/', $code)) {
            return back()->withInput()->with('error', __('Please type the 6-character code under the QR code.'));
        }
        return redirect()->route('admin.scan.show', $code);
    }

    /** One membership, found by its code. The QR code links straight here. */
    public function show(Request $r, string $token)
    {
        $from = $this->from($r);

        // a lowercase code (typed into the address bar) still works
        $clean = QrToken::normalize($token);
        if ($clean !== $token) {
            return redirect()->route('admin.scan.show', array_filter([$clean, 'from' => $from]));
        }

        $m = $this->membership($token);
        if (!$m) {
            return redirect()->route('admin.scan.index')
                ->with('error', __('No plan found for code :code.', ['code' => $token]));
        }

        // the last few changes to the sessions, so staff can spot a double scan
        $recent = DB::table('audit_log as a')
            ->leftJoin('users as u', 'u.id', '=', 'a.actor_id')
            ->whereIn('a.action', self::SESSION_ACTIONS)->where('a.order_id', $m->order_id)
            ->orderByDesc('a.id')->limit(6)
            ->select('a.created_at', 'a.action', 'a.note', 'u.name as admin_name')->get();

        // classes this customer booked for today: those sessions are already used, do not use another one
        $bookedToday = DB::table('bookings as b')
            ->join('class_slots as s', 's.id', '=', 'b.slot_id')
            ->join('classes as c', 'c.id', '=', 's.class_id')
            ->where('b.user_id', $m->user_id)->where('b.status', 'booked')
            ->whereBetween('s.starts_at', [now()->startOfDay(), now()->endOfDay()])
            ->orderBy('s.starts_at')
            ->select('b.seats', 'b.friend_names', 'b.membership_id', 's.id as slot_id', 's.starts_at', 's.ends_at', 'c.name as class_name')
            ->get();

        // every class this customer booked that is not over yet (past classes are not shown here)
        $pending = DB::table('bookings as b')
            ->join('class_slots as s', 's.id', '=', 'b.slot_id')
            ->join('classes as c', 'c.id', '=', 's.class_id')
            ->join('memberships as bm', 'bm.id', '=', 'b.membership_id')
            ->join('plans as p', 'p.id', '=', 'bm.plan_id')
            ->where('b.user_id', $m->user_id)->where('b.status', 'booked')
            ->where('s.ends_at', '>', now())
            ->orderBy('s.starts_at')
            ->select('b.seats', 'b.friend_names', 'b.membership_id', 's.id as slot_id', 's.starts_at', 's.ends_at',
                'c.name as class_name', 'c.coach', 'p.name as plan_name')
            ->get();

        return view('admin.scan.show', ['m' => $m, 'problem' => $this->problem($m), 'recent' => $recent, 'from' => $from,
            'bookedToday' => $bookedToday, 'pending' => $pending]);
    }

    /** Use 1 session. */
    public function useSession(Request $r, string $token)
    {
        $m = $this->membership($token);
        abort_if(!$m, 404);
        $from = $this->from($r);
        $again = array_filter([$token, 'from' => $from]);   // this same page, keeping where we came from

        if ($problem = $this->problem($m)) {
            return redirect()->route('admin.scan.show', $again)->with('error', $problem);
        }

        // The checks are inside the UPDATE too: if two staff press at the same moment,
        // only one of them can take the last session.
        $changed = DB::table('memberships')
            ->where('id', $m->id)
            ->whereColumn('sessions_used', '<', 'sessions_total')
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->increment('sessions_used');

        if (!$changed) {
            return redirect()->route('admin.scan.show', $again)
                ->with('error', __('No session was used: this plan has no sessions left or has expired.'));
        }

        $left = $m->sessions_total - $m->sessions_used - 1;
        DB::table('audit_log')->insert([
            'actor_id'   => $r->user()->id,
            'action'     => 'session_used',
            'order_id'   => $m->order_id,
            'note'       => 'Sessions left: ' . $left,
            'created_at' => now(),
        ]);

        $notice = __('1 session used for :name (:plan). :left left.', [
            'name' => $m->user_name, 'plan' => $m->plan_name, 'left' => $left,
        ]);

        // opened from the customer page: go back there; otherwise back to the scan page for the next customer
        if ($from === 'user') {
            return redirect()->route('admin.users.show', [$m->user_id, 'tab' => 'plans'])->with('notice', $notice);
        }
        return redirect()->route('admin.scan.index')->with('notice', $notice);
    }

    /**
     * Where the admin opened this page from. Only known words are accepted (never a URL),
     * so nobody can make a link that sends the admin to another website afterwards.
     */
    private function from(Request $r): ?string
    {
        $from = $r->input('from');
        return in_array($from, ['user'], true) ? $from : null;
    }

    /** The membership with its customer, plan and order. */
    private function membership(string $token): ?object
    {
        return DB::table('memberships as m')
            ->join('users as u', 'u.id', '=', 'm.user_id')
            ->join('plans as p', 'p.id', '=', 'm.plan_id')
            ->join('orders as o', 'o.id', '=', 'm.order_id')
            ->where('m.qr_token', $token)
            ->select('m.*', 'u.name as user_name', 'u.phone', 'u.status as user_status',
                'p.name as plan_name', 'o.order_no')
            ->first();
    }

    /** Why a session cannot be used right now, or null if it can. */
    private function problem(object $m): ?string
    {
        if ($m->user_status === 'blocked') {
            return __('This customer is blocked.');
        }
        if ($m->sessions_used >= $m->sessions_total) {
            return __('All sessions used.');
        }
        if ($m->expires_at && now()->greaterThan($m->expires_at)) {
            return __('This plan has expired.');
        }
        return null;
    }
}
