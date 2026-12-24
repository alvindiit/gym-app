<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('login');
    }

    public function login(Request $r)
    {
        $r->validate(['email' => 'required|email', 'password' => 'required|string']);
        $email = strtolower(trim($r->input('email')));

        if (!Auth::attempt(['email' => $email, 'password' => $r->input('password')])) {
            return back()->withInput(['email' => $email])
                ->withErrors(['email' => __('Email or password is wrong.')]);
        }

        $user = Auth::user();
        if ($user->status === 'blocked') {
            Auth::logout();
            $r->session()->invalidate();
            $r->session()->regenerateToken();
            return back()->withErrors(['email' => __('This account cannot log in. Please contact the gym.')]);
        }

        if ($user->role === 'admin') {
            // back to the page they were trying to open (e.g. a scanned QR link), else Orders
            return redirect()->intended(route('admin.orders.index'));
        }
        if (session('plan_id')) {
            return redirect()->route('checkout');
        }
        // came from "Log in to book" on the classes page: go back there
        $intended = (string) session('url.intended', '');
        if (str_starts_with($intended, route('classes'))) {
            return redirect()->intended(route('account'));
        }
        return redirect()->route('account');
    }

    public function logout(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();
        return redirect()->route('plans');
    }
}
