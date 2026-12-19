<?php

namespace App\Http\Controllers;

use App\Support\EmailCodes;
use Illuminate\Http\Request;

class VerifyEmailController extends Controller
{
    public function show(Request $r)
    {
        if ($r->user()->isVerified()) {
            return redirect()->route('account');
        }
        return view('verify');
    }

    public function submit(Request $r)
    {
        $r->validate(['code' => 'required|digits:6']);
        $user = $r->user();
        if ($user->isVerified()) {
            return redirect()->route('account');
        }
        $err = EmailCodes::verify($user, $r->input('code'));
        if ($err) {
            return back()->withErrors(['code' => $err]);
        }
        return redirect()->route('account')->with('notice', __('Email verified. Thank you!'));
    }

    public function resend(Request $r)
    {
        $user = $r->user();
        if ($user->isVerified()) {
            return redirect()->route('account');
        }
        $err = EmailCodes::send($user);
        return back()->with($err ? 'error' : 'notice', $err ?? 'A new code was sent to ' . $user->email . '.');
    }
}
