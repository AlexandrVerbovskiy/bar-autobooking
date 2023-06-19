<?php

namespace App\Console\Commands;

use App\Jobs\CheckerBookedDateJob;
use App\Jobs\ControllerJob;
use App\Jobs\SearcherJob;
use App\Models\Account;
use App\Models\StaticModel;
use App\Models\Statistic;
use App\Traits\HelperTrait;
use App\Traits\TelegramTrait;
use Illuminate\Console\Command;
use Carbon\Carbon;

class Searcher extends Command
{
    use HelperTrait;
    use TelegramTrait;
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:searcher';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        //$start_time = microtime(true);

        try {
            $seconds = StaticModel::where("key", "Execution frequency")->first()->value;
            $seconds = intval($seconds);
            if ($seconds < 0 || $seconds > 60) return Command::SUCCESS;
            $count = intval(60 / $seconds) - 1;
            Account::whereRaw("(next_start_time is null or next_start_time < now()) AND count_blocked>1")->update(['count_blocked' => 0, 'next_start_time' => null]);
            Account::whereRaw("DATE_ADD(time_prev_reset_request_count, INTERVAL 1 HOUR) < now()")->update(['count_requests' => 0, 'time_prev_reset_request_count' => null]);
            $statistic = Statistic::where("id", ">", "-1")->firstOrNew();

            if ($statistic->unblocked_time < date('Y-m-d H:i:s')) {
                $suspicion_ban = false;
                if ($statistic->count_blocked > 0) $suspicion_ban = true;

                if ($statistic->count_blocked >= 10 || $statistic->count_blocked >= Account::where("id", ">", "-1")->count()) {
                    Account::where("id", ">", "-1")->update(['next_start_time' => null]);
                    $account = Account::inRandomOrder()->first();
                    $this->sendMessageDevBot(json_encode($account));
                    $this->sendMessageDevBot("Server blocked, selected account $account->email");
                    $this->generateControllerTask( ["account_id" => $account->id, "suspicion_ban" => $suspicion_ban], "searcher");
                } else {
                    for ($i = 0; $i < $count; $i++) {
                        $this->generateControllerTask( ["suspicion_ban" => $suspicion_ban], "searcher");
                        sleep($seconds);
                        //$sleep_time = $seconds * 1000000 - (microtime(true) - $start_time);
                        //usleep($sleep_time);
                        //$start_time = microtime(true);
                    }
                    $this->generateControllerTask( ["suspicion_ban" => $suspicion_ban], "searcher");
                }
            }
        } catch (\Exception $e) {
            $this->sendMessageDevBot($e->getMessage()." ".$e->getLine()." ".$e->getFile());
        }

        return Command::SUCCESS;
    }
}
