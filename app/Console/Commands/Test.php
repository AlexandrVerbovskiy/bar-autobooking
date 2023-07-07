<?php

namespace App\Console\Commands;


use App\Jobs\Test1Job;
use App\Models\Account;
use App\Models\Proxy;
use App\Traits\SearchDateTrait;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class Test extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:test {number=1} {id=0} {proxy_id=null}';

    private $start_time = null;

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    use SearchDateTrait;

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $this->bindConstants();
        $this->start_time = date("Y-m-d H:i:s", time());
        $account_id = $this->argument('id');
        $number = $this->argument('number');
        switch ($number) {
            case 1:
                $proxy = Proxy::where("active", false)->where("hidden", false)->first();
                $this->setProxy($proxy);
                try {
                    $this->account = Account::where("id", $account_id)->first();
                    $res = $this->base();
                    var_dump($res);
                } catch (\Exception $e) {
                    var_dump($e);
                } finally {
                    $this->mainProxyDeactivate();
                    DB::table('accounts')->where("id", $account_id)->update(["fetching_now" => 0]);
                }
                break;
            case 2:
                $this->generateControllerTask(["account_id" => $account_id, "account_start_time" => date("Y-m-d H:i:s", time())], "searcher");
                break;
            case 3:
                $this->generateControllerTask(["accounts" => [["id" => $account_id, "priority" => null]], "triggered_date" => "2022-12-11"], "checker");
                break;
            case 4:
                $this->bookFirstPayedUserWithDateBefore("2022-12-10");
                break;
            case 5:
                for ($i = 0; $i < 300; $i++) {
                    for ($j = 0; $j < 15; $j++) {
                        $this->generateControllerTask([], "test1");
                    }

                    for ($j = 0; $j < 15; $j++) {
                        $this->generateControllerTask([], "test2");
                    }

                    for ($j = 0; $j < 1; $j++) {
                        $this->generateControllerTask([], "test3");
                    }

                    for ($j = 0; $j < 3; $j++) {
                        $this->generateControllerTask([], "test4");
                    }
                }
                break;
            default:
                var_dump("what do you want");
                break;
        }
        return Command::SUCCESS;
    }
}
