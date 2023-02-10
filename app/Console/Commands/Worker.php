<?php

namespace App\Console\Commands;

use App\Models\Account;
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
        /*$seconds = intval($this->argument('seconds'));
        if ($seconds > 0) sleep($seconds);

        Account::whereRaw("DATE_ADD(time_prev_reset_request_count, INTERVAL 2 HOUR) < now()")->update(['count_requests' =>0, 'time_prev_reset_request_count'=>null]);

        $statistic = Statistic::where("id", ">", "-1")->firstOrNew();

        if ($statistic->unblocked_time > date('Y-m-d H:i:s')) {
            return Command::SUCCESS;
        }

        $account = null;
        if ($statistic->count_blocked > 0) {
            $this->suspicion_ban = true;
            if ($statistic->count_blocked >= 10 || $statistic->count_blocked >= Account::where("id", ">", "-1")->count()) {
                Account::where("id", ">", "-1")->update(['next_start_time' => null, 'start_activity' => null, 'finish_activity' => null]);
                $account = Account::inRandomOrder()->first();

            }
        }

        //$account = Account::where("id", "2")->first();

       /* $this->send_message_dev_bot("Test");
        $updates = Telegram::getUpdates();
        dd($updates);
        die;*/

        /*$this->main($account);*/

        $account = (object)['email'=>'tamarunger111@gmail.com', 'password'=>'Aa123456!'];

        $finded_date = $this->action_aisAuth($account, null);
        var_dump($finded_date);

        $a=2;
        $b=3;

        //$this->getDays();
        //$this->getFirstDayFreeTimes();
        //$this->saveDate();

        return Command::SUCCESS;
    }
}
