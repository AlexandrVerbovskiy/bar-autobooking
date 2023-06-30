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

        if (!$account || $account->paid_type != "paid" || $account->next_start_time > date('Y-m-d H:i:s')) {
            var_dump("Next_start_time higher than now. Account id: $account_id");
            return false;
        }

        if ($account->count_requests >= $this->max_count_requests) {
            var_dump("Limit requests used. Account id: $account_id");
            return false;
        }

        if ($account->booked) {
            var_dump("Closed because booked. Account id: $account_id");
            return false;
        }

<<<<<<< HEAD
        if ((!$account->normal_mode && $account->turbo_mode_requests_per_hours_done + $account->count_requests >= 6) || $account->count_requests >= 6) {

        }

        if ($account->fetching_now) {
            $accounts_to_send = [["id" => $account->id, "priority" => $account->priority]];
            $this->generateControllerTask(["accounts" => $accounts_to_send], 'checker');
            return false;
        }
=======
>>>>>>> 8a214057512d8ed62725e752787403e816b0751a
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
            $account = $this->validate_account($account_id);
        }

        try {
            if (isset($account) && $account) $this->base($account_id);
        } catch (\Exception $e) {
            var_dump($e);
            if (isset($account) && $account) {
                $this->unpredictableError($account, $e, $this->start_time, "Checker");
            }
        } finally {
            $this->mainProxyDeactivate();
        }
    }
}
