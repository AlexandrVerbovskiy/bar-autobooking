<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class Cleaner extends Command
{
    protected $signature = 'command:cleaner';

    private function clearTable($table_name, $time_field){
        $log_life_time = DB::raw('DATE_SUB(NOW(), INTERVAL 3 DAY)');
        $limit = 3000;
        $deleted = 0;

        do {
            DB::table($table_name)
                ->where($time_field, '<', $log_life_time)
                ->limit($limit)
                ->delete();

            $deletedCount = DB::table($table_name)
                ->where($time_field, '<', $log_life_time)
                ->first();
            $deleted++;
            $sleepDuration = mt_rand(1000000, 3000000);
            usleep($sleepDuration);
        } while ($deletedCount);
    }

    public function handle()
    {
        //clearing logs
        $this->clearTable('logs', 'created_at');
        $this->clearTable('requests_log', 'created_at');
        $this->clearTable('failed_jobs', 'failed_at');


        //clearing last logs
        /*DB::table('last_logs')
            ->leftJoin('accounts', 'last_logs.account_id', '=', 'accounts.id')
            ->whereNull('accounts.id')
            ->delete();*/

        return Command::SUCCESS;
    }
}
