<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\OrderTerms;
use App\Support\PlanSale;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Admins can list, add and edit plans. Plans are never deleted (orders point to them):
 * untick "Show on website" to hide one.
 */
class AdminPlanController extends Controller
{
    public function index()
    {
        $plans = DB::table('plans')->orderBy('sort_order')->orderBy('price_sen')->get();
        $sold = DB::table('orders')->where('status', 'paid')
            ->select('plan_id', DB::raw('COUNT(*) as n'))->groupBy('plan_id')->pluck('n', 'plan_id');

        return view('admin.plans.index', ['plans' => $plans, 'sold' => $sold, 'saleReady' => PlanSale::ready()]);
    }

    public function create()
    {
        return view('admin.plans.form', ['plan' => null, 'openOrders' => 0, 'saleReady' => PlanSale::ready()]);
    }

    public function store(Request $r)
    {
        $data = $this->validated($r);
        $id = DB::table('plans')->insertGetId($data);
        $this->audit($r, 'plan_created', $id, $data);

        return redirect()->route('admin.plans.index')->with('notice', __('Plan ":name" was added.', ['name' => $data['name']]));
    }

    public function edit(int $id)
    {
        $plan = DB::table('plans')->where('id', $id)->first();
        abort_if(! $plan, 404);
        // Orders keep their own copy of sessions and validity once database/sql/005 has run, so editing is safe.
        // Before that, warn about orders that can still become paid: waiting for the admin, or still inside
        // their payment time (waiting for payment, or receipt rejected so the customer can upload a new one).
        $openOrders = OrderTerms::ready() ? 0 : DB::table('orders')->where('plan_id', $id)
            ->where(function ($q) {
                $q->where('status', 'awaiting_verification')
                    ->orWhere(function ($q) {
                        $q->whereIn('status', ['pending', 'rejected'])
                            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
                    });
            })->count();

        return view('admin.plans.form', ['plan' => $plan, 'openOrders' => $openOrders, 'saleReady' => PlanSale::ready()]);
    }

    public function update(Request $r, int $id)
    {
        abort_if(! DB::table('plans')->where('id', $id)->exists(), 404);
        $data = $this->validated($r);
        DB::table('plans')->where('id', $id)->update($data);
        $this->audit($r, 'plan_updated', $id, $data);

        return redirect()->route('admin.plans.index')->with('notice', __('Plan ":name" was saved.', ['name' => $data['name']]));
    }

    /** Checks the form and turns it into plan columns (price in sen, selling period as dates). */
    private function validated(Request $r): array
    {
        $saleReady = PlanSale::ready();
        $rules = [
            'name' => 'required|string|max:120',
            'description' => 'nullable|string|max:1000',
            'price' => 'required|numeric|min:0|max:100000',
            'sessions' => 'required|integer|min:1|max:1000',
            'valid_days' => 'nullable|integer|min:1|max:3650',
            'sort_order' => 'nullable|integer|min:-1000|max:1000',
            // total people per booking, the owner included (2 = owner + 1 friend)
            'total_person' => 'exclude_unless:can_share,1|required|integer|min:2|max:21',
        ];
        if ($saleReady) {
            $rules['sell_from'] = 'nullable|date_format:Y-m-d';
            $rules['sell_until'] = 'nullable|date_format:Y-m-d|after_or_equal:sell_from';
        }
        $v = $r->validate($rules, [
            'sell_until.after_or_equal' => __('The stop selling date must be on or after the start selling date.'),
        ], [
            'price' => __('price'), 'sell_from' => __('start selling date'), 'sell_until' => __('stop selling date'),
            'sessions' => __('sessions'), 'valid_days' => __('validity'), 'sort_order' => __('position'), 'total_person' => __('total person'),
        ]);

        $data = [
            'name' => trim($v['name']),
            'description' => isset($v['description']) && trim($v['description']) !== '' ? trim($v['description']) : null,
            'price_sen' => (int) round($v['price'] * 100),
            'sessions' => (int) $v['sessions'],
            'valid_days' => isset($v['valid_days']) ? (int) $v['valid_days'] : null,
            'is_active' => $r->boolean('is_active') ? 1 : 0,
            'sort_order' => (int) ($v['sort_order'] ?? 0),
            // stored as friends: 0 = only the owner; "total person" 3 = owner + 2 friends = 2
            'max_share' => $r->boolean('can_share') ? (int) $v['total_person'] - 1 : 0,
        ];
        if ($saleReady) {
            $data['sell_from'] = $v['sell_from'] ?? null;
            $data['sell_until'] = $v['sell_until'] ?? null;
        }

        return $data;
    }

    private function audit(Request $r, string $action, int $planId, array $data): void
    {
        DB::table('audit_log')->insert([
            'actor_id' => $r->user()->id, 'action' => $action, 'order_id' => null,
            'note' => mb_substr('Plan id '.$planId.': '.$data['name'].', price sen '.$data['price_sen']
                .(! empty($data['sell_from']) ? ', from '.$data['sell_from'] : '')
                .(! empty($data['sell_until']) ? ', until '.$data['sell_until'] : ''), 0, 255),
            'created_at' => now(),
        ]);
    }
}
