<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class Cleaner extends Command
{
    protected $signature = 'command:cleaner';

    public function handle()
    {
        //clearing logs
        $oneMonthAgo = DB::raw('DATE_SUB(NOW(), INTERVAL 1 MONTH)');
        DB::table('logs')->where('created_at', '<', $oneMonthAgo)->delete();

        //clearing last logs
        /*DB::table('last_logs')
            ->leftJoin('accounts', 'last_logs.account_id', '=', 'accounts.id')
            ->whereNull('accounts.id')
            ->delete();*/

        return Command::SUCCESS;
    }
}
