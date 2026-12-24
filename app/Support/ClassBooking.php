<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Class bookings: the rules in one place, used by the customer pages and the admin pages.
 *
 *   1 seat = 1 session, taken from the membership the moment the customer books.
 *   Seats per booking: 1 up to the plan's max_share + 1 (the owner plus friends).
 *   A slot never has more seats booked than its capacity.
 *   The customer can cancel the whole booking only CANCEL_HOURS or more before the class: the sessions go back.
 *   The admin can cancel a whole slot at any time: everyone's sessions go back.
 *
 * Every change locks rows in the same order (slot, then booking, then membership), so two people pressing
 * at the same moment wait for each other instead of both taking the last seat or the last session.
 * A problem the customer should see is thrown as a RuntimeException with a translated message.
 */
class ClassBooking
{
    public const CANCEL_HOURS = 24;

    /** Seats already taken in each slot: [slot_id => seats]. */
    public static function seatsTaken(array $slotIds): array
    {
        if (!$slotIds) {
            return [];
        }
        return DB::table('bookings')->whereIn('slot_id', $slotIds)->where('status', 'booked')
            ->groupBy('slot_id')->selectRaw('slot_id, SUM(seats) AS n')->pluck('n', 'slot_id')
            ->map(fn ($n) => (int) $n)->all();
    }

    /** Can this booking still be cancelled by the customer (sessions returned)? */
    public static function canCancel(object $booking, object $slot, ?Carbon $now = null): bool
    {
        $now ??= now();
        return $booking->status === 'booked'
            && $now->lessThanOrEqualTo(Carbon::parse($slot->starts_at)->subHours(self::CANCEL_HOURS));
    }

    /**
     * The customer's memberships that can pay for a class starting at $startsAt:
     * sessions left, and not expired before the class starts. The one that expires first comes first,
     * so sessions that would be lost soonest are used first.
     */
    public static function usableMemberships(int $userId, string $startsAt, bool $lock = false): Collection
    {
        $q = DB::table('memberships as m')
            ->join('plans as p', 'p.id', '=', 'm.plan_id')
            ->where('m.user_id', $userId)
            ->whereColumn('m.sessions_used', '<', 'm.sessions_total')
            ->where(fn ($q) => $q->whereNull('m.expires_at')->orWhere('m.expires_at', '>', $startsAt))
            ->orderByRaw('m.expires_at IS NULL')->orderBy('m.expires_at')->orderBy('m.id')
            ->select('m.*', 'p.name as plan_name', 'p.max_share');
        if ($lock) {
            $q->lockForUpdate();
        }
        return $q->get();
    }

    /** Most seats one membership allows in one booking: its share limit, and the sessions it has left. */
    public static function seatsAllowed(object $membership): int
    {
        return min((int) $membership->max_share + 1, $membership->sessions_total - $membership->sessions_used);
    }

    /** Most seats this customer can book for a class starting at $startsAt, before looking at seats left. */
    public static function maxSeatsFor(Collection $memberships): int
    {
        return (int) $memberships->map(fn ($m) => self::seatsAllowed($m))->max();
    }

    /**
     * Book $seats seats in a slot. Returns the new booking id.
     * Throws RuntimeException (message for the customer) if the booking is not allowed.
     */
    public static function book(int $userId, int $slotId, int $seats, ?string $friendNames): int
    {
        return DB::transaction(function () use ($userId, $slotId, $seats, $friendNames) {
            $now = now();

            // 1. the slot first: everyone booking this slot waits here, one at a time
            $slot = DB::table('class_slots')->where('id', $slotId)->lockForUpdate()->first();
            if (!$slot) {
                throw new RuntimeException(__('This class was not found.'));
            }
            $class = DB::table('classes')->where('id', $slot->class_id)->first();
            if ($slot->status !== 'open' || !$class || !$class->is_active) {
                throw new RuntimeException(__('This class is cancelled.'));
            }
            if (Carbon::parse($slot->starts_at)->lessThanOrEqualTo($now)) {
                throw new RuntimeException(__('This class has already started.'));
            }
            if ($seats < 1) {
                throw new RuntimeException(__('Please choose how many people are coming.'));
            }

            $already = DB::table('bookings')->where('slot_id', $slotId)->where('user_id', $userId)
                ->where('status', 'booked')->exists();
            if ($already) {
                throw new RuntimeException(__('You have already booked this class.'));
            }

            $left = $slot->capacity - (self::seatsTaken([$slotId])[$slotId] ?? 0);
            if ($left <= 0) {
                throw new RuntimeException(__('Sorry, this class is full.'));
            }
            if ($seats > $left) {
                throw new RuntimeException(trans_choice('Only :count seat left.|Only :count seats left.', $left));
            }

            // 2. the membership that pays: the first (expires soonest) that allows this many seats
            $memberships = self::usableMemberships($userId, $slot->starts_at, true);
            if ($memberships->isEmpty()) {
                throw new RuntimeException(__('You need a plan with sessions left (and still valid on the class date) to book.'));
            }
            $m = $memberships->first(fn ($m) => self::seatsAllowed($m) >= $seats);
            if (!$m) {
                $max = self::maxSeatsFor($memberships);
                throw new RuntimeException(trans_choice('Your plan allows :count person for this class.|Your plan allows up to :count people for this class.', $max));
            }

            DB::table('memberships')->where('id', $m->id)->increment('sessions_used', $seats);

            $names = $friendNames !== null ? trim(preg_replace('/\s+/', ' ', $friendNames)) : '';
            $bookingId = DB::table('bookings')->insertGetId([
                'slot_id'       => $slotId,
                'user_id'       => $userId,
                'membership_id' => $m->id,
                'seats'         => $seats,
                'friend_names'  => $seats > 1 && $names !== '' ? mb_substr($names, 0, 255) : null,
                'status'        => 'booked',
                'created_at'    => $now,
            ]);

            self::audit($userId, 'class_booked', $m->order_id,
                self::describe($class, $slot) . ', ' . $seats . ' seat(s). Sessions left: '
                . ($m->sessions_total - $m->sessions_used - $seats));

            return $bookingId;
        });
    }

    /** The customer cancels their own booking (CANCEL_HOURS or more before): all its sessions go back. */
    public static function cancelByCustomer(int $userId, int $bookingId): void
    {
        DB::transaction(function () use ($userId, $bookingId) {
            $peek = DB::table('bookings')->where('id', $bookingId)->where('user_id', $userId)->first();
            if (!$peek) {
                throw new RuntimeException(__('This booking was not found.'));
            }
            $slot = DB::table('class_slots')->where('id', $peek->slot_id)->lockForUpdate()->first();
            $booking = DB::table('bookings')->where('id', $bookingId)->lockForUpdate()->first();

            if ($booking->status !== 'booked') {
                throw new RuntimeException(__('This booking is already cancelled.'));
            }
            if (!self::canCancel($booking, $slot)) {
                throw new RuntimeException(trans_choice('Bookings can only be cancelled :count hour or more before the class.|Bookings can only be cancelled :count hours or more before the class.', self::CANCEL_HOURS));
            }

            self::release($booking, 'cancelled', $userId);
            $class = DB::table('classes')->where('id', $slot->class_id)->first();
            self::audit($userId, 'class_cancelled', self::orderOf($booking),
                self::describe($class, $slot) . ', ' . $booking->seats . ' seat(s) cancelled by customer, sessions returned');
        });
    }

    /** The admin cancels a whole slot: every booking in it is cancelled and its sessions go back. Returns bookings cancelled. */
    public static function cancelSlot(int $adminId, int $slotId): int
    {
        return DB::transaction(function () use ($adminId, $slotId) {
            $slot = DB::table('class_slots')->where('id', $slotId)->lockForUpdate()->first();
            if (!$slot) {
                throw new RuntimeException(__('This class was not found.'));
            }
            if ($slot->status === 'cancelled') {
                throw new RuntimeException(__('This class is already cancelled.'));
            }
            $class = DB::table('classes')->where('id', $slot->class_id)->first();

            $bookings = DB::table('bookings')->where('slot_id', $slotId)->where('status', 'booked')
                ->orderBy('id')->lockForUpdate()->get();
            foreach ($bookings as $b) {
                self::release($b, 'slot_cancelled', $adminId);
                self::audit($adminId, 'class_cancelled', self::orderOf($b),
                    self::describe($class, $slot) . ', ' . $b->seats . ' seat(s) cancelled by the gym, sessions returned');
            }

            DB::table('class_slots')->where('id', $slotId)->update(['status' => 'cancelled']);
            self::audit($adminId, 'slot_cancelled', null, 'Slot id ' . $slotId . ': ' . self::describe($class, $slot)
                . ', ' . count($bookings) . ' booking(s) refunded');

            return count($bookings);
        });
    }

    /** Marks a booking cancelled and gives its sessions back to the membership it came from. */
    private static function release(object $booking, string $status, int $byUserId): void
    {
        DB::table('bookings')->where('id', $booking->id)->update([
            'status' => $status, 'cancelled_at' => now(), 'cancelled_by' => $byUserId,
        ]);
        // never below 0, even if an admin already returned sessions by hand
        DB::table('memberships')->where('id', $booking->membership_id)->lockForUpdate()->first();
        DB::table('memberships')->where('id', $booking->membership_id)
            ->update(['sessions_used' => DB::raw('GREATEST(CAST(sessions_used AS SIGNED) - ' . (int) $booking->seats . ', 0)')]);
    }

    private static function orderOf(object $booking): ?int
    {
        return DB::table('memberships')->where('id', $booking->membership_id)->value('order_id');
    }

    /** "HIIT, 30 Dec 2026 3:00 PM" for the audit log. */
    public static function describe(?object $class, object $slot): string
    {
        return ($class->name ?? 'Class') . ', ' . Carbon::parse($slot->starts_at)->format('d M Y g:i A');
    }

    private static function audit(int $actorId, string $action, ?int $orderId, string $note): void
    {
        DB::table('audit_log')->insert([
            'actor_id' => $actorId, 'action' => $action, 'order_id' => $orderId,
            'note' => mb_substr($note, 0, 255), 'created_at' => now(),
        ]);
    }
}
