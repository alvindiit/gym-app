<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AdminUserController extends Controller
{
    private const PER_PAGE = 25;

    public function index(Request $r)
    {
        $q = trim((string) $r->query('q', ''));
        $filter = in_array($r->query('filter'), ['unverified', 'blocked', 'with_plan', 'admin'], true) ? $r->query('filter') : 'all';
        $page = max(1, (int) $r->query('page', 1));

        $base = DB::table('users as u');

        // counts for the tabs (not affected by the search box)
        $counts = [
            'all'        => (clone $base)->count(),
            'unverified' => (clone $base)->where('u.status', 'unverified')->count(),
            'blocked'    => (clone $base)->where('u.status', 'blocked')->count(),
            'admin'      => (clone $base)->where('u.role', 'admin')->count(),
            'with_plan'  => (clone $base)->whereRaw($this->hasPlanSql(), [now()])->count(),
        ];

        if ($q !== '') {
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';
            $base->where(function ($w) use ($like) {
                $w->where('u.name', 'like', $like)->orWhere('u.email', 'like', $like)->orWhere('u.phone', 'like', $like);
            });
        }
        if ($filter === 'admin') {
            $base->where('u.role', 'admin');
        } elseif ($filter === 'unverified') {
            $base->where('u.status', 'unverified');
        } elseif ($filter === 'blocked') {
            $base->where('u.status', 'blocked');
        } elseif ($filter === 'with_plan') {
            $base->whereRaw($this->hasPlanSql(), [now()]);
        }

        $total = (clone $base)->count();
        $users = $base
            ->selectRaw(
                'u.*,
                 (SELECT COUNT(*) FROM orders o WHERE o.user_id = u.id) AS orders_n,
                 (SELECT COUNT(*) FROM orders o WHERE o.user_id = u.id AND o.status = \'awaiting_verification\') AS to_confirm,
                 (SELECT COALESCE(SUM(CAST(m.sessions_total AS SIGNED) - CAST(m.sessions_used AS SIGNED)), 0)
                    FROM memberships m WHERE m.user_id = u.id AND (m.expires_at IS NULL OR m.expires_at > ?)) AS sessions_left',
                [now()]
            )
            ->orderByDesc('u.id')
            ->offset(($page - 1) * self::PER_PAGE)->limit(self::PER_PAGE)->get();

        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        return view('admin.users.index', compact('users', 'q', 'filter', 'page', 'pages', 'total', 'counts'));
    }

    /** Tabs on the customer page; the first one opens by default. */
    public const TABS = ['overview', 'plans', 'classes', 'orders', 'settings'];

    /** One customer: a summary at the top, then one tab at a time (?tab=classes). */
    public function show(Request $r, int $id)
    {
        $user = DB::table('users')->where('id', $id)->first();
        abort_if(!$user, 404);
        $tab = in_array($r->query('tab'), self::TABS, true) ? $r->query('tab') : 'overview';
        $now = now();

        $orders = DB::table('orders as o')
            ->join('plans as p', 'p.id', '=', 'o.plan_id')
            ->where('o.user_id', $id)->orderByDesc('o.id')
            ->select('o.*', 'p.name as plan_name')->get();

        $memberships = DB::table('memberships as m')
            ->join('plans as p', 'p.id', '=', 'm.plan_id')
            ->where('m.user_id', $id)->orderByDesc('m.id')
            ->select('m.*', 'p.name as plan_name', 'p.max_share')->get();
        foreach ($memberships as $m) {
            $m->left = $m->sessions_total - $m->sessions_used;
            $m->expired = $m->expires_at && $now->greaterThan($m->expires_at);
            $m->usable = $m->left > 0 && !$m->expired;
        }

        // class bookings: coming up first, then the last ones that are over or cancelled
        $bookings = fn () => DB::table('bookings as b')
            ->join('class_slots as s', 's.id', '=', 'b.slot_id')
            ->join('classes as c', 'c.id', '=', 's.class_id')
            ->leftJoin('users as x', 'x.id', '=', 'b.cancelled_by')
            ->where('b.user_id', $id)
            ->select('b.*', 's.starts_at', 's.ends_at', 'c.name as class_name', 'c.coach', 'x.name as cancelled_by_name');
        $upcoming = $bookings()->where('b.status', 'booked')->where('s.ends_at', '>', $now)->orderBy('s.starts_at')->get();
        $pastBookings = $bookings()->where(fn ($q) => $q->where('b.status', '!=', 'booked')->orWhere('s.ends_at', '<=', $now))
            ->orderByDesc('s.starts_at')->limit(20)->get();

        // the latest changes to this customer's sessions (used, booked, cancelled, adjusted)
        $activity = DB::table('audit_log as a')
            ->join('orders as o', 'o.id', '=', 'a.order_id')
            ->join('plans as p', 'p.id', '=', 'o.plan_id')
            ->leftJoin('users as s', 's.id', '=', 'a.actor_id')
            ->where('o.user_id', $id)->whereIn('a.action', AdminScanController::SESSION_ACTIONS)
            ->orderByDesc('a.id')->limit(15)
            ->select('a.created_at', 'a.action', 'a.note', 'p.name as plan_name', 's.name as staff_name')->get();

        $summary = [
            'sessions_left' => (int) $memberships->where('usable', true)->sum('left'),
            'upcoming'      => $upcoming->count(),
            'to_confirm'    => $orders->where('status', 'awaiting_verification')->count(),
        ];

        return view('admin.users.show', compact('user', 'tab', 'orders', 'memberships', 'upcoming', 'pastBookings', 'activity', 'summary'));
    }

    public function block(Request $r, int $id)
    {
        return $this->setStatus($r, $id, true);
    }

    public function unblock(Request $r, int $id)
    {
        return $this->setStatus($r, $id, false);
    }

    public function makeAdmin(Request $r, int $id)
    {
        return $this->setRole($r, $id, true);
    }

    public function removeAdmin(Request $r, int $id)
    {
        return $this->setRole($r, $id, false);
    }

    /** Promote or demote. Needs the logged-in admin's own password, as this is the most powerful action on the site. */
    private function setRole(Request $r, int $id, bool $makeAdmin)
    {
        $me = $r->user();
        if (!Hash::check((string) $r->input('password'), $me->password_hash)) {
            return back()->with('error', __('Your password was wrong, so nothing was changed.'));
        }

        $user = DB::table('users')->where('id', $id)->first();
        abort_if(!$user, 404);

        if ($makeAdmin) {
            if ($user->role === 'admin') {
                return back()->with('error', __('This person is already an admin.'));
            }
            if (!$user->email_verified_at || $user->status !== 'active') {
                return back()->with('error', __('Only customers with a verified email (and not blocked) can become admin.'));
            }
        } else {
            if ($user->role !== 'admin') {
                return back()->with('error', __('This person is not an admin.'));
            }
            if (in_array(strtolower($user->email), config('admin.protected_emails'), true)) {
                return back()->with('error', __('This is the owner admin account. It cannot be removed.'));
            }
            if ($user->id === $me->id) {
                return back()->with('error', __('You cannot remove your own admin access. Ask another admin to do it.'));
            }
        }

        DB::table('users')->where('id', $id)->update(['role' => $makeAdmin ? 'admin' : 'customer']);
        DB::table('audit_log')->insert([
            'actor_id' => $me->id, 'action' => $makeAdmin ? 'admin_granted' : 'admin_removed',
            'order_id' => null, 'note' => 'User id ' . $id . ' (' . $user->email . ')', 'created_at' => now(),
        ]);
        return back()->with('notice', $makeAdmin ? __(':name is now an admin.', ['name' => $user->name]) : __(':name is no longer an admin.', ['name' => $user->name]));
    }

    private function setStatus(Request $r, int $id, bool $block)
    {
        $user = DB::table('users')->where('id', $id)->first();
        abort_if(!$user, 404);
        if ($user->role !== 'customer') {
            return back()->with('error', __('Admin accounts cannot be blocked. Remove admin access first.'));
        }

        $new = $block ? 'blocked' : ($user->email_verified_at ? 'active' : 'unverified');
        DB::table('users')->where('id', $id)->update(['status' => $new]);
        DB::table('audit_log')->insert([
            'actor_id' => $r->user()->id, 'action' => $block ? 'user_blocked' : 'user_unblocked',
            'order_id' => null, 'note' => 'User id ' . $id, 'created_at' => now(),
        ]);
        return back()->with('notice', $block ? __('Customer blocked. They cannot log in.') : __('Customer unblocked.'));
    }

    private function hasPlanSql(): string
    {
        return 'EXISTS (SELECT 1 FROM memberships m WHERE m.user_id = u.id AND m.sessions_used < m.sessions_total
                        AND (m.expires_at IS NULL OR m.expires_at > ?))';
    }
}
