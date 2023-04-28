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
use Illuminate\Support\Arr;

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
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        var_dump("First try: ", date('Y-m-d H:i:s'));
        //$this->selected_proxy = Arr::random($this->proxy);
        $this->selected_proxy = $this->proxy[1];
        $this->base($this->account_id);
    }
}
