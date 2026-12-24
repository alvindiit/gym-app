<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\ClassBooking;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Classes for the admin: a big month calendar, add classes on a date (several times at once),
 * open one class time (slot) to see who booked, change it, or cancel it.
 *
 * classes     = the kind of class (HIIT, Yoga...), kept so its name, coach and usual size are filled in next time
 * class_slots = one date and time of that class: this is what customers book
 */
class AdminClassController extends Controller
{
    /** The month calendar with every class time in it. ?month=2026-12 */
    public function index(Request $r)
    {
        $month = $this->month($r->query('month'));
        [$from, $to] = [$month->copy()->startOfMonth()->startOfWeek(Carbon::MONDAY), $month->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY)];

        $slots = DB::table('class_slots as s')->join('classes as c', 'c.id', '=', 's.class_id')
            ->whereBetween('s.starts_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->orderBy('s.starts_at')
            ->select('s.*', 'c.name as class_name', 'c.coach')->get();
        $taken = ClassBooking::seatsTaken($slots->pluck('id')->all());
        $byDay = $slots->groupBy(fn ($s) => substr($s->starts_at, 0, 10));

        $classes = DB::table('classes')->orderByDesc('is_active')->orderBy('name')->get();

        return view('admin.classes.index', compact('month', 'from', 'to', 'byDay', 'taken', 'classes'));
    }

    /** Add class times on a date. ?date=2026-12-30 (the admin can still change the date in the form). */
    public function create(Request $r)
    {
        $date = $this->date($r->query('date')) ?? now()->startOfDay();
        $classes = DB::table('classes')->where('is_active', 1)->orderBy('name')->get();

        // class times already planned from today on, so the form can show what is on the chosen date
        $planned = DB::table('class_slots as s')->join('classes as c', 'c.id', '=', 's.class_id')
            ->where('s.starts_at', '>=', now()->startOfDay())->where('s.status', 'open')
            ->orderBy('s.starts_at')->limit(2000)
            ->get(['s.starts_at', 's.ends_at', 's.capacity', 'c.name']);
        $plannedByDay = $planned->groupBy(fn ($s) => substr($s->starts_at, 0, 10))
            ->map(fn ($day) => $day->map(fn ($s) => [
                'time' => Carbon::parse($s->starts_at)->format('g:i A') . ' - ' . Carbon::parse($s->ends_at)->format('g:i A'),
                'name' => $s->name,
            ])->values());

        return view('admin.classes.create', compact('date', 'classes', 'plannedByDay'));
    }

    /** Saves one or more times of a class on one date. */
    public function store(Request $r)
    {
        $v = $r->validate([
            'date'        => 'required|date_format:Y-m-d',
            'class_id'    => 'required|string',
            'name'        => 'required_if:class_id,new|nullable|string|max:120',
            'coach'       => 'nullable|string|max:120',
            'description' => 'nullable|string|max:1000',
            'capacity'    => 'required|integer|min:1|max:500',
            'start'       => 'required|array|min:1|max:24',
            'start.*'     => 'required|date_format:H:i',
            'end'         => 'required|array|size:' . count((array) $r->input('start', [])),
            'end.*'       => 'required|date_format:H:i',
        ], [
            'name.required_if' => __('Please type a name for the new class.'),
        ], [
            'date' => __('date'), 'capacity' => __('class size'), 'start.*' => __('start time'), 'end.*' => __('end time'),
        ]);

        // each time: ends after it starts, in the future, and not twice in the list
        $times = [];
        foreach ($v['start'] as $i => $start) {
            $s = Carbon::parse($v['date'] . ' ' . $start);
            $e = Carbon::parse($v['date'] . ' ' . $v['end'][$i]);
            if ($e->lessThanOrEqualTo($s)) {
                return back()->withInput()->with('error', __('Each class must end after it starts (:start).', ['start' => $s->format('g:i A')]));
            }
            if ($s->lessThanOrEqualTo(now())) {
                return back()->withInput()->with('error', __('A class cannot start in the past (:start).', ['start' => $s->format('d M Y g:i A')]));
            }
            if (isset($times[$s->format('H:i')])) {
                return back()->withInput()->with('error', __('The time :start is in the list twice.', ['start' => $s->format('g:i A')]));
            }
            $times[$s->format('H:i')] = [$s, $e];
        }
        ksort($times);

        try {
            $made = DB::transaction(function () use ($r, $v, $times) {
                if ($v['class_id'] === 'new') {
                    $classId = DB::table('classes')->insertGetId([
                        'name'             => trim($v['name']),
                        'coach'            => $this->clean($v['coach'] ?? null),
                        'description'      => $this->clean($v['description'] ?? null),
                        'default_capacity' => (int) $v['capacity'],
                        'is_active'        => 1,
                        'created_at'       => now(),
                    ]);
                } else {
                    $classId = (int) $v['class_id'];
                    abort_if(!DB::table('classes')->where('id', $classId)->where('is_active', 1)->exists(), 404);
                }
                $class = DB::table('classes')->where('id', $classId)->first();

                foreach ($times as [$s, $e]) {
                    DB::table('class_slots')->insert([
                        'class_id' => $classId, 'starts_at' => $s, 'ends_at' => $e,
                        'capacity' => (int) $v['capacity'], 'status' => 'open', 'created_at' => now(),
                    ]);
                }
                $this->audit($r, 'slots_created', $class->name . ' on ' . $v['date'] . ': '
                    . implode(', ', array_map(fn ($t) => $t[0]->format('g:i A'), $times)) . ', ' . $v['capacity'] . ' seats');

                return $class;
            });
        } catch (QueryException $e) {
            // uq_class_start: this class already starts at one of these times on that date
            if (($e->errorInfo[1] ?? null) === 1062) {
                return back()->withInput()->with('error', __('This class already has a time starting at one of these times on that date.'));
            }
            throw $e;
        }

        return redirect()->route('admin.classes.index', ['month' => substr($v['date'], 0, 7)])
            ->with('notice', trans_choice(':count time of ":name" was added on :date.|:count times of ":name" were added on :date.', count($times),
                ['name' => $made->name, 'date' => Carbon::parse($v['date'])->format('d M Y')]));
    }

    /** One class time: details, who booked, change it, or cancel it. */
    public function slot(int $id)
    {
        $slot = $this->findSlot($id);
        $bookings = DB::table('bookings as b')->join('users as u', 'u.id', '=', 'b.user_id')
            ->join('memberships as m', 'm.id', '=', 'b.membership_id')
            ->join('plans as p', 'p.id', '=', 'm.plan_id')
            ->leftJoin('users as x', 'x.id', '=', 'b.cancelled_by')
            ->where('b.slot_id', $id)
            ->orderByRaw("b.status = 'booked' DESC")->orderBy('b.id')
            ->select('b.*', 'u.name as user_name', 'u.phone', 'u.email', 'p.name as plan_name',
                'm.qr_token', 'x.name as cancelled_by_name')
            ->get();
        $taken = (int) $bookings->where('status', 'booked')->sum('seats');

        return view('admin.classes.slot', compact('slot', 'bookings', 'taken'));
    }

    /** Change the date, times or size of one class time. Customers who booked keep their seats. */
    public function updateSlot(Request $r, int $id)
    {
        $slot = $this->findSlot($id);
        if ($slot->status === 'cancelled') {
            return back()->with('error', __('This class is cancelled and cannot be changed.'));
        }
        $v = $r->validate([
            'date'     => 'required|date_format:Y-m-d',
            'start'    => 'required|date_format:H:i',
            'end'      => 'required|date_format:H:i',
            'capacity' => 'required|integer|min:1|max:500',
        ], [], ['date' => __('date'), 'start' => __('start time'), 'end' => __('end time'), 'capacity' => __('class size')]);

        $s = Carbon::parse($v['date'] . ' ' . $v['start']);
        $e = Carbon::parse($v['date'] . ' ' . $v['end']);
        if ($e->lessThanOrEqualTo($s)) {
            return back()->withInput()->with('error', __('Each class must end after it starts (:start).', ['start' => $s->format('g:i A')]));
        }
        $moved = $s->format('Y-m-d H:i:s') !== Carbon::parse($slot->starts_at)->format('Y-m-d H:i:s');
        if ($moved && $s->lessThanOrEqualTo(now())) {
            return back()->withInput()->with('error', __('A class cannot start in the past (:start).', ['start' => $s->format('d M Y g:i A')]));
        }

        try {
            $result = DB::transaction(function () use ($id, $s, $e, $v) {
                // lock the slot so nobody books while the size is checked
                DB::table('class_slots')->where('id', $id)->lockForUpdate()->first();
                $taken = ClassBooking::seatsTaken([$id])[$id] ?? 0;
                if ((int) $v['capacity'] < $taken) {
                    return $taken;
                }
                DB::table('class_slots')->where('id', $id)->update([
                    'starts_at' => $s, 'ends_at' => $e, 'capacity' => (int) $v['capacity'],
                ]);
                return null;
            });
        } catch (QueryException $ex) {
            if (($ex->errorInfo[1] ?? null) === 1062) {
                return back()->withInput()->with('error', __('This class already has a time starting at one of these times on that date.'));
            }
            throw $ex;
        }
        if ($result !== null) {
            return back()->withInput()->with('error', trans_choice('The class size cannot be smaller than the :count seat already booked.|The class size cannot be smaller than the :count seats already booked.', $result));
        }

        $this->audit($r, 'slot_updated', 'Slot id ' . $id . ': ' . $slot->class_name . ', now ' . $s->format('d M Y g:i A')
            . ' - ' . $e->format('g:i A') . ', ' . $v['capacity'] . ' seats');

        return redirect()->route('admin.classes.slot', $id)->with('notice', __('Class time saved.'));
    }

    /** Cancel one class time: every booking is cancelled and its sessions are returned. */
    public function cancelSlot(Request $r, int $id)
    {
        $slot = $this->findSlot($id);
        try {
            $n = ClassBooking::cancelSlot($r->user()->id, $id);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
        return redirect()->route('admin.classes.slot', $id)->with('notice',
            trans_choice('Class cancelled. :count booking was cancelled and its sessions returned.|Class cancelled. :count bookings were cancelled and their sessions returned.', $n));
    }

    /** Edit a kind of class (name, coach, usual size, shown or hidden). */
    public function editClass(int $id)
    {
        $class = DB::table('classes')->where('id', $id)->first();
        abort_if(!$class, 404);
        $upcoming = DB::table('class_slots')->where('class_id', $id)->where('status', 'open')->where('starts_at', '>', now())->count();

        return view('admin.classes.class', compact('class', 'upcoming'));
    }

    public function updateClass(Request $r, int $id)
    {
        abort_if(!DB::table('classes')->where('id', $id)->exists(), 404);
        $v = $r->validate([
            'name'             => 'required|string|max:120',
            'coach'            => 'nullable|string|max:120',
            'description'      => 'nullable|string|max:1000',
            'default_capacity' => 'required|integer|min:1|max:500',
        ], [], ['default_capacity' => __('usual class size')]);

        DB::table('classes')->where('id', $id)->update([
            'name'             => trim($v['name']),
            'coach'            => $this->clean($v['coach'] ?? null),
            'description'      => $this->clean($v['description'] ?? null),
            'default_capacity' => (int) $v['default_capacity'],
            'is_active'        => $r->boolean('is_active') ? 1 : 0,
        ]);
        $this->audit($r, 'class_updated', 'Class id ' . $id . ': ' . trim($v['name']) . ($r->boolean('is_active') ? '' : ' (hidden)'));

        return redirect()->route('admin.classes.index')->with('notice', __('Class ":name" was saved.', ['name' => trim($v['name'])]));
    }

    private function findSlot(int $id): object
    {
        $slot = DB::table('class_slots as s')->join('classes as c', 'c.id', '=', 's.class_id')
            ->where('s.id', $id)
            ->select('s.*', 'c.name as class_name', 'c.coach', 'c.description', 'c.is_active as class_active')->first();
        abort_if(!$slot, 404);
        return $slot;
    }

    /** "2026-12" from the address, or this month. */
    private function month(?string $value): Carbon
    {
        if (is_string($value) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $value)) {
            return Carbon::createFromFormat('Y-m-d', $value . '-01')->startOfDay();
        }
        return now()->startOfMonth()->startOfDay();
    }

    private function date(?string $value): ?Carbon
    {
        if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            try {
                return Carbon::createFromFormat('!Y-m-d', $value);
            } catch (\Throwable) {
                return null;
            }
        }
        return null;
    }

    private function clean(?string $s): ?string
    {
        return $s !== null && trim($s) !== '' ? trim($s) : null;
    }

    private function audit(Request $r, string $action, string $note): void
    {
        DB::table('audit_log')->insert([
            'actor_id' => $r->user()->id, 'action' => $action, 'order_id' => null,
            'note' => mb_substr($note, 0, 255), 'created_at' => now(),
        ]);
    }
}
