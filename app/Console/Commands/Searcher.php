<?php

namespace App\Console\Commands;

use App\Jobs\CheckerBookedDateJob;
use App\Jobs\ControllerJob;
use App\Jobs\SearcherJob;
use App\Models\Account;
use App\Models\StaticModel;
use App\Models\Statistic;
use Illuminate\Console\Command;

class Searcher extends Command
{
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
                    ControllerJob::dispatch(['type' => 'searcher', 'data' => ["account_id" => $account->id, "suspicion_ban" => $suspicion_ban]])->onQueue("controller");
                } else {
                    for ($i = 0; $i < $count; $i++) {
                        ControllerJob::dispatch(['type' => 'searcher', 'data' => ["suspicion_ban" => $suspicion_ban]])->onQueue("controller");
                        sleep($seconds);
                    }
                    ControllerJob::dispatch(['type' => 'searcher', 'data' => ["suspicion_ban" => $suspicion_ban]])->onQueue("controller");
                }
            }
        } catch (\Exception $e) {
            $this->sendMessageDevBot($e->getMessage());
        }

        return Command::SUCCESS;
    }
}
