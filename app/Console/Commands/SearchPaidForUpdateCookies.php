<?php

namespace App\Console\Commands;

use App\Models\Account;
use App\Traits\HelperTrait;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SearchPaidForUpdateCookies extends Command
{
    protected $signature = 'command:paid-update';
    use HelperTrait;

    public function handle()
    {
        $accounts = Account::where("paid_type", "paid")
            ->where("booked", "0")
            ->where("turbo_mode_duration_hours", ">", "0")
            ->where(function ($query) {
                $query->whereRaw('next_update_cookies_start is null or next_update_cookies_start <= NOW()');
            })->get();

        var_dump("Count: " . $accounts->count());

        $test = [];
        foreach ($accounts as $account) {
            if ((is_null($account->next_reset_mode_time) && $account->normal_mode = true) || (!is_null($account->next_reset_mode_time) && Carbon::parse($account->next_reset_mode_time)->isPast())) {
                $account->next_reset_mode_time = null;
                $account->normal_mode = false;
                $account->turbo_mode_requests_done = 0;
                $account->save();
            }

            if ($account->normal_mode) continue;

            $test[] = $account;
            var_dump($account->id);
            $this->generateControllerTask(["account_id" => $account->id], "update-paid-cookies");
        }
        var_dump("Count to send: " . count($test));

        return Command::SUCCESS;
    }
}
