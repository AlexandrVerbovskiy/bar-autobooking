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
        $oneWeekAgo = DB::raw('DATE_SUB(NOW(), INTERVAL 1 WEEK)');
        $limit = 5000;
        $deleted = 0;

        do {
            DB::table('logs')
                ->where('created_at', '<', $oneWeekAgo)
                ->limit($limit)
                ->delete();

            $deletedCount = DB::table('logs')
                ->where('created_at', '<', $oneWeekAgo)
                ->first();
            $deleted++;
            var_dump($deleted);
            $sleepDuration = mt_rand(1000000, 3000000);
            usleep($sleepDuration);
        } while ($deletedCount);

        $oneWeekAgo = DB::raw('DATE_SUB(NOW(), INTERVAL 1 WEEK)');
        $limit = 5000;
        $deleted = 0;

        do {
            DB::table('requests_log')
                ->where('created_at', '<', $oneWeekAgo)
                ->limit($limit)
                ->delete();

            $deletedCount = DB::table('logs')
                ->where('created_at', '<', $oneWeekAgo)
                ->first();
            $deleted++;
            var_dump($deleted);
            $sleepDuration = mt_rand(1000000, 3000000);
            usleep($sleepDuration);
        } while ($deletedCount);

        //clearing last logs
        /*DB::table('last_logs')
            ->leftJoin('accounts', 'last_logs.account_id', '=', 'accounts.id')
            ->whereNull('accounts.id')
            ->delete();*/

        return Command::SUCCESS;
    }
}
