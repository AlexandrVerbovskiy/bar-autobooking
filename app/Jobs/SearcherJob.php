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
    private $getted_proxy = null;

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
        var_dump("Proxy started: $this->selected_proxy");
        $this->setProxy($this->getted_proxy);
        $this->base($this->account_id);
        var_dump("Proxy ended: $this->selected_proxy");
    }
}
