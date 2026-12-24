<?php

namespace App\Http\Controllers;

use App\Support\ClassBooking;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Classes for customers: a month calendar showing which days have classes, the times on each day,
 * and booking with the sessions they already own (1 person = 1 session).
 */
class ClassController extends Controller
{
    /** ?month=2026-12 */
    public function index(Request $r)
    {
        $month = $this->month($r->query('month'));
        $now = now();
        $user = $r->user();

        $slots = DB::table('class_slots as s')->join('classes as c', 'c.id', '=', 's.class_id')
            ->where('c.is_active', 1)->where('s.status', 'open')
            ->whereBetween('s.starts_at', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()])
            ->orderBy('s.starts_at')
            ->select('s.*', 'c.name as class_name', 'c.coach', 'c.description')->get();
        $taken = ClassBooking::seatsTaken($slots->pluck('id')->all());

        // what this customer can do with each time: their booking, or how many people they can bring
        $mine = collect();
        $memberships = collect();
        if ($user) {
            $mine = DB::table('bookings')->where('user_id', $user->id)->where('status', 'booked')
                ->whereIn('slot_id', $slots->pluck('id'))->get()->keyBy('slot_id');
            $memberships = DB::table('memberships as m')->join('plans as p', 'p.id', '=', 'm.plan_id')
                ->where('m.user_id', $user->id)->whereColumn('m.sessions_used', '<', 'm.sessions_total')
                ->select('m.*', 'p.max_share')->get();
        }

        foreach ($slots as $s) {
            $s->left = max(0, $s->capacity - ($taken[$s->id] ?? 0));
            $s->started = Carbon::parse($s->starts_at)->lessThanOrEqualTo($now);
            $s->booking = $mine[$s->id] ?? null;
            $s->can_cancel = $s->booking && ClassBooking::canCancel($s->booking, $s);
            $usable = $memberships->filter(fn ($m) => !$m->expires_at || $m->expires_at > $s->starts_at);
            $s->max_seats = $usable->isEmpty() ? 0 : min($s->left, ClassBooking::maxSeatsFor($usable));
            $s->has_plan = $usable->isNotEmpty();
        }

        $byDay = $slots->groupBy(fn ($s) => substr($s->starts_at, 0, 10));

        // the day opened first: today if it has classes, else the next day with classes, else the first one
        $today = $now->format('Y-m-d');
        $openDay = $byDay->has($today) ? $today : ($byDay->keys()->first(fn ($d) => $d >= $today) ?? $byDay->keys()->first());

        return view('classes', compact('month', 'byDay', 'openDay', 'user'));
    }

    /** "Log in to book": remember this month, so the customer comes back here after logging in. */
    public function login(Request $r)
    {
        $month = $this->month($r->query('month'))->format('Y-m');
        $r->session()->put('url.intended', route('classes', ['month' => $month]));
        return redirect()->route('login');
    }

    public function book(Request $r, int $slotId)
    {
        $v = $r->validate([
            'seats'        => 'required|integer|min:1|max:50',
            'friend_names' => 'nullable|string|max:255',
        ], [], ['seats' => __('people coming'), 'friend_names' => __("friends' names")]);

        $slot = DB::table('class_slots')->where('id', $slotId)->first();
        abort_if(!$slot, 404);
        $month = substr($slot->starts_at, 0, 7);

        try {
            ClassBooking::book($r->user()->id, $slotId, (int) $v['seats'], $v['friend_names'] ?? null);
        } catch (RuntimeException $e) {
            return redirect()->route('classes', ['month' => $month])->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('account')->with('notice', trans_choice(
            'Booked! :count session was used. See you at the class.|Booked! :count sessions were used. See you at the class.', (int) $v['seats']));
    }

    public function cancel(Request $r, int $bookingId)
    {
        try {
            ClassBooking::cancelByCustomer($r->user()->id, $bookingId);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
        return back()->with('notice', __('Booking cancelled. Your sessions were returned.'));
    }

    private function month(?string $value): Carbon
    {
        if (is_string($value) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $value)) {
            return Carbon::createFromFormat('Y-m-d', $value . '-01')->startOfDay();
        }
        return now()->startOfMonth()->startOfDay();
    }
}
