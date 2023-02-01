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
        $seconds = intval($this->argument('seconds'));
        if ($seconds > 0) sleep($seconds);

        $statistic = Statistic::where("id", ">", "-1")->firstOrNew();

        if ($statistic->unblocked_time > date('Y-m-d H:i:s')) {
            return Command::SUCCESS;
        }

        $account = null;
        if ($statistic->count_blocked > 0) {
            $this->suspicion_ban = true;
            if($statistic->count_blocked > 10){
                Account::where("id", ">", "-1")->update(['start_activity' => null, 'finish_activity' => null]);
                $account = Account::inRandomOrder()->first();
            }
        }

        //$account = Account::where("id", "3")->first();
        /*$account=["email"=>"michalmalka2@gmail.com", "password"=>"040763724", "date"=>"2024-02-02"];
        $account = (object)$account;
        $i = 0;
        //while(true){
            $this->action_aisAuth($account);
            $i++;
            var_dump($i);
            //sleep(15);
        //}
        //$this->action_aisAuth($account);*/

        /*$i = 0;
        $accounts = Account::all();
        while (true) {
            foreach ($accounts as $account) {
                $account->fetching_now = true;
                $account->active_now = true;
                $account->start_activity = date("Y-m-d H:i:s");
                $account->finish_activity = date('Y-m-d H:i:s', strtotime("+10 minutes"));
                $account->save();
                $this->action_aisAuth($account);
                $account->fetching_now = false;
                $account->active_now = false;
                $account->save();
                $i++;
                var_dump($i);
            }
        }*/

        //$updates = Telegram::getUpdates();
        //dd($updates);

        $this->main($account);
        return Command::SUCCESS;
    }
}
