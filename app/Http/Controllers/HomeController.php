<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

class HomeController extends Controller
{
    public function index()
    {
        $plans = DB::table('plans')->where('is_active', 1)
            ->orderBy('sort_order')->orderBy('price_sen')->get();
        return view('home', compact('plans'));
    }
}
