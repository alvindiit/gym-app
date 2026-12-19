<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class EmailCodes
{
    const TTL_MINUTES = 10;
    const MAX_ATTEMPTS = 5;
    const MAX_PER_HOUR = 5;

    private static function hash(string $code): string
    {
        return hash_hmac('sha256', $code, (string) config('app.key'));
    }

    /** Sends a code. Returns null on success, or an error message. */
    public static function send(User $user): ?string
    {
        $base = DB::table('email_codes')->where('user_id', $user->id)->where('purpose', 'verify_email');

        $last = (clone $base)->orderByDesc('id')->first();
        if ($last && Carbon::parse($last->created_at)->gt(now()->subSeconds(60))) {
            return __('Please wait a minute before asking for another code.');
        }
        if ((clone $base)->where('created_at', '>', now()->subHour())->count() >= self::MAX_PER_HOUR) {
            return __('Too many codes requested. Please try again later or contact the gym.');
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        DB::table('email_codes')->insert([
            'user_id'    => $user->id,
            'code_hash'  => self::hash($code),
            'purpose'    => 'verify_email',
            'expires_at' => now()->addMinutes(self::TTL_MINUTES),
            'created_at' => now(),
        ]);

        $text = __('Your :gym verification code is :code.', ['gym' => config('gym.name'), 'code' => $code]) . "\n"
              . __('It expires in :minutes minutes.', ['minutes' => self::TTL_MINUTES]) . "\n"
              . __('If you did not request this, you can ignore this email.');

        try {
            Mail::raw($text, function ($m) use ($user) {
                $m->to($user->email)->subject(__('Your verification code'));
            });
        } catch (\Throwable $e) {
            report($e);
            return __('We could not send the email right now. Please contact the gym: :phone', ['phone' => config('gym.contact_phone')]);
        }
        return null;
    }

    /** Checks a code. Returns null on success, or an error message. */
    public static function verify(User $user, string $code): ?string
    {
        $row = DB::table('email_codes')
            ->where('user_id', $user->id)->where('purpose', 'verify_email')
            ->whereNull('used_at')->where('expires_at', '>', now())
            ->orderByDesc('id')->first();

        if (!$row) {
            return __('The code has expired. Please request a new one.');
        }
        if ($row->attempts >= self::MAX_ATTEMPTS) {
            return __('Too many wrong attempts. Please request a new code.');
        }

        DB::table('email_codes')->where('id', $row->id)->increment('attempts');

        if (!hash_equals($row->code_hash, self::hash($code))) {
            return __('Wrong code. Please try again.');
        }

        DB::transaction(function () use ($row, $user) {
            DB::table('email_codes')->where('id', $row->id)->update(['used_at' => now()]);
            DB::table('users')->where('id', $user->id)->update([
                'email_verified_at' => now(),
                'status'            => 'active',
            ]);
        });
        return null;
    }
}
