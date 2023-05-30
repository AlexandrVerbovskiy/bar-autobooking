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
use Illuminate\Support\Facades\Storage;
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

    private function CookieValidate($cookie){
        $cookie = $cookie->getCookieByName("_yatri_session");
        $cookie_name = $cookie->getName();
        $cookie_value = $cookie->getValue();

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $this->site_link. '/en-il/niv/account');
        curl_setopt($ch, CURLOPT_PROXY, '141.226.240.155');
        curl_setopt($ch, CURLOPT_PROXYPORT, 50100);
        curl_setopt($ch, CURLOPT_PROXYUSERPWD, 'hamberbar:5ugrAANEoZ');
        curl_setopt($ch, CURLOPT_USERAGENT, $this->userAgent);
        curl_setopt($ch, CURLOPT_COOKIE, $cookie_name . '=' . $cookie_value);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_ENCODING, '');
        curl_setopt($ch, CURLOPT_MAXREDIRS, 10);
        curl_setopt($ch, CURLOPT_TIMEOUT, 0);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_1_1);
        $response = curl_exec($ch);
        Storage::put("_ERROR_1.html", $response);
        curl_close($ch);
    }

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
                $this->selected_proxy = ['auth'=>'hamberbar:5ugrAANEoZ', 'ip'=>'141.226.240.155:50100'];
                $account = Account::where("id", $account_id)->first();
                try {
                    $start = microtime(true);
                    $res = $this->main($account);
                    $end = microtime(true);
                    $executionTime = $end - $start;
                    var_dump("main 1: $executionTime");
                    $account["cookie"] = $this->convertCookieToJson($res["cookie"]);
                    $account["start_point_link"] = $res["link"];
                } catch (\Exception $e) {
                    var_dump($e);
                }

                try {
                    $start = microtime(true);
                    $res = $this->main($account);
                    $end = microtime(true);
                    $executionTime = $end - $start;
                    var_dump("main 2: $executionTime");
                    $cookies = $res["cookie"];
                } catch (\Exception $e) {
                    var_dump($e);
                }

                try {
                    $start = microtime(true);
                    $this->CookieValidate($cookies);
                    $end = microtime(true);
                    $executionTime = $end - $start;
                    var_dump("main 3: $executionTime");
                } catch (\Exception $e) {
                    var_dump($e);
                }

                break;
            case 9:
                $this->selected_proxy = ['auth'=>'hamberbar:5ugrAANEoZ', 'ip'=>'141.226.240.155:50100'];
                $res = $this->curlGet($this->site_link);
                Storage::put("9.html", $res['body']);
                var_dump($res['body']);
                break;
            case 10:
                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, $this->site_link);
                curl_setopt($ch, CURLOPT_PROXY, '141.226.240.155');
                curl_setopt($ch, CURLOPT_PROXYPORT, 50100);
                curl_setopt($ch, CURLOPT_PROXYUSERPWD, 'hamberbar:5ugrAANEoZ');
                curl_setopt($ch, CURLOPT_USERAGENT, $this->userAgent);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_ENCODING, '');
                curl_setopt($ch, CURLOPT_MAXREDIRS, 10);
                curl_setopt($ch, CURLOPT_TIMEOUT, 0);
                curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
                curl_setopt($ch, CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_1_1);
                $response = curl_exec($ch);
                Storage::put("10.html", $response);
                curl_close($ch);
                break;
            default:
                var_dump("what do you want");
                break;
        }
        //test
        return Command::SUCCESS;
    }
}
