<?php

namespace App\Jobs;

use App\Models\Account;
use App\Models\ControllerTask;
use App\Models\GlobalValue;
use App\Models\Proxy;
use App\Traits\HelperTrait;
use App\Traits\SearchDateTrait;
use App\Traits\TelegramTrait;
use Carbon\Carbon;
use DateTime;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

class UpdatePaidCookiesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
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
        $this->account_id = $data["account_id"];
        $this->getted_proxy = $data["proxy"] ?? null;
        $this->bindConstants();
        $this->event_type = "paid-update";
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
        $account = Account::where("id", $this->account_id)->first();
        $this->account = $account;
        $this->saveErrorLog("Update paid cookies process started", $this->getAccountMode($account));

        try {
            $proxy = $this->getted_proxy;
            $this->setProxy($proxy);

            if (!$account) throw new \Exception("Account wasn't find");

            $this->setActiveAccount($account);

            if (($account->turbo_mode_requests_done + 1) >= ($account->turbo_mode_duration_hours * 3 + 1)) {
                $time = strtotime($this->start_time . ' ' . "+$account->normal_mode_duration_hours hour");
                $account->next_reset_mode_time = date('Y-m-d H:i:s', $time);
                $account->normal_mode = true;
            } else {
                $time = strtotime($this->start_time . ' ' . "+20 minute");
            }

            $account->turbo_mode_requests_done++;
            $account->next_update_cookies_start = date('Y-m-d H:i:s', $time);
            $account->turbo_mode_requests_per_hours_done++;
            $account->save();

            if (!$account->saved_login_details) {
                $this->base();
            } else {
                $res = $this->updateCookiesForPaid();
                $this->logByRes($res);
                $this->sendMessageByRes($res);

                if (count(array_keys($res)) < 1) throw new \Exception("Unknown error");
                if (array_key_exists("action_type", $res) && $res["action_type"] == "blocked") {
                    $account->count_blocked++;

                    if ($account->count_blocked >= 2) {
                        $time = strtotime($this->start_time . ' ' . "+$this->block_time hour");
                        //$account->next_start_time = date('Y-m-d H:i:s', $time);
                        $account->finish_activity = date('Y-m-d H:i:s');
                        $account->next_update_cookies_start = date('Y-m-d H:i:s', $time);
                        //$account->next_reset_mode_time = null;
                        //$account->normal_mode = false;
                        $account->turbo_mode_requests_done = 0;
                        $this->sendMessageDevBot("UpdatePaidCookies. $account->email was banned. Next start time: ". date('Y-m-d H:i:s', $time));
                    }

                    $account->save();
                }
            }
        } catch (\Exception $e) {
            var_dump($e);
            $this->unpredictableError($e, "Turbo");
        } finally {
            var_dump("this");
            $this->mainProxyDeactivate();
            DB::table('accounts')->where("id", $this->account_id)->update(["fetching_now" => 0]);
        }
    }
}
