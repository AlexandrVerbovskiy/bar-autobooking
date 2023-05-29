<?php

namespace App\Console\Commands;

use App\Jobs\CheckerBookedDateJob;
use App\Jobs\SearcherJob;
use App\Jobs\ControllerJob;
use App\Jobs\TestJob;
use App\Models\Account;
use App\Models\Proxy;
use App\Models\StaticModel;
use App\Traits\SearchDateTrait;
use DateTime;
use GuzzleHttp\Client;
use GuzzleHttp\Cookie\CookieJar;
use Illuminate\Console\Command;
use Symfony\Component\DomCrawler\Crawler;
use GuzzleHttp\Cookie\SetCookie;

class Test extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:test {number=7} {id=0}';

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
        $this->start_time = date("Y-m-d H:i:s", time());
        $account_id = $this->argument('id');
        $number = $this->argument('number');
        switch ($number) {
            case 1:
                $proxy = Proxy::where("active", false)->where("hidden", false)->first();
                $this->setProxy($proxy);
                $this->base($account_id);
                break;
            case 2:
                $this->generateControllerTask(["account_id" => $account_id], "searcher");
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

                var_dump($res);

                if (is_array($res) && array_key_exists("cookie", $res) && array_key_exists("link", $res)) {
                    $this->saveCookieAndLinkForAccount($account, $res["cookie"], $res["link"]);
                }

                if (array_key_exists("booked", $res) && array_key_exists("message", $res) && !$res['error'])
                    $this->sendMessageBot($res['message']);
                break;
            case 4:
                $this->generateControllerTask(["accounts" => [["id" => $account_id, "priority" => null]]], "checker");
                break;
            case 5:
                $this->bookFirstPayedUserWithDateBefore("2022-05-10", 10);
                break;
            case 6:
                $time_start = new DateTime();
                $proxy = Proxy::where("active", false)->where("hidden", false)->first();
                //$this->setProxy($proxy);
                $account = Account::where("id", $account_id)->first();
                $res = $this->main($account);
                var_dump($res);
                if (!array_key_exists("cookie", $res)) return;

                if (is_array($res) && array_key_exists("cookie", $res) && array_key_exists("link", $res)) {
                    $this->saveCookieAndLinkForAccount($account, $res["cookie"], $res["link"]);
                }

                $time_end = new DateTime();
                $executionTime = $time_end->diff($time_start)->format("%s"); // Отримання різниці у секундах
                var_dump($executionTime);
                break;
            case 7:

                break;
            case 8:
                for ($i = 0; $i < 10; $i++) {
                    try {
                        $start = microtime(true);
                        $account = Account::where("id", $account_id)->first();
                        $res = $this->main($account);
                        $end = microtime(true);
                        $executionTime = $end - $start;
                        var_dump("main 1: $executionTime");

                        $account["cookie"] = $this->convertCookieToJson($res["cookie"]);
                        $account["start_point_link"] = $res["link"];

                        $start = microtime(true);
                        $res = $this->main($account);
                        $end = microtime(true);
                        $executionTime = $end - $start;
                        var_dump("main 2: $executionTime");
                    } catch (\Exception $e) {
                        var_dump($e);
                    }
                }
                break;
            default:
                var_dump("what do you want");
                break;
        }
        //test
        return Command::SUCCESS;
    }
}
