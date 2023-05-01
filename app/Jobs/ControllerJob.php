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
                if ($is_server_ip_in_use->value == "false") $need_restart = true;
            }

            if ($need_restart) {
                ControllerJob::dispatch(["data" => $this->data, "type" => $this->type])
                    ->onQueue("controller")
                    ->delay(now()->addSecond());
            } else {
                if ($proxy) {
                    $this->data['proxy'] = $proxy;
                    $this->setActiveProxy($proxy);
                } else {
                    $this->setActiveServerIp();
                }

                if ($this->type == "searcher") {
                    SearcherJob::dispatch($this->data)->onQueue("searcher");
                } else if ($this->type == "checker") {
                    CheckerBookedDateJob::dispatch($this->data)->onQueue("checker");
                }
            }
        }catch (\Exception $e){
            var_dump($e);
        }
    }
}
