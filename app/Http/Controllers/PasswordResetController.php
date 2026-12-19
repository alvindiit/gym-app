<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

/**
 * Forgot password. Uses the existing email_codes table (purpose = reset_password).
 * Only a hash of the link token is stored, never the token itself.
 */
class PasswordResetController extends Controller
{
    const TTL_MINUTES = 60;
    const MAX_PER_HOUR = 3;

    private static function hash(string $token): string
    {
        return hash_hmac('sha256', $token, (string) config('app.key'));
    }

    private function validRow(string $token)
    {
        return DB::table('email_codes')
            ->where('purpose', 'reset_password')
            ->where('code_hash', self::hash($token))
            ->whereNull('used_at')->where('expires_at', '>', now())
            ->first();
    }

    public function showForgot()
    {
        return view('forgot');
    }

    public function sendLink(Request $r)
    {
        $r->validate(['email' => 'required|email|max:190']);
        $email = strtolower(trim($r->input('email')));

        // Same answer whether or not the email exists, so nobody can test which emails are registered.
        $generic = __('If that email is registered, we have sent a link to reset the password. Please check your inbox (and spam folder). The link works for :minutes minutes.', ['minutes' => self::TTL_MINUTES]);

        $user = DB::table('users')->where('email', $email)->first();
        if (!$user || $user->status === 'blocked') {
            return back()->with('notice', $generic);
        }

        $base = DB::table('email_codes')->where('user_id', $user->id)->where('purpose', 'reset_password');
        $last = (clone $base)->orderByDesc('id')->first();
        $tooSoon = $last && \Illuminate\Support\Carbon::parse($last->created_at)->gt(now()->subSeconds(60));
        $tooMany = (clone $base)->where('created_at', '>', now()->subHour())->count() >= self::MAX_PER_HOUR;
        if ($tooSoon || $tooMany) {
            return back()->with('notice', $generic);
        }

        $token = bin2hex(random_bytes(32));
        DB::transaction(function () use ($user, $token) {
            // older links stop working as soon as a new one is requested
            DB::table('email_codes')->where('user_id', $user->id)->where('purpose', 'reset_password')
                ->whereNull('used_at')->update(['used_at' => now()]);
            DB::table('email_codes')->insert([
                'user_id'    => $user->id,
                'code_hash'  => self::hash($token),
                'purpose'    => 'reset_password',
                'expires_at' => now()->addMinutes(self::TTL_MINUTES),
                'created_at' => now(),
            ]);
        });

        $url  = route('password.reset', $token);
        $text = __('Hi :name,', ['name' => $user->name]) . "\n\n"
              . __('Someone asked to reset the password for your :gym account.', ['gym' => config('gym.name')]) . "\n"
              . __('Open this link to choose a new password (valid for :minutes minutes):', ['minutes' => self::TTL_MINUTES]) . "\n\n"
              . $url . "\n\n"
              . __('If this was not you, just ignore this email. Your password stays the same.');

        try {
            Mail::raw($text, function ($m) use ($user) {
                $m->to($user->email)->subject(__('Reset your password'));
            });
        } catch (\Throwable $e) {
            report($e);
        }

        return back()->with('notice', $generic);
    }

    public function showReset(string $token)
    {
        $valid = (bool) $this->validRow($token);
        return view('reset', compact('token', 'valid'));
    }

    public function reset(Request $r, string $token)
    {
        $data = $r->validate([
            'password' => 'required|string|min:6|max:100|confirmed',
        ]);

        $ok = false;
        DB::transaction(function () use ($token, $data, &$ok) {
            $row = DB::table('email_codes')
                ->where('purpose', 'reset_password')->where('code_hash', self::hash($token))
                ->whereNull('used_at')->where('expires_at', '>', now())
                ->lockForUpdate()->first();
            if (!$row) {
                return;
            }
            $user = DB::table('users')->where('id', $row->user_id)->lockForUpdate()->first();
            if (!$user || $user->status === 'blocked') {
                return;
            }

            $update = ['password_hash' => Hash::make($data['password'])];
            if ($user->status === 'unverified') {
                // they just proved they own this email address
                $update['email_verified_at'] = now();
                $update['status'] = 'active';
            }
            DB::table('users')->where('id', $user->id)->update($update);
            DB::table('email_codes')->where('user_id', $user->id)->where('purpose', 'reset_password')
                ->whereNull('used_at')->update(['used_at' => now()]);
            DB::table('audit_log')->insert([
                'actor_id' => $user->id, 'action' => 'password_reset',
                'order_id' => null, 'note' => $user->email, 'created_at' => now(),
            ]);
            $ok = true;
        });

        if (!$ok) {
            return redirect()->route('password.request')
                ->withErrors(['email' => __('This link has expired or was already used. Please request a new one.')]);
        }
        return redirect()->route('login')->with('notice', __('Your password was changed. Please log in with the new password.'));
    }
}
