<?php

namespace App\Jobs;

use App\Models\Account;
use App\Models\ControllerTask;
use App\Models\GlobalValue;
use App\Models\Proxy;
use App\Traits\HelperTrait;
use App\Traits\TelegramTrait;
use DateTime;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ControllerJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    use HelperTrait;
    use TelegramTrait;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct()
    {

    }

    private function onSearcherControlling($data)
    {
        $account_start_time = array_key_exists("account_start_time", $data) ? $data["account_start_time"] : date("Y-m-d H:i:s", time());

        $data["account_id"] = array_key_exists("account_id", $data) ? $data["account_id"] : null;
        $account = $this->onSelectAccount($data["account_id"], $account_start_time);

        if (!$account) return false;

        $data["account_id"] = $account->id;
        SearcherJob::dispatch($data)->onQueue("searcher");
        return true;
    }

    private function onCheckerControlling($data)
    {
        $accounts = $data["accounts"];

        if (count($accounts) < 1) return false;
        $most_priority_account_short = $accounts[0];

        foreach ($accounts as $account) {
            if (!is_null($account["priority"]) && $most_priority_account_short["priority"] > $account["priority"]) $most_priority_account_short = $account;
        }

        $most_priority_account = Account::where("id", $most_priority_account_short["id"])->first();

        if ($most_priority_account->fetching_now) {
            $this->generateControllerTask(["accounts" => $accounts, "usleep" => 100000], "checker");
            return false;
        }

        if(!$most_priority_account->booked) {
            $most_priority_account->fetching_now = true;
            $most_priority_account->save();
            
            var_dump("Checker: Account: ".$most_priority_account_short["id"]." Priority: ".$most_priority_account_short['priority']);
            CheckerBookedDateJob::dispatch(["account_id" => $most_priority_account_short["id"], "proxy" => $data['proxy']])->onQueue("checker");
        }

        $accounts_to_send = [];
        foreach ($accounts as $account) {
            if ($account["id"] != $most_priority_account_short["id"]) $accounts_to_send[] = $account;
        }

        if (count($accounts_to_send) > 0) $this->generateControllerTask(["accounts" => $accounts_to_send, "usleep" => 100000], "checker");
        return true;
    }

    private function onUpdatePaidCookiesControlling($data)
    {
        if (!array_key_exists("account_id", $data)) return false;
        $account = Account::where("id", $data["account_id"])->first();
        if(!$account->booked) return false;
        if ($account->fetching_now) {
            $this->generateControllerTask(["account_id" => $data["account_id"], "usleep" => 100000], "update-paid-cookies");
            return false;
        }

        $account->fetching_now = true;
        $account->save();

        UpdatePaidCookiesJob::dispatch($data)->onQueue("update-paid-cookies");
        return true;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        try {
            $task = ControllerTask::orderByRaw("CASE WHEN type = 'checker' THEN 0 WHEN type = 'update-paid-cookies' THEN 1 ELSE 2 END")->orderBy("id")->first();

            if (!$task) return;

            $data = json_decode($task->data, true);
            $type = $task->type;

            $proxy = Proxy::where("active", false)
                ->where("hidden", false)
                ->first();
            //->whereRaw('updated_at < DATE_SUB(NOW(), INTERVAL 2 SECOND)')

            $need_restart = false;
            if (!$proxy) {
                $is_server_ip_in_use = GlobalValue::where("key", "is_server_ip_in_use")->first();
                if ($is_server_ip_in_use->value == "true") $need_restart = true;
            }

            if ($need_restart) {
                $this->controllerJobDispatch(now()->addSecond());
            } else {
                $task->delete();
                $data['proxy'] = $proxy ?? null;

                $res = false;
                if ($type == "searcher") {
                    $res = $this->onSearcherControlling($data);
                } else if ($type == "checker") {
                    $res = $this->onCheckerControlling($data);
                } else if ($type == "update-paid-cookies") {
                    $res = $this->onUpdatePaidCookiesControlling($data);
                }

                if ($res) {
                    var_dump("Setted");
                    if ($proxy) {
                        $this->setActiveProxy($proxy);
                    } else {
                        $this->setActiveServerIp();
                    }
                }
            }
        } catch (\Exception $e) {
            var_dump($e);
        }
    }
}
