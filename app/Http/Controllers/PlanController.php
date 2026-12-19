<?php

namespace App\Http\Controllers;

use App\Support\PlanSale;
use Illuminate\Support\Facades\DB;

class PlanController extends Controller
{
    public function index()
    {
        $plans = PlanSale::onSale(DB::table('plans'))
            ->orderBy('sort_order')->orderBy('price_sen')->get();
        return view('plans', compact('plans'));
    }

    public function select(int $id)
    {
        $plan = PlanSale::onSale(DB::table('plans'))->where('id', $id)->first();
        abort_if(!$plan, 404);
        session(['plan_id' => $plan->id]);
        return redirect()->route('checkout');
    }
}
