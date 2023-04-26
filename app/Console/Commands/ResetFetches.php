<?php

namespace App\Console\Commands;

use App\Models\Account;
use Illuminate\Console\Command;

class ResetFetches extends Command
{
    protected $signature = 'command:reset';

    public function handle()
    {
        Account::where("id",">", "0")->update(['fetching_now' => 0]);
        Account::where("id",">", "0")->update(['active_now' => 0]);
        return Command::SUCCESS;
    }
}
