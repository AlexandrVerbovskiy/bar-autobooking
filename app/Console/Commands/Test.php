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
use Symfony\Component\Process\Process;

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

    private function CookieValidate($cookie)
    {
        $cookie = $cookie->getCookieByName("_yatri_session");
        $cookie_name = $cookie->getName();
        $cookie_value = $cookie->getValue();

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $this->site_link . '/en-il/niv/account');
        curl_setopt($ch, CURLOPT_PROXY, '141.226.240.196');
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
                $this->selected_proxy = ['auth' => 'hamberbar:5ugrAANEoZ', 'ip' => '141.226.240.28:50100'];
                $account = Account::where("id", $account_id)->first();

                /* try {
                     $start = microtime(true);
                     $res = $this->main($account);
                     var_dump($res);
                     $end = microtime(true);
                     $executionTime = $end - $start;
                     var_dump("main 1: $executionTime");
                     //$cookies = $this->convertCookieToJson($res["cookie"]);
                     $cookies = $res["cookie"];

                     //$account["cookie"] = $this->convertCookieToJson($res["cookie"]);
                     $account["start_point_link"] = $res["link"];
                 } catch (\Exception $e) {
                     var_dump($e);
                 }*/

                /*try {
                    $account["cookie"] = $cookies;
                    $start = microtime(true);
                    $res = $this->main($account);
                    $end = microtime(true);
                    $executionTime = $end - $start;
                    $cookies = $res["cookie"];
                } catch (\Exception $e) {
                    var_dump($e);
                }*/

                /*try {
                    $account["cookie"] = $cookies;
                    $start = microtime(true);
                    $res = $this->main($account);
                    $end = microtime(true);
                    $executionTime = $end - $start;
                    $cookies = $res["cookie"];
                } catch (\Exception $e) {
                    var_dump($e);
                }*/

                /*try {
                    $start = microtime(true);
                    $this->CookieValidate($account["cookie"]);
                    $end = microtime(true);
                    $executionTime = $end - $start;
                    var_dump("main 3: $executionTime");
                } catch (\Exception $e) {
                    var_dump($e);
                }*/

                break;
            case 9:
                $this->selected_proxy = ['auth' => 'hamberbar:5ugrAANEoZ', 'ip' => '141.226.240.35:50100'];
                $account = Account::where("id", $account_id)->first();

                $firstResult = $this->signInFormInfo();
                $secondResult = $this->signIn($firstResult['cookie'], $firstResult['token'], $account->email, $account->password);
                $res = $this->localAccountPageInfo($secondResult['cookie']);

                $paid_infos = [];
                foreach ($res["links"] as $link_info) {
                    var_dump("before: " . $link_info["link"]);
                    if ($link_info['paid']) {
                        $local = $this->localPaid($secondResult['cookie'], $link_info["link"], $link_info["schedule_type"]);
                        $paid_infos[] = $local;
                    } else {
                        $local = $this->unpaidUsersAlgorithm($secondResult['cookie'], $link_info['link']);
                    }
                }

                for ($i = 0; $i < 10; $i++) {
                    foreach ($paid_infos as $paid_info) {
                        $temp = $this->findBestDate($paid_info, $paid_info["link"], $account->city);
                        if (array_key_exists("error", $temp) && $temp["error"]) return true;
                        var_dump($temp["city_id"], $temp["date"], $temp["time"]);
                        sleep(60);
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

    public function localAccountPageInfo($cookie)
    {
        $response = $this->curlGet($this->site_link . '/en-il/niv/account', $cookie);
        $crawler = new Crawler($response['body']);
        $links = [];

        $crawler->filter('.application.attend_appointment.card.success')->each(function ($node) use (&$links) {
            $link = $node->filter('.button.primary')->attr("href");
            $date_string = $node->filter('.consular-appt');
            $date_string->each(function (Crawler $node, $i) {
                $node->filter('a')->each(function (Crawler $childNode, $j) {
                    $childNode->getNode(0)->parentNode->removeChild($childNode->getNode(0));
                });
                $node->filter('strong')->each(function (Crawler $childNode, $j) {
                    $childNode->getNode(0)->parentNode->removeChild($childNode->getNode(0));
                });
            });

            $date_string = $date_string->text();
            $date_parts = explode(' ', $date_string);

            if (count($date_parts) > 4) {
                $filtered_date = explode(',', $date_parts[0])[0] . ' ' . explode(',', $date_parts[1])[0] . ' ' . explode(',', $date_parts[2])[0] . ' ' . explode(',', $date_parts[3])[0];
                $filtered_date = date("Y-m-d H:i:s", strtotime($filtered_date));
            }

            $schedule_type = "reschedule";
            $links[] = ["link" => $link, "paid" => true, "schedule_type" => $schedule_type, "filtered_date" => $filtered_date];
        });

        $crawler->filter('.alert.application.card.ready_to_schedule')->each(function ($node) use (&$links) {
            $link = $node->filter('.button.primary')->attr("href");
            $schedule_type = "schedule";
            $links[] = ["link" => $link, "paid" => true, "schedule_type" => $schedule_type];
        });

        $crawler->filter('.alert.application.card.needs_payment')->each(function ($node) use (&$links) {
            if (count($links) > 1) return;
            $link = $node->filter('.button.primary')->attr("href");
            $links[] = ["link" => $link, "paid" => false, "schedule_type" => null];
        });

        if (count($links) < 1 || !$response['cookie']) return false;
        return ["cookie" => $response['cookie'], "links" => $links];
    }

    public function localPaid($cookie, $link, $schedule_type)
    {
        var_dump($link);
        if ($schedule_type == "reschedule") {
            $fourthResult = $this->rescheduleActionInfo($cookie, $link);
        } else if ($schedule_type == "schedule") {
            $fourthResult = $this->scheduleActionInfo($cookie, $link);
        }

        if (!$fourthResult)
            return ["error" => true, "page" => "continue_action_info"];

        $main_link = $fourthResult['link'];
        $fifthResult = $this->appointmentPageInfo($fourthResult['cookie'], $main_link);
        if (!$fifthResult)
            return ["error" => true, "page" => "appointment_page_info"];

        if (strpos($main_link, 'continue') !== false) {
            $main_link = str_replace('continue', 'appointment', $main_link);
        }

        $fifthResult["link"] = $main_link;

        return $fifthResult;
    }
}
