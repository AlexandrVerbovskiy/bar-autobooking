<?php

namespace App\Console\Commands;

use App\Models\Account;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SearchPaidForUpdateCookies extends Command
{
    protected $signature = 'command:paid-update';

    public function handle()
    {
        $current_date = now();
        $accounts = Account::where("paid_type", "paid")->where(function ($query) use ($current_date) {
            $query->where('next_update_cookies_start', '<=', $current_date)
                ->orWhereNull('next_update_cookies_start');
        })->get();

        foreach ($accounts as $account) {
            var_dump($account->id);
        }

        return Command::SUCCESS;
    }
}
