<?php

namespace App\Jobs;

use App\Models\Account;
use App\Models\Statistic;
use App\Traits\SearchDateTrait;
use DateTime;
use Illuminate\Bus\Queueable;
use Illuminate\Console\Command;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

class SearcherJob implements ShouldQueue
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
        $this->account_id = $data["account_id"] ?? null;
        $this->suspicion_ban = $data["suspicion_ban"] ?? false;
        $this->getted_proxy = $data["proxy"] ?? null;
        $this->bindConstants();
        $this->event_type = "searcher";
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $this->account = Account::where("id", $this->account_id)->first();
        $this->saveErrorLog("Searching process started", $this->getAccountMode($this->account));
        $this->start_time = date("Y-m-d H:i:s", time());
        $this->start_time_micro = $this->getCurrentMicroTime();

        try {
            $proxy = $this->getted_proxy;
            $this->setProxy($proxy);
            $this->base();
        }catch (\Exception $e){
            var_dump($e);
            $this->unpredictableError($e,"Searcher");
        } finally {
            $this->mainProxyDeactivate();
            DB::table('accounts')->where("id", $this->account_id)->update(["fetching_now" => 0]);
        }
    }
}
