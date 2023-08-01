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
        try {
            $microseconds_in_minute = 60000000;
            $microseconds = StaticModel::where("key", "Execution frequency")->first()->value;
            $microseconds = intval($microseconds);
            if ($microseconds < 0 || $microseconds > $microseconds_in_minute) return Command::SUCCESS;

            $count = intval($microseconds_in_minute / $microseconds) - 1;
            $statistic = Statistic::where("id", ">", "-1")->firstOrNew();

            if ($statistic->unblocked_time > date('Y-m-d H:i:s')) return Command::SUCCESS;

            $count_accounts = Account::where("id", ">", "-1")->count();

            if ($statistic->count_blocked >= 10 || $statistic->count_blocked >= $count_accounts) {
                Account::where("id", ">", "-1")->update(['next_start_time' => null]);
                $account = Account::inRandomOrder()->first();
                $this->sendMessageDevBot("Server blocked, selected account $account->email");
                $this->generateControllerTask(["account_id" => $account->id, "account_start_time" => date("Y-m-d H:i:s", time())], "searcher");
            } else {
                for ($i = 0; $i <= $count; $i++) {
                    var_dump($i);
                    if ($i > 0) {
                        $statistic = Statistic::where("id", ">", "-1")->firstOrNew();
                        if ($statistic->count_blocked >= 10 || $statistic->count_blocked >= $count_accounts) return Command::SUCCESS;
                    }

                    $this->generateControllerTask(["account_start_time" => date("Y-m-d H:i:s", time())], "searcher");
                    if ($i != $count) usleep($microseconds);
                }
            }
        } catch (\Exception $e) {
            $this->sendMessageDevBot($e->getMessage() . " " . $e->getLine() . " " . $e->getFile());
        }

        return Command::SUCCESS;
    }
}
