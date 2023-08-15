<?php

namespace App\Console\Commands;

use App\Models\Account;
use Illuminate\Console\Command;

class ResetAccounts extends Command
{
    protected $signature = 'command:reset-accounts';

    public function handle()
    {
        Account::whereRaw("(next_start_time is null or next_start_time < now()) AND count_blocked>1")->update(['count_blocked' => 0, 'next_start_time' => null]);
        Account::whereRaw("DATE_ADD(time_prev_reset_request_count, INTERVAL 1 HOUR) < now()")->update(['count_requests' => 0, 'turbo_mode_requests_per_hours_done' => 0, 'time_prev_reset_request_count' => date('Y-m-d H:i:s')]);
        return Command::SUCCESS;
    }
}
