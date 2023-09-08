<?php

namespace App\Jobs;

use App\Models\Account;
use App\Models\Statistic;
use App\Traits\SearchDateTrait;
use App\Traits\TelegramTrait;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

class CheckerBookedDateJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    use TelegramTrait;
    use SearchDateTrait;

    private $account_id = null;
    private $start_time = null;
    private $triggered_date = null;
    private $time_available_date_changed = null;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($data)
    {
        $this->account_id = $data['account_id'];
        $this->triggered_date = $data['triggered_date'];
        $this->musted_start_date = $data['start_date'];
        $this->time_available_date_changed = $data['time_available_date_changed'];
        $this->trigger_account_id = $data['triggered_id'];
        $this->setProxy($data["proxy"] ?? null);
        $this->bindConstants();
        $this->event_type = "checker";
    }

    private function check_server()
    {
        $statistic = Statistic::where("id", ">", "-1")->firstOrNew();
        if ($statistic->unblocked_time > date('Y-m-d H:i:s')) {
            return false;
        }
        return true;
    }

    private function validate_account($account_id)
    {
        $account = Account::where("id", $account_id)->first();

        if (!$account) {
            $this->withoutAccountsError("Checker. Account with id $account_id wasn't find");
            return false;
        }

        $res = $this->checkAccountToBookingBeforeTrying($account, $this->triggered_date);
        var_dump("res checking: ", $res);
        if (!$res) return false;

        $account->prev_triggered_date = $this->triggered_date;
        $account->time_available_date_changed_checking = $this->time_available_date_changed;
        $account->save();

        return $account;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $this->start_time = date("Y-m-d H:i:s", time());
        $this->start_time_micro = $this->getCurrentMicroTime();
        $account_id = $this->account_id;

        if ($account_id) {
            $server_checked = $this->check_server();
        }

        if (isset($server_checked) && $server_checked) {
            $this->account = $this->validate_account($account_id);
        }

        try {
            if (!$this->account) return;
            $this->saveErrorLog("Checking process started", $this->getAccountMode($this->account));
            var_dump("Checker. Started");
            $this->base();
        } catch (\Exception $e) {
            var_dump($e);
            $this->unpredictableError($e, "Checker");
        } finally {
            var_dump("this");
            $this->mainProxyDeactivate();
            DB::table('accounts')->where("id", $this->account_id)->update(["fetching_now" => 0]);
        }
    }
}
