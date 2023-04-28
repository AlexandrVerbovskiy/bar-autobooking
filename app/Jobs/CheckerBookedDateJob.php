<?php

namespace App\Jobs;

use App\Models\Account;
use App\Models\StaticModel;
use App\Models\Statistic;
use App\Traits\SearchDateTrait;
use App\Traits\TelegramTrait;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Arr;

class CheckerBookedDateJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    use TelegramTrait;
    use SearchDateTrait;

    private $account_id = null;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($data)
    {
        $this->account_id = $data['account_id'];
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
            var_dump("next_start_time higher than now");
            return false;
        }

        $maxCountRequests = intval(StaticModel::where("key", "Max count requests")->first()->value);

        if ($account->count_requests >= $maxCountRequests) {
            var_dump("limit requests used");
            return false;
        }

        if ($account->booked) {
            var_dump("closed because booked");
            return false;
        }

        if ($account->fetching_now) {
            CheckerBookedDateJob::dispatch(["account_id" => $account_id])->onQueue("worker")->delay(now()->addSeconds(2));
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
        $account_id = $this->account_id;
        if ($account_id) {
            $server_checked = $this->check_server();
        }

        if (isset($server_checked) && $server_checked) {
            $account = $this->validate_account($account_id);
        }
        try {
            if (isset($account) && $account) {
                var_dump("checker: " . $account->id);

                $account->fetching_now = true;
                $account->start_activity = date("Y-m-d H:i:s");
                $account->finish_activity = null;
                $account->save();

                //$this->selected_proxy = Arr::random($this->proxy);
                $this->selected_proxy = $this->proxy[1];

                var_dump("main started ", $account->id);

                $res = $this->main($account);

                var_dump("main ended1 ", $account->id);


                $account->fetching_now = false;
                $account->finish_activity = date("Y-m-d H:i:s");
                $account->save();

                var_dump("main ended2 ", $account->id);

                if ($res["error"]) {
                    var_dump($res["message"]);
                    $this->saveErrorLog($account->id, $res["message"]);
                } else {
                    $this->saveSuccessLog($account->id, $res["new_date"], $res["city"]);
                }

                if (is_null($account->time_prev_reset_request_count)) $account->time_prev_reset_request_count = date('Y-m-d H:i:s');

                $maxCountRequests = intval(StaticModel::where("key", "Max count requests")->first()->value);
                $this->changeUserStatusByRes($res, $account, $maxCountRequests);

                if ($account->count_blocked >= 2) {
                    $block_time = StaticModel::where("key", "Timeout for a blocked account")->first()->value;
                    $account->next_start_time = date('Y-m-d H:i:s', $block_time);
                    $account->save();
                }

                if (array_key_exists("booked", $res) && array_key_exists("message", $res) && !$res['error'])
                    $this->sendMessageBot($res['message']);
            }
        } catch (\Exception $e) {
            $this->unpredictableError($account, $e->getMessage());
        }
    }
}
