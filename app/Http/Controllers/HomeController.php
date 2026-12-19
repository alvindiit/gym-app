<?php

namespace App\Http\Controllers;

use App\Support\PlanSale;
use Illuminate\Support\Facades\DB;

class HomeController extends Controller
{
    public function index()
    {
        $plans = PlanSale::onSale(DB::table('plans'))
            ->orderBy('sort_order')->orderBy('price_sen')->get();
        return view('home', compact('plans'));
    }
}
