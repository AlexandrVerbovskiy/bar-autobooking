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

class CheckerBookedDateJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    use TelegramTrait;
    use SearchDateTrait;

    private $account_id = null;
    private $getted_proxy = null;
    private $start_time = null;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($data)
    {
        $this->account_id = $data['account_id'];
        $this->getted_proxy = $data["proxy"] ?? null;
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

        $maxCountRequests = intval(StaticModel::where("key", "Max count requests")->first()->value);

        if ($account->count_requests >= $maxCountRequests) {
            var_dump("Limit requests used. Account id: $account_id");
            return false;
        }

        if ($account->booked) {
            var_dump("Closed because booked. Account id: $account_id");
            return false;
        }

        if ($account->fetching_now) {
            $accounts_to_send = [["id"=>$account->id, "priority"=>$account->priority]];
            //ControllerJob::dispatch(['type' => 'checker', 'data' => ["accounts"=>$accounts_to_send]])->onQueue("controller")->delay(now()->addSecond());
            return false;
        }
        return $account;
    }

    private function mainCheckerBookedDate($account)
    {
        $account->fetching_now = true;
        $account->start_activity = $this->start_time;
        $account->finish_activity = null;
        $account->save();

        $this->setProxy($this->getted_proxy);

        var_dump("main started ", $account->id);

        $res = $this->main($account);

        if (is_array($res) && array_key_exists("cookie", $res) && array_key_exists("link", $res)) {
            $this->saveCookieAndLinkForAccount($account, $res["cookie"], $res["link"]);
        }

        var_dump("Worker. Account id: $account->id. Res: ", $res);

        $account->fetching_now = false;
        $account->finish_activity = date("Y-m-d H:i:s");
        $account->save();

        if ($res["error"]) {
            $this->saveErrorLog($account->id, $account->email, $res["message"], $this->start_time);
        } else {
            $this->saveSuccessLog($account->id, $account->email, $res["new_date"], $res["city"], $this->start_time);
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

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $this->start_time = date("Y-m-d H:i:s", time());
        $account_id = $this->account_id;
        $count_visited = StaticModel::where("key", "Number of visits by paid users")->first()->value;

        $i = 0;
        while ($i < $count_visited) {
            if ($account_id) {
                $server_checked = $this->check_server();
            }

            if (isset($server_checked) && $server_checked) {
                $account = $this->validate_account($account_id);
            }

            try {
                if (isset($account) && $account) {
                    $this->mainCheckerBookedDate($account);
                }
                $this->mainProxyDeactivate();
            } catch (\Exception $e) {
                $this->unpredictableError($account, $e, $this->start_time,"Checker", true);
            }
            $i++;
        }
    }
}
