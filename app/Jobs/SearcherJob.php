<?php

namespace App\Jobs;

use App\Models\Account;
use App\Models\Statistic;
use App\Traits\SearchDateTrait;
use Illuminate\Bus\Queueable;
use Illuminate\Console\Command;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SearcherJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    use SearchDateTrait;

    private $account_id = null;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($data)
    {
        $this->account_id = $data["account_id"] ?? null;
        $this->suspicion_ban = $data["suspicion_ban"] ?? false;
        $this->getted_proxy = $data["proxy"] ?? null;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $this->setProxy($this->getted_proxy);
        $this->base($this->account_id);

        if($this->getted_proxy) {
            $this->setDectiveProxyById($this->getted_proxy->id);
        }else{
            $this->setDectiveServerIp();
        }
    }
}
