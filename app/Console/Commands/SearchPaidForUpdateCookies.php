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
        var_dump("Count: " ,  $accounts->count());

        foreach ($accounts as $account) {
            if (!is_null($account->next_reset_mode_time) && Carbon::parse($account->next_reset_mode_time)->isPast()) {
                $account->next_reset_mode_time = null;
                $account->normal_mode = false;
                $account->turbo_mode_requests_done = 0;
                $account->save();
            }

            if($account->deactivated_on_site){
                $this->saveNowStartedError("Account: $account->email was not start updating cookie because the site made it inactive", $this->getAccountMode($account), $account);
                continue;
            }

            if ($account->normal_mode) continue;

            $this->generateControllerTask(["account_id" => $account->id], "update-paid-cookies");

            var_dump($account->id);
        }

        return Command::SUCCESS;
    }
}
