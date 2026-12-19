<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/** Customer edits their own name, phone and password. The email cannot be changed here. */
class ProfileController extends Controller
{
    public function show(Request $r)
    {
        return view('profile', ['user' => $r->user()]);
    }

    public function update(Request $r)
    {
        $data = $r->validate([
            'name'  => 'required|string|max:120',
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\-\s]{8,20}$/'],
        ], [
            'phone.regex' => __('Please enter a valid phone number.'),
        ]);

        DB::table('users')->where('id', $r->user()->id)->update([
            'name'  => trim($data['name']),
            'phone' => trim($data['phone']),
        ]);

        return redirect()->route('profile.show')->with('notice', __('Your details were saved.'));
    }

    public function password(Request $r)
    {
        $user = $r->user();
        $data = $r->validate([
            'current_password' => 'required|string',
            'password'         => 'required|string|min:6|max:100|confirmed|different:current_password',
        ], [
            'password.different' => __('The new password must be different from the current one.'),
        ]);

        if (!Hash::check($data['current_password'], $user->password_hash)) {
            return back()->withErrors(['current_password' => __('Your current password is wrong.')]);
        }

        DB::table('users')->where('id', $user->id)->update(['password_hash' => Hash::make($data['password'])]);
        $r->session()->regenerate();

        return redirect()->route('profile.show')->with('notice', __('Your password was changed.'));
    }
}
