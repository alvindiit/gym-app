<?php

namespace App\Console\Commands;

use App\Support\Notifier;
use Illuminate\Console\Command;

class NotifyTest extends Command
{
    protected $signature = 'notify:test';
    protected $description = 'Send a test alert to every channel set in .env';

    public function handle(): int
    {
        $channels = (array) config('notify.channels');
        $this->info('Channels: ' . ($channels ? implode(', ', $channels) : '(none - set NOTIFY_CHANNELS in .env)'));
        if (!$channels) {
            return self::FAILURE;
        }

        $name = config('gym.name');
        $results = Notifier::sendAll(
            "Test alert from {$name}.\nIf you can read this, alerts work.",
            "Test alert from {$name}",
            ['ORD-TEST1234', 'Sample plan', '50.00', 'Test customer']
        );

        $ok = true;
        foreach ($results as $ch => [$good, $msg]) {
            $good ? $this->info("[$ch] OK - $msg") : $this->error("[$ch] NOT SENT - $msg");
            $ok = $ok && $good;
        }
        return $ok ? self::SUCCESS : self::FAILURE;
    }
}
