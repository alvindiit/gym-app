<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

class PlanController extends Controller
{
    public function index()
    {
        $plans = DB::table('plans')->where('is_active', 1)
            ->orderBy('sort_order')->orderBy('price_sen')->get();
        return view('plans', compact('plans'));
    }

    public function select(int $id)
    {
        $plan = DB::table('plans')->where('id', $id)->where('is_active', 1)->first();
        abort_if(!$plan, 404);
        session(['plan_id' => $plan->id]);
        return redirect()->route('checkout');
    }
}
