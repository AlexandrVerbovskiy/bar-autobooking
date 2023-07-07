<?php

namespace App\Jobs;

use App\Traits\SearchDateTrait;
use App\Traits\TelegramTrait;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

class TestJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    use SearchDateTrait;

    private $getted_proxy = null;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($data)
    {
        $this->getted_proxy = $data["proxy"] ?? null;
        $this->bindConstants();
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        try {
            $proxy = $this->getted_proxy;
            $this->setProxy($proxy);
            $res = $this->signInFormInfo();

            if($res) var_dump($res["token"]);
            else var_dump("Breaked");
        }catch (\Exception $e){
            $this->sendMessageDevBot("Unknown: Queue Test" . $e->getMessage());
        } finally {
            $this->mainProxyDeactivate();
        }
    }
}
