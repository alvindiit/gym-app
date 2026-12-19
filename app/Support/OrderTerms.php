<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * An order keeps its own copy of the plan's sessions and validity (orders.sessions / orders.valid_days),
 * taken when it is placed, so editing a plan later never changes what an existing order gives.
 * Until database/sql/005_order_plan_terms.sql has been run, the plan's current values are used, as before.
 */
class OrderTerms
{
    private static ?bool $ready = null;

    public static function ready(): bool
    {
        return self::$ready ??= Schema::hasColumns('orders', ['sessions', 'valid_days']);
    }

    /** Columns to copy into a new order. */
    public static function copyFrom(object $plan): array
    {
        return self::ready() ? ['sessions' => $plan->sessions, 'valid_days' => $plan->valid_days] : [];
    }

    /** Sessions and validity this order gives: its own copy, or the plan's for orders without one. */
    public static function of(object $order, object $plan): array
    {
        if (self::ready() && isset($order->sessions)) {
            return ['sessions' => (int) $order->sessions, 'valid_days' => $order->valid_days !== null ? (int) $order->valid_days : null];
        }

        return ['sessions' => (int) $plan->sessions, 'valid_days' => $plan->valid_days !== null ? (int) $plan->valid_days : null];
    }

    /** select() columns for an "orders as o JOIN plans as p" query, named sessions and valid_days. */
    public static function selectColumns(): array
    {
        return self::ready()
            ? [DB::raw('COALESCE(o.sessions, p.sessions) as sessions'),
               DB::raw('CASE WHEN o.sessions IS NULL THEN p.valid_days ELSE o.valid_days END as valid_days')]
            : ['p.sessions', 'p.valid_days'];
    }
}
