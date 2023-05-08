<?php

namespace App\Jobs;

use App\Models\GlobalValue;
use App\Models\Proxy;
use App\Traits\HelperTrait;
use App\Traits\TelegramTrait;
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

    private $data = null;
    private $type = null;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($data)
    {
        $this->data = $data['data'];
        $this->type = $data['type'];
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        try {
            $proxy = Proxy::where("active", false)->where("hidden", false)->first();
            $need_restart = false;

            if (!$proxy) {
                $is_server_ip_in_use = GlobalValue::where("key", "is_server_ip_in_use")->first();
                if ($is_server_ip_in_use->value == "true") $need_restart = true;
            }

            if ($need_restart) {
                var_dump("need_restart");
                ControllerJob::dispatch(["data" => $this->data, "type" => $this->type])
                    ->onQueue("controller")
                    ->delay(now()->addSecond());
            } else {
                if ($proxy) {
                    $this->data['proxy'] = $proxy;
                    $this->setActiveProxy($proxy);
                } else {
                    $this->data['proxy'] = null;
                    $this->setActiveServerIp();
                }
                if ($this->type == "searcher") {
                    SearcherJob::dispatch($this->data)->onQueue("searcher");
                } else if ($this->type == "checker") {
                    $accounts = $this->data["accounts"];
                    if (count($accounts) > 0) {
                        $most_priority_account = $accounts[0];

                        foreach ($accounts as $account) {
                            if (!is_null($account["priority"]) && $most_priority_account["priority"] > $account["priority"]) $most_priority_account = $account;
                        }

                        CheckerBookedDateJob::dispatch(["account_id"=>$most_priority_account["id"], "proxy"=>$this->data['proxy']])->onQueue("checker");
                        $priority = $most_priority_account['priority'];
                        $id = $most_priority_account["id"];
                        var_dump("Checker: Account: $id Priority: $priority");
                        $accounts_to_send = [];

                        foreach ($accounts as $account) {
                            if ($account["id"] != $most_priority_account["id"]) $accounts_to_send[] = $account;
                        }

                        if (count($accounts_to_send) > 0) ControllerJob::dispatch(["type" => "checker", "data" =>["accounts"=>$accounts_to_send]])->onQueue("controller");
                    }
                }
            }
        }catch (\Exception $e){
            var_dump($e);
        }
    }
}
