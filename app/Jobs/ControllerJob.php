<?php

namespace App\Jobs;

use App\Jobs\TestJob;
use App\Models\Account;
use App\Models\ControllerTask;
use App\Models\GlobalValue;
use App\Models\Proxy;
use App\Traits\HelperTrait;
use App\Traits\TelegramTrait;
use Carbon\Carbon;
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
        $data["account_id"] = array_key_exists("account_id", $data) ? $data["account_id"] : null;
        $account_start_time = array_key_exists("account_start_time", $data) ? $data["account_start_time"] : date("Y-m-d H:i:s", time());
        $account = $this->onSelectAccount($data["account_id"], $account_start_time);
        if ($account === false) return false;

        if (is_null($account)) {
            $count_blocked = Account::whereNot("paid_type", "paid")->where("count_blocked", ">=", "2")->count();
            $this->withoutAccountsError("The task did not start because no account was found for this operation. Number of blocked unpaid accounts $count_blocked");
            return false;
        }

        $data["account_id"] = $account->id;
        SearcherJob::dispatch($data)->onQueue("searcher");
        return true;
    }

    private function onCheckerControlling($data)
    {
        $accounts = $data["accounts"];
        $triggered_date = $data["triggered_date"];
        $triggered_account_id = $data["triggered_id"];
        $start_date = $data["start_date"];
        $time_available_date_changed = $data["time_available_date_changed"];
        $sended_account_to_checking = true;

        if (count($accounts) < 1) {
            $this->withoutAccountsError("Controller. Checker. No accounts so operation skipped");
            return false;
        }

        $most_priority_account_short = $accounts[0];

        $accounts_ids = [];
        foreach ($accounts as $account) {
            if (!is_null($account["priority"]) && $most_priority_account_short["priority"] > $account["priority"]) $most_priority_account_short = $account;
            $accounts_ids[] = $account["id"];
        }

        $accounts_ids = implode(", ", $accounts_ids);
        $most_priority_account = Account::where("id", $most_priority_account_short["id"])->first();

        if ($most_priority_account->fetching_now) {
            $this->generateControllerTask([
                "accounts" => $accounts,
                "time_available_date_changed" => $time_available_date_changed,
                "triggered_date" => $triggered_date,
                "triggered_id" => $triggered_account_id,
                "start_date" => $start_date
            ], "checker", 100000);

            $error_message = "Account $most_priority_account->email wasn't started checking because the account is being processed at time. So he was sent for re-entry with accounts $accounts_ids";
            $this->saveNowStartedError($error_message, $this->getAccountMode($most_priority_account), $most_priority_account);
            return false;
        }

        /*$can_check_by_available_date = false;
        if (is_null($most_priority_account->time_available_date_changed_checking)) {
            $can_check_by_available_date = true;
        } else {
            $carb_account_time_available_date_changed_checking = Carbon::parse($most_priority_account->time_available_date_changed_checking);
            $carb_account_time_available_date_changed_checking->addMinute();
            $carb_time_available_date_changed = Carbon::parse($time_available_date_changed);
            $can_check_by_available_date = $carb_account_time_available_date_changed_checking <= $carb_time_available_date_changed;
        }*/
        $can_check_by_available_date = true;

        if (!$most_priority_account->booked) {
            if (!$can_check_by_available_date) {
                $sended_account_to_checking = false;
                $error_message = "Account $most_priority_account->email wasn't started checking because the target date ($triggered_date) was finded repeatedly at previous time at $most_priority_account->time_available_date_changed_checking and triggered on it as $time_available_date_changed";
                $this->saveNowStartedError($error_message, $this->getAccountMode($most_priority_account), $most_priority_account);
            } else {
                $this->setActiveAccount($most_priority_account);
                CheckerBookedDateJob::dispatch([
                    "account_id" => $most_priority_account_short["id"],
                    "time_available_date_changed" => $time_available_date_changed,
                    "triggered_date" => $triggered_date,
                    "triggered_id" => $triggered_account_id,
                    "start_date" => $start_date,
                    "proxy" => $data['proxy']
                ])->onQueue("checker");

                var_dump("Checker: Account: " . $most_priority_account_short["id"] . " Priority: " . $most_priority_account_short['priority']);
            }
        }

        $accounts_to_send = [];
        foreach ($accounts as $account) {
            if ($account["id"] != $most_priority_account_short["id"]) $accounts_to_send[] = $account;
        }

        if (count($accounts_to_send) > 0) $this->generateControllerTask([
            "accounts" => $accounts_to_send,
            "time_available_date_changed" => $time_available_date_changed,
            "start_date" => $start_date,
            "triggered_id" => $triggered_account_id,
            "triggered_date" => $triggered_date
        ], "checker", 100000);

        return $sended_account_to_checking;
    }

    private function onUpdatePaidCookiesControlling($data)
    {
        if (!array_key_exists("account_id", $data)) return false;
        $account = Account::where("id", $data["account_id"])->first();

        if ($account->booked) {
            $this->saveNowStartedError("Account $account->email wasn't started turbo because it was booked before", $this->getAccountMode($account), $account);
            return false;
        }

        if ($account->fetching_now) {
            $error_message = "Account $account->email wasn't started turbo because the account is being processed at time. So he was sent for re-entry";
            $this->generateControllerTask(["account_id" => $data["account_id"]], "update-paid-cookies", 100000);
            $this->saveNowStartedError($error_message, "turbo", $account);
            return false;
        }

        $account->fetching_now = true;
        $account->save();

        UpdatePaidCookiesJob::dispatch($data)->onQueue("update-paid-cookies");
        return true;
    }

    private function onTestControlling($data, $queue)
    {
        TestJob::dispatch($data)->onQueue($queue);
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
            $task_priority1 = ControllerTask::where("type", "update-paid-cookies");
            $task = ControllerTask::where("type", "checker")->union($task_priority1)->inRandomOrder()->first();
            if (!$task) $task = ControllerTask::first();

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
                $this->withoutAccountsError("All proxy and server data were used, so the task '$type' was redirected to reuse after one second");
            } else {
                try {
                    $task->delete();
                    $data['proxy'] = $proxy ?? null;

                    $res = false;
                    if ($type == "searcher") {
                        $res = $this->onSearcherControlling($data);
                    } else if ($type == "checker") {
                        $res = $this->onCheckerControlling($data);
                    } else if ($type == "update-paid-cookies") {
                        $res = $this->onUpdatePaidCookiesControlling($data);
                    } else if ($type === "test1") {
                        $microseconds = microtime(true);
                        $datetime = DateTime::createFromFormat('U.u', $microseconds);
                        $current_time_with_microseconds = $datetime->format('Y-m-d H:i:s.u');
                        var_dump($current_time_with_microseconds);
                    }
                } catch (\Exception $e) {
                    var_dump($e->getMessage());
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
