<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExpireOrders extends Command
{
    protected $signature = 'orders:expire';
    protected $description = 'Mark unpaid orders past their time limit as expired';

    public function handle()
    {
        $n = DB::table('orders')
            ->whereIn('status', ['pending', 'rejected'])
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->update(['status' => 'expired', 'updated_at' => now()]);

        $this->info("Expired {$n} order(s).");
        return self::SUCCESS;
    }
}
