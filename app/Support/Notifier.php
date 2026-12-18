<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Alerts for the boss. A failure here must NEVER break what the customer is doing,
 * so everything is wrapped and only logged.
 */
class Notifier
{
    /** A customer's receipt was accepted and the order is waiting for the boss. */
    public static function receiptSubmitted(string $orderNo): void
    {
        if (!config('notify.channels')) {
            return;
        }
        $job = function () use ($orderNo) {
            try {
                $o = DB::table('orders as o')
                    ->join('plans as p', 'p.id', '=', 'o.plan_id')
                    ->join('users as u', 'u.id', '=', 'o.user_id')
                    ->where('o.order_no', $orderNo)
                    ->select('o.id', 'o.order_no', 'o.amount_sen', 'p.name as plan_name', 'u.name', 'u.phone')
                    ->first();
                if (!$o) {
                    return;
                }
                $amount = number_format($o->amount_sen / 100, 2);
                $text = "New receipt: {$o->order_no}\n{$o->plan_name}, RM {$amount}\nFrom: {$o->name} ({$o->phone})\n"
                      . 'Check: ' . url('/admin/orders/' . $o->id);
                $subject = "New receipt {$o->order_no}: {$o->plan_name}, RM {$amount}";

                self::sendAll($text, $subject, [$o->order_no, $o->plan_name, $amount, $o->name]);
            } catch (\Throwable $e) {
                report($e);
            }
        };

        // Run after the customer already got their page, so they never wait for the alert.
        if (function_exists('defer')) {
            defer($job);
        } else {
            $job();
        }
    }

    /** Sends to every channel listed in NOTIFY_CHANNELS. Returns [channel => [ok, message]]. */
    public static function sendAll(string $text, string $subject, array $waVars): array
    {
        $out = [];
        foreach ((array) config('notify.channels') as $ch) {
            try {
                $out[$ch] = match ($ch) {
                    'telegram' => self::telegram($text),
                    'email'    => self::email($subject, $text),
                    'whatsapp' => self::whatsapp($waVars, $text),
                    default    => [false, "Unknown channel '$ch' in NOTIFY_CHANNELS"],
                };
            } catch (\Throwable $e) {
                $out[$ch] = [false, $e->getMessage()];
                Log::warning("Alert channel $ch failed: " . $e->getMessage());
            }
        }
        return $out;
    }

    /** Telegram bot message to every chat id in TELEGRAM_CHAT_ID. */
    public static function telegram(string $text): array
    {
        $c = config('notify.telegram');
        if (!$c['token'] || !$c['chat_id']) {
            return [false, 'TELEGRAM_BOT_TOKEN or TELEGRAM_CHAT_ID is empty in .env'];
        }
        $ids = array_filter(array_map('trim', explode(',', $c['chat_id'])));
        $all = true;
        $info = [];
        foreach ($ids as $id) {
            try {
                $res = Http::timeout(8)->acceptJson()->post('https://api.telegram.org/bot' . $c['token'] . '/sendMessage', [
                    'chat_id' => $id, 'text' => $text,
                ]);
                if ($res->successful() && $res->json('ok')) {
                    $info[] = "$id: sent";
                } else {
                    $all = false;
                    $info[] = "$id: FAILED " . ($res->json('description') ?? $res->body());
                    Log::warning('Telegram alert failed', ['chat' => $id, 'status' => $res->status(), 'body' => $res->body()]);
                }
            } catch (\Throwable $e) {
                $all = false;
                $info[] = "$id: FAILED " . $e->getMessage();
                Log::warning('Telegram alert error: ' . $e->getMessage());
            }
        }
        return [$all && $ids, implode("\n", $info) ?: 'No chat id in TELEGRAM_CHAT_ID'];
    }

    /** Email through the normal MAIL_* settings (the Plesk mailbox). */
    public static function email(string $subject, string $text): array
    {
        $to = array_filter(array_map('trim', explode(',', (string) config('notify.email.to'))));
        if (!$to) {
            return [false, 'NOTIFY_EMAIL_TO is empty in .env'];
        }
        Mail::raw($text, function ($m) use ($to, $subject) {
            $m->to($to)->subject($subject);
        });
        return [true, 'sent to ' . implode(', ', $to)];
    }

    /**
     * Sends to every number in WHATSAPP_TO.
     * $vars = values for the template, in order {{1}} {{2}} ...; $text = used when no template is set.
     * Returns [ok(bool), message(string)] so the test command can show what happened.
     */
    public static function whatsapp(array $vars, string $text): array
    {
        $c = config('notify.whatsapp');
        if (!$c['token'] || !$c['phone_number_id'] || !$c['to']) {
            return [false, 'WHATSAPP_TOKEN, WHATSAPP_PHONE_NUMBER_ID or WHATSAPP_TO is empty in .env'];
        }

        $numbers = array_filter(array_map(function ($n) {
            $n = preg_replace('/\D+/', '', $n);
            return str_starts_with($n, '0') ? '60' . substr($n, 1) : $n;   // Malaysian 01x -> 601x
        }, explode(',', $c['to'])));

        $url = 'https://graph.facebook.com/' . $c['version'] . '/' . $c['phone_number_id'] . '/messages';
        $all = true;
        $info = [];

        foreach ($numbers as $to) {
            $body = ['messaging_product' => 'whatsapp', 'recipient_type' => 'individual', 'to' => $to];

            if ($c['template'] === '') {
                $body['type'] = 'text';
                $body['text'] = ['body' => $text];
            } elseif ($c['template'] === 'hello_world') {          // Meta's built-in test template, no variables
                $body['type'] = 'template';
                $body['template'] = ['name' => 'hello_world', 'language' => ['code' => 'en_US']];
            } else {
                $body['type'] = 'template';
                $body['template'] = [
                    'name'       => $c['template'],
                    'language'   => ['code' => $c['language']],
                    'components' => [[
                        'type'       => 'body',
                        'parameters' => array_map(fn ($v) => ['type' => 'text', 'text' => self::clean($v)], $vars),
                    ]],
                ];
            }

            try {
                $res = Http::timeout(8)->withToken($c['token'])->acceptJson()->post($url, $body);
                if ($res->successful()) {
                    $info[] = "$to: sent";
                } else {
                    $all = false;
                    $msg = $res->json('error.message') ?? $res->body();
                    $info[] = "$to: FAILED (HTTP {$res->status()}) $msg";
                    Log::warning('WhatsApp alert failed', ['to' => $to, 'status' => $res->status(), 'body' => $res->body()]);
                }
            } catch (\Throwable $e) {
                $all = false;
                $info[] = "$to: FAILED " . $e->getMessage();
                Log::warning('WhatsApp alert error: ' . $e->getMessage());
            }
        }
        return [$all && $numbers, implode("\n", $info) ?: 'No valid number in WHATSAPP_TO'];
    }

    /** WhatsApp rejects empty values, line breaks and very long values in template variables. */
    private static function clean($v): string
    {
        $v = trim(preg_replace('/\s+/', ' ', (string) $v));
        return $v === '' ? '-' : mb_substr($v, 0, 60);
    }
}
