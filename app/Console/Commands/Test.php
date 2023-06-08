<?php

namespace App\Console\Commands;


use App\Models\Account;
use App\Models\Proxy;
use App\Models\StaticModel;
use App\Traits\SearchDateTrait;
use Illuminate\Console\Command;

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
            case 6:
                break;
            case 7:
                break;
            case 8:
                try {
                    $proxy_id = $this->argument('proxy_id');
                    $proxy = Proxy::where("id", $proxy_id)->first();
                    $this->setProxy($proxy);
                    $account = Account::where("id", $account_id)->first();
                    $res = $this->signPaid($account);
                    if (is_array($res) && array_key_exists("error", $res) && $res["error"]) {
                        $this->sendMessageDevBot($res["message"]);
                    } else {
                        $this->sendMessageDevBot("Successfully saved cookies $account_id");
                    }
                } catch (\Exception $e) {
                    $this->sendMessageDevBot($e->getMessage());
                }
                break;
            case 9:
                try {
                    $proxy_id = $this->argument('proxy_id');
                    $proxy = Proxy::where("id", $proxy_id)->first();
                    $this->setProxy($proxy);
                    $account = Account::where("id", $account_id)->first();
                    $res = $this->findBestDateShort($account);
                    if (array_key_exists("error", $res) && $res["error"]) {
                        if (array_key_exists("action_type", $res) && $res["action_type"] == "blocked") $this->sendMessageDevBot("Test paid error banned " . $account->id);
                        if (array_key_exists("message", $res)) $this->sendMessageDevBot("Test paid error " . $res["message"]);
                        if (array_key_exists("page", $res)) $this->sendMessageDevBot("Test paid error page " . $res["page"]);
                        var_dump($res);
                    } else {
                        $this->sendMessageDevBot($res["city"] . " " . $res["new_date"]);
                    }
                } catch (\Exception $e) {
                    $this->sendMessageDevBot("Test paid error " . $e->getMessage());
                }
                break;
            case 10:
                $this->test('185.199.229.156', 7492,'oztmgjqm:oopi3buito4d');
                break;
            case 11:
                $this->test('141.226.240.155', 50100,'hamberbar:5ugrAANEoZ');
                break;
            default:
                var_dump("what do you want");
                break;
        }
        //test
        return Command::SUCCESS;
    }

    function test($proxyAddress, $proxyPort, $auth)
    {
        //$url = $this->site_link . '/en-il/niv/users/sign_in';
        $url = "https://teacheng.info/theory/grammar/present-continuous";

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_PROXY, $proxyAddress);
        curl_setopt($ch, CURLOPT_PROXYPORT, $proxyPort);
        curl_setopt($ch, CURLOPT_PROXYUSERPWD, $auth);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            $this->userAgent
        ));

        $response = curl_exec($ch);
        if (curl_errno($ch)) {
            $error = curl_error($ch);
            var_dump($error);
            $info = curl_getinfo($ch);
            var_dump($info);
        }

        var_dump($response);

        curl_close($ch);
    }

    function signPaid($account)
    {
        $firstResult = $this->signInFormInfo();
        if (!$firstResult)
            return ["error" => true, 'type' => "unpredictable", "message" => "Problem with accessing the site (make sure the site is working). User: $account->email"];

        $secondResult = $this->signIn($firstResult['cookie'], $firstResult['token'], $account->email, $account->password);
        if (!$secondResult) {
            $this->sendMessageUserBot("Problem with accessing the account (make sure that the login and password match). User: $account->email");
            return ["error" => true, 'type' => "unpredictable", "message" => "Problem with accessing the account (make sure that the login and password match). User: $account->email"];
        }

        $thirdResult = $this->accountPageInfo($secondResult['cookie']);
        if (is_array($thirdResult) && array_key_exists("error", $thirdResult)) {
            if ($thirdResult["error_type"] == "inactive") {
                return ["error" => true, 'type' => "unpredictable", "message" => "The site made the account $account->email inactive"];
            }
        }

        if (!$thirdResult || !array_key_exists("appointments", $thirdResult))
            return ["error" => true, 'type' => "unpredictable", "message" => "Problem with accessing the site (make sure the site is working). User: $account->email"];

        if (count($thirdResult["appointments"]) < 1)
            return ["error" => true, 'type' => "unpredictable", "message" => "No appointments were found for the account $account->email"];

        $payed_appointments = [];
        foreach ($thirdResult["appointments"] as $appointment) {
            if ($appointment["paid"]) $payed_appointments[] = $appointment;
        }

        if (count($payed_appointments) < 1)
            return ["error" => true, 'type' => "unpredictable", "message" => "No payed appointments were found for the account $account->email"];

        $appointment = $payed_appointments[0];
        $appointment_info = [
            'cookie' => $thirdResult['cookie'],
            'link' => $appointment['link'],
            'schedule_type' => $appointment["schedule_type"],
            'appointment_time' => $appointment["appointment_time"] ?? null
        ];

        return $this->signPaidAlgorythm($appointment_info, $account);
    }

    public function signPaidAlgorythm($appointment_info, $account)
    {
        $saved_schedule = false;
        $schedule_type = $appointment_info['schedule_type'];
        $cookie = $appointment_info['cookie'];
        $link = $appointment_info['link'];
        $appointment_time = $appointment_info['appointment_time'];

        if ($schedule_type) {
            $saved_schedule = true;
            if ($appointment_time) $account->appointment_time = $appointment_time;
            $account->schedule_type = $schedule_type;
        }

        if ($account->paid_type != "paid") {
            $account->paid_type = "paid";
            $account->avoid = true;
        }
        $account->save();

        if ($schedule_type == "reschedule") {
            $fourthResult = $this->rescheduleActionInfo($cookie, $link);
        } else if ($schedule_type == "schedule") {
            $fourthResult = $this->scheduleActionInfo($cookie, $link);
        }

        if (!$fourthResult)
            return ["error" => true, "saved_schedule" => $saved_schedule, "page" => "continue_action_info"];

        $main_link = $fourthResult['link'];
        $fifthResult = $this->appointmentPageInfo($fourthResult['cookie'], $main_link);
        if (!$fifthResult)
            return ["error" => true, "saved_schedule" => $saved_schedule, "page" => "appointment_page_info"];

        if (strpos($main_link, 'continue') !== false) {
            $main_link = str_replace('continue', 'appointment', $main_link);
        }

        $saved_login_details = [
            'cities' => $fifthResult["cities"],
            'token' => $fifthResult["token"],
            'link' => $main_link
        ];

        $this->saveCookieAndLinkForAccount($account, $fifthResult["cookie"], $main_link);
        $account->saved_login_details = json_encode($saved_login_details);
        $account->save();
        return true;
    }

    public function findBestDateShort($account)
    {
        $count_visited = StaticModel::where("key", "Number of visits by paid users")->first()->value;
        $fifthResult = json_decode($account->saved_login_details, true);
        $fifthResult["cookie"] = $this->cookieJarFromJson($account->cookie);

        for ($i = 0; $i < $count_visited; $i++) {
            $iteration_res = $this->findBestDate($fifthResult, $fifthResult["link"], $account->city);

            if (array_key_exists("banned", $iteration_res) && $iteration_res['banned'])
                return ["error" => true, "saved_schedule" => $account->schedule_type, "action_type" => "blocked", "type" => "paid"];

            if (array_key_exists("error", $iteration_res) && $iteration_res["error"]) {
                if (array_key_exists("message", $iteration_res))
                    return ["error" => true, "saved_schedule" => $account->schedule_type, "message" => $iteration_res['message']];

                if (array_key_exists("page", $iteration_res))
                    return ["error" => true, "saved_schedule" => $account->schedule_type, "page" => $iteration_res['page']];
            }

            $res = $this->onFindDateForPaid($iteration_res, $account);
            if (array_key_exists("message", $res)) return $res;
        }
        return $res;
    }
}
