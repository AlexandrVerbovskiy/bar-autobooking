<?php

namespace App\Console\Commands;

use App\Models\Account;
use App\Models\StaticModel;
use App\Models\Statistic;
use Illuminate\Console\Command;
use Telegram\Bot\Laravel\Facades\Telegram;

class Worker extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:worker {seconds=0}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    use FindDateTrait;

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $seconds = intval($this->argument('seconds'));
        if ($seconds > 0) sleep($seconds);

        $blocked_time = StaticModel::where("key", "Timeout for a blocked account")->first()->value;
        Account::whereRaw("DATE_ADD(next_start_time, INTERVAL $blocked_time HOUR) < now()")->update(['count_blocked' => 0, 'next_start_time'=>null]);
        Account::whereRaw("DATE_ADD(time_prev_reset_request_count, INTERVAL 2 HOUR) < now()")->update(['count_requests' =>0, 'time_prev_reset_request_count'=>null]);
        $statistic = Statistic::where("id", ">", "-1")->firstOrNew();

        if ($statistic->unblocked_time > date('Y-m-d H:i:s'))
            return Command::SUCCESS;

        $account = null;
        if ($statistic->count_blocked > 0) {
            $this->suspicion_ban = true;
            if ($statistic->count_blocked >= 10 || $statistic->count_blocked >= Account::where("id", ">", "-1")->count()) {
                Account::where("id", ">", "-1")->update(['next_start_time' => null]);
                $account = Account::inRandomOrder()->first();
            }
        }

        //$account = Account::where("id", "5")->first();

        /* $this->send_message_dev_bot("Test");
         $updates = Telegram::getUpdates();
         dd($updates);
         die;*/

        $this->base($account);

        return Command::SUCCESS;
    }
}
