<?php

namespace App\Support;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

/**
 * A plan is on sale when "Show on website" is ticked and today is inside its optional selling period
 * (plans.sell_from to plans.sell_until, both days included).
 * Until database/sql/006_plan_selling_period.sql has been run, only "Show on website" counts.
 */
class PlanSale
{
    private static ?bool $ready = null;

    public static function ready(): bool
    {
        return self::$ready ??= Schema::hasColumns('plans', ['sell_from', 'sell_until']);
    }

    /** Limits a plans query to the plans customers can see and buy today. */
    public static function onSale(Builder $plans): Builder
    {
        $plans->where('is_active', 1);
        if (self::ready()) {
            $today = now()->toDateString();
            $plans->where(fn ($q) => $q->whereNull('sell_from')->orWhere('sell_from', '<=', $today))
                ->where(fn ($q) => $q->whereNull('sell_until')->orWhere('sell_until', '>=', $today));
        }

        return $plans;
    }

    /**
     * Where a plan stands today, for the admin list.
     *
     * @return array{0: string, 1: string|null} state (on_sale, hidden, upcoming, ended) and the date that goes with it
     */
    public static function state(object $plan): array
    {
        if (! $plan->is_active) {
            return ['hidden', null];
        }
        $today = now()->toDateString();
        $from = $plan->sell_from ?? null;
        $until = $plan->sell_until ?? null;
        if ($from && $from > $today) {
            return ['upcoming', Carbon::parse($from)->format('d M Y')];
        }
        if ($until && $until < $today) {
            return ['ended', Carbon::parse($until)->format('d M Y')];
        }

        return ['on_sale', $until ? Carbon::parse($until)->format('d M Y') : null];
    }
}
