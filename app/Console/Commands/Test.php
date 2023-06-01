<?php

namespace App\Console\Commands;


use App\Models\Account;
use App\Models\Proxy;
use App\Traits\SearchDateTrait;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\DomCrawler\Crawler;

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
                $this->base($account_id);
                break;
            case 4:
                $this->generateControllerTask(["accounts" => [["id" => $account_id, "priority" => null]]], "checker");
                break;
            case 5:
                $this->bookFirstPayedUserWithDateBefore("2022-05-10", 10);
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
