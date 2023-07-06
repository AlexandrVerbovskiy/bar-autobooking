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

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($data)
    {
        $this->account_id = $data['account_id'];
        $this->setProxy($data["proxy"] ?? null);
        $this->bindConstants();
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

        if ($account->paid_type != "paid") {
            $this->saveNowStartedError("Account: $account->email is not payed", "normal", $account);
            return false;
        }

        if ($account->next_start_time > date('Y-m-d H:i:s')) {
            $this->saveNowStartedError("'Next start time' higher than now. Account: $account->email", $this->getAccountMode($account), $account);
            return false;
        }

        if (intval($account->count_requests) - intval($account->turbo_mode_requests_per_hours_done) >= $this->max_count_requests) {
            $this->saveNowStartedError("Account $account->email has spent all hours on requests, so the booking attempt was skipped", $this->getAccountMode($account), $account);
            return false;
        }

        if ($account->booked) {
            $this->saveNowStartedError("Account $account->email wasn't started checking because it was booked before",  $this->getAccountMode($account), $account);
            return false;
        }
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
        $account_id = $this->account_id;

        if ($account_id) {
            $server_checked = $this->check_server();
        }

        if (isset($server_checked) && $server_checked) {
            $this->account = $this->validate_account($account_id);
        }

        try {
            $this->base();
        } catch (\Exception $e) {
            var_dump($e);
            $this->unpredictableError($e, $this->start_time, "Checker");
        } finally {
            $this->mainProxyDeactivate();
            DB::table('accounts')->where("id", $this->account_id)->update(["fetching_now" => 0]);
        }
    }
}
