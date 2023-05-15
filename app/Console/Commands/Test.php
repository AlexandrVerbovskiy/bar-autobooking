<?php

namespace App\Console\Commands;

use App\Jobs\CheckerBookedDateJob;
use App\Jobs\SearcherJob;
use App\Jobs\ControllerJob;
use App\Models\Account;
use App\Models\Proxy;
use App\Models\StaticModel;
use App\Traits\SearchDateTrait;
use GuzzleHttp\Client;
use GuzzleHttp\Cookie\CookieJar;
use Illuminate\Console\Command;
use Symfony\Component\DomCrawler\Crawler;

class Test extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:test {number=7} {id=0}';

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
        $account_id = $this->argument('id');
        $number = $this->argument('number');
        switch ($number) {
            case 1:
                $proxy = Proxy::where("active", false)->where("hidden", false)->first();
                $this->setProxy($proxy);
                $this->base($account_id);
                break;
            case 2:
                ControllerJob::dispatch(["type"=>"searcher", "data"=>["account_id"=>$account_id]])->onQueue("controller");
                break;
            case 3:
                $proxy = Proxy::where("active", false)->where("hidden", false)->first();
                $this->setProxy($proxy);
                $account = Account::where("id", $account_id)->first();

                $account->fetching_now = true;
                $account->save();

                $res = $this->main($account);

                $account->fetching_now = false;
                $account->save();

                var_dump($account->fetching_now);

                if (array_key_exists("booked", $res) && array_key_exists("message", $res) && !$res['error'])
                    $this->sendMessageBot($res['message']);
                break;
            case 4:
                ControllerJob::dispatch(["type"=>"checker", "data"=>["accounts" => [["id"=>$account_id, "priority"=>null]]]])->onQueue("controller");
                break;
            case 5:
                $this->bookFirstPayedUserWithDateBefore("2022-05-10", 10);
                break;
            case 6:
                var_dump($this->differenceTime());
                break;
            default:
                var_dump("what do you want");
                break;
        }
        //test
        return Command::SUCCESS;
    }
}
