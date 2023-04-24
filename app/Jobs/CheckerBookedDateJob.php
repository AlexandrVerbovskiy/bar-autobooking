<?php

namespace App\Jobs;

use App\Models\Account;
use App\Models\StaticModel;
use App\Models\Statistic;
use App\Traits\NewFindDateTrait;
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
    use NewFindDateTrait;

    private $account_id = null;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($account_id)
    {
        $this->account_id = $account_id;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $account_id = $this->account_id;
        if (!$this->account_id) return;

        $statistic = Statistic::where("id", ">", "-1")->firstOrNew();
        if ($statistic->unblocked_time > date('Y-m-d H:i:s')) return;

        $account = Account::where("id", $account_id)->first();
        if (!$account || $account->paid_type != "paid" || $account->next_start_time > date('Y-m-d H:i:s')) return;

        if ($account->fetching_now) {
            CheckerBookedDateJob::dispatch(["account_id"=>$account_id])->onQueue("worker");
            return;
        }

        $account->fetching_now = true;
        $account->save();

        $res = $this->main($account);

        if (is_null($account->time_prev_reset_request_count)) $account->time_prev_reset_request_count = date('Y-m-d H:i:s');

        $maxCountRequests = intval(StaticModel::where("key", "Max count requests")->first()->value);
        $this->changeUserStatusByRes($res, $account, $maxCountRequests);

        if ($account->count_blocked >= 2) {
            $block_time = StaticModel::where("key", "Timeout for a blocked account")->first()->value;
            $account->next_start_time = date('Y-m-d H:i:s', $block_time);
            $account->save();
        }

        if (array_key_exists("booked", $res)) {
            if (array_key_exists("message", $res) && !$res['error']) $this->sendMessageBot($res['message']);
        }

        $account->fetching_now = false;
        $account->save();
    }
}
