<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class QrToken
{
    // characters allowed in a code: no 0 O 1 I L, so staff can read and type it
    const CHARS = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';
    const LENGTH = 6;

    /** Makes one random code, e.g. "K7MX4Q". Does not check the database. */
    private static function random(): string
    {
        $code = '';
        for ($i = 0; $i < self::LENGTH; $i++) {
            $code .= self::CHARS[random_int(0, strlen(self::CHARS) - 1)];
        }
        return $code;
    }

    /** Makes a code that no membership is using yet. */
    public static function unique(): string
    {
        do {
            $code = self::random();
        } while (DB::table('memberships')->where('qr_token', $code)->exists());

        return $code;
    }

    /** Cleans what staff typed: "k7mx 4q" becomes "K7MX4Q". */
    public static function normalize(string $typed): string
    {
        return strtoupper(preg_replace('/\s+/', '', $typed));
    }
}
