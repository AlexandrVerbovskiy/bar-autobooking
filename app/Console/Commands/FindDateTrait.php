<?php

namespace App\Console\Commands;

use App\Models\Account;
use App\Models\Log;
use App\Models\StaticModel;
use App\Models\Statistic;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\DB;

trait FindDateTrait
{
    private $curlHeaders = [];
    private $cutlToken = "";
    private $site_link = "https://ais.usvisa-info.com";
    private $suspicion_ban = false;
    private $chat_id_dev = "-1001716757706";
    private $chat_id_main = '-1001530246231';
    private $send_message_link = "https://api.telegram.org/bot5878051876:AAFPUbc21So8OP7HFhqYagLadizacrCBSzc/sendMessage";

    use SiteOperationsTrait;

    public function onFindNewDate($account, $date)
    {
        $prev_date = $account->finded_date;
        $account->finded_date = $date;
        $account->save();
        return $prev_date;
    }

    private function sendMessageBotBase($message, $chat_id)
    {
        $client = new Client();
        $url = $this->send_message_link . "?chat_id=$chat_id&text=$message";
        $client->request('get', $url);
    }

    private function sendMessageBot($message)
    {
        $this->sendMessageBotBase($message, $this->chat_id_dev);
        //$this->sendMessageBotBase($message, $this->chat_id_main);
    }

    private function sendMessageDevBot($message)
    {
        $this->sendMessageBotBase($message, $this->chat_id_dev);
    }

    private function sendMessageUserBot($message)
    {
        var_dump("sended to user", $message);
        //$this->sendMessageBotBase($message, $this->chat_id_main);
    }

    private function dateFromDateObj($date)
    {
        $res = str_replace('-', '/', $date);
        $res = strtotime($res);
        return $res;
    }

    public function unpaidUsersAlgorithm($cookie, $link)
    {
        $fourthResult = $this->unpaidContinueActionInfo($cookie, $link);
        if (!$fourthResult)
            return ["error" => true, "page" => "unpaid_continue_action_info"];

        $fifthResult = $this->paymentPageInfo($fourthResult['cookie'], $fourthResult['link']);
        if (!$fifthResult)
            return ["error" => true, "page" => "payment_page_info"];

        if ($fifthResult == "banned")
            return ["error" => true, "banned" => true];

        return ["date" => $fifthResult['date'], "city" => $fifthResult["city"]];
    }

    public function findFirstFreeDay($cookie, $link, $city_id, $days, $token)
    {
        $i = 0;
        while (count($days) > 0) {
            $res_day = $days[$i]->date;
            $res_day = $this->dateFromDateObj($res_day);

            foreach ($days as $day) {
                if ($day->business_day) {
                    $actual_day = $this->dateFromDateObj($day->date);
                    $res_day = $res_day > $actual_day ? $actual_day : $res_day;
                }
            }

            $times_result = $this->freeDayFreeTimes($cookie, $link, $city_id, date('Y-m-d', $res_day), $token);
            $cookie = $times_result["cookie"];
            $free_times = $times_result["times"]->available_times;

            if (count($free_times) > 0) {
                return ['day' => date('Y-m-d', $res_day), 'times' => $free_times, 'cookie' => $cookie];
            } else {
                $days = array_flip($days);
                unset ($days[date('Y-m-d', $res_day)]);
                $days = array_flip($days);
                $i++;
            }
        }
        return false;
    }

    public function paidUsersAlgorithm($cookie, $link, $city)
    {
        $fourthResult = $this->continueActionInfo($cookie, $link);
        if (!$fourthResult)
            return ["error" => true, "page" => "continue_action_info"];

        $main_link = $fourthResult['link'];
        $fifthResult = $this->appointmentPageInfo($fourthResult['cookie'], $main_link, $city);
        if (!$fifthResult)
            return ["error" => true, "page" => "appointment_page_info"];

        $actual_city_id = $fifthResult['city_id'];

        $sixthResult = $this->freeDays($fifthResult['cookie'], $main_link, $actual_city_id, $fifthResult['token']);
        if (!$sixthResult || is_null($sixthResult['days']))
            return ["error" => true, "page" => "free_days"];

        $finded = $this->findFirstFreeDay($sixthResult['cookie'], $main_link, $actual_city_id, $sixthResult['days'], $fifthResult['token']);

        if (!$finded) return ["error" => true, "banned" => true];

        var_dump("Finded: ", $finded['times']);

        $higher_time = $finded['times'][0];

        foreach ($finded['times'] as $time) {
            $parts = explode(":", $time);
            $minutes = intval($parts[0]) * 60 + intval($parts[1]);

            $higher_parts = explode(":", $higher_time);
            $higher_minutes = intval($higher_parts[0]) * 60 + intval($higher_parts[1]);

            if ($higher_minutes < $minutes) {
                $higher_time = $time;
            }
        }

        var_dump("Higher: ", $finded['times']);

        $new_url = explode('/times', $main_link)[0];
        $finded_date = $finded['day'] . " " . $higher_time;

        return ["date" => $finded_date, 'cookie' => $finded['cookie'], 'link' => $this->site_link . $new_url, $finded['day'], 'time' => $lower_time, 'city_id' => $actual_city_id, 'token' => $fifthResult['token']];
    }

    public
    function findDateMainAlgorythm($res, $account)
    {
        $type = "paid";
        if ($res['paid']) {
            $finded_res = $this->paidUsersAlgorithm($res['cookie'], $res['link'], $account->city);
            $finded_res['city'] = $account->city;
        } else {
            $finded_res = $this->unpaidUsersAlgorithm($res['cookie'], $res['link']);
            $type = "unpaid";
        }

        if ($type == "unpaid") {
            if (array_key_exists("banned", $finded_res) && $finded_res['banned'])
                return ["error" => true, 'type' => 'unpaid', 'action_type' => "blocked", "message" => "For USER $account->email which is UNPAID for BOOKING status the site status is BLOCKED or HAS NO AVAILABLE DATE"];
        } else {
            if (array_key_exists("banned", $finded_res) && $finded_res['banned'])
                return ["error" => true, 'type' => 'paid', 'action_type' => "blocked", "message" => "For USER $account->email which is Paid for BOOKING status the site status is BLOCKED"];
        }

        if (array_key_exists("error", $finded_res) && $finded_res['error'])
            return ["error" => true, 'type' => "unpredictable", "message" => "An error occurred with the user $account->email on the page " . $finded_res['page']];

        if (array_key_exists('appointment_time', $res)) $finded_res['appointment_time'] = $res['appointment_time'];

        return ['type' => $type, 'res' => $finded_res, 'city' => $finded_res['city']];
    }

    public
    function siteActions($account)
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
        if (!$thirdResult)
            return ["error" => true, 'type' => "unpredictable", "message" => "Problem with accessing the site (make sure the site is working). User: $account->email"];

        $res = $this->findDateMainAlgorythm($thirdResult, $account);
        return $res;
    }

    public
    function main($account)
    {
        $res = $this->siteActions($account);

        if (array_key_exists('res', $res) && array_key_exists('appointment_time', $res['res'])) {
            $account->appointment_time = $res['res']['appointment_time'];
        }
        $account->paid_type = $res['type'];
        $account->save();

        if (array_key_exists("error", $res) && !array_key_exists("action_type", $res)) $res['action_type'] = null;
        if (array_key_exists("error", $res) && $res["error"]) return ["error" => true, "action_type" => $res['action_type'], "type" => $res['type'], "message" => $res['message']];
        if (!array_key_exists('res', $res)) return ["error" => false];

        $finded_date = $res['res']['date'];
        $finded_city = $res['res']['city'];
        if (!is_null($account->finded_date) && (strtotime($finded_date) >= strtotime($account->finded_date))) return ["error" => false, 'new_date' => $finded_date, 'city' => $finded_city];
        if (strtotime($account->date) < strtotime($finded_date)) return ["error" => false, 'new_date' => $finded_date, 'city' => $finded_city];

        $date = $this->onFindNewDate($account, $finded_date);

        if (!is_null($date))
            return ["error" => false, 'new_date' => $finded_date, "message" => "For user \"$account->email\" with " . strtoupper($res['type']) . " status which is for NOTIFICATIONS with TARGET date \"$account->date\" was found new EARLIER date as \"$finded_date\". Previous: $date"];
        if ($res['type'] == "unpaid")
            return ["error" => false, 'new_date' => $finded_date, "message" => "For user \"$account->email\" with UNPAID type with TARGET date \"$account->date\" was found new EARLIER date as \"$finded_date\""];

        if (!$account->booked) {
            $account->booked = true;
            $account->save();
            //$this->saveNewDate($res['res']['cookie'], $res['res']['link'], $res['res']['date'], $res['res']['time'], $res['res']['city_id'], $res['res']['token']);
            return ["error" => false, "booked" => true, "message" => "For user \"$account->email\" with PAYED type and status BOOKING for TARGET date as \"$account->date\" was made a BOOKING for EARILER date \"$finded_date\" and this user has been changed his status to NOTIFICATIONS"];
        } else {
            return ["error" => false, 'new_date' => $finded_date, "message" => "For user \"$account->email\" with PAYED type which is for NOTIFICATIONS with TARGET date \"$account->date\" was found new EARLIER date as \"$finded_date\""];
        }
    }

    public
    function bookFirstPayedUserWithDateBefore($date, $maxCountRequest)
    {
        $count_visited = StaticModel::where("key", "Number of visits by paid users")->first()->value;

        $i = 0;
        while($i<$count_visited) {
            $accounts = DB::table('accounts')
                ->whereRaw("count_requests < $maxCountRequest AND count_blocked < 2 AND booked=0 AND paid_type = 'paid' AND date > '$date' AND (finded_date is null or finded_date > '$date')")
                ->orderByRaw('ISNULL(priority), priority ASC')
                ->get();

            foreach ($accounts as $obj_account) {
                $this->sendMessageDevBot("User $obj_account->email was checked by bot for date $date");
                $account = Account::where("id", $obj_account->id)->first();
                var_dump("id: " . $account->id);
                $res = $this->main($account);

                if (is_null($account->time_prev_reset_request_count)) $account->time_prev_reset_request_count = date('Y-m-d H:i:s');

                $this->changeUserStatusByRes($res, $account, $maxCountRequest);

                if ($account->count_blocked >= 2) {
                    $block_time = StaticModel::where("key", "Timeout for a blocked account")->first()->value;
                    $account->next_start_time = date('Y-m-d H:i:s', $block_time);
                    $account->save();
                }

                var_dump($res);
                if (array_key_exists("booked", $res)) {
                    if (array_key_exists("message", $res) && !$res['error']) $this->sendMessageBot($res['message']);
                    return;
                }
            }
            $i++;
        }
    }

    private
    function getFirstAccount()
    {
        return Account::whereRaw("(next_start_time is NULL or next_start_time < now()) AND (avoid = false or (avoid = true AND (paid_type is null or paid_type='unpredictable')))")->first();
    }

    private
    function setActiveAccount($account)
    {
        $session_time = StaticModel::where("key", "Session time")->first()->value;
        $account->active_now = true;
        $account->start_activity = date("Y-m-d H:i:s");
        $account->finish_activity = date('Y-m-d H:i:s', strtotime("+$session_time minutes"));
        $account->save();
    }

    private
    function defaultBlockedSessionTime()
    {
        $accounts_count = Account::where("id", ">", "-1")->count();
        $session_time = StaticModel::where("key", "Session time")->first()->value;
        $blocked_account_duration = ($accounts_count - 1) * $session_time;
        $next_time = strtotime("+$blocked_account_duration minutes");
        return $next_time;
    }

    private
    function changeActiveAccount($account, $next_time = null)
    {
        if (is_null($next_time)) $next_time = $this->defaultBlockedSessionTime();
        $account->next_start_time = date('Y-m-d H:i:s', $next_time);
        $account->finish_activity = date('Y-m-d H:i:s');
        $account->active_now = false;
        $account->save();
        $next_account = Account::whereRaw("(next_start_time is NULL OR next_start_time < now() AND id >$account->id) AND (avoid = false or( avoid = true AND (paid_type is null or paid_type='unpredictable')))")->first();

        if ($next_account) var_dump("2:", $next_account->id);

        if (!$next_account) {
            $next_account = $this->getFirstAccount();
            if ($next_account) var_dump("1:", $next_account->id);
            if (!$next_account) return false;
        }

        $this->sendMessageDevBot("User changed from $account->email to $next_account->email");
        $this->setActiveAccount($next_account);
    }

    private
    function changeUserStatusByRes($res, $account, $maxCountRequests, $need_to_change = false)
    {
        $statistic = Statistic::where("id", ">", "-1")->firstOrNew();
        $changed = false;

        if ($res["error"]) {
            if ($res['type'] == "unpredictable") {
                $changed = true;
                if ($need_to_change) $this->changeActiveAccount($account);
                $statistic->count_blocked = $statistic->count_blocked + 1;
                if ($statistic->count_blocked >= 10 || $statistic->count_blocked >= Account::where("id", ">", "-1")->count()) {
                    $statistic->unblocked_time = date('Y-m-d H:i:s', strtotime('+10 minute'));
                    $this->sendMessageDevBot("It looks like the site is down, if not please report the error to the developer");
                }
            }
            if ($res['action_type'] == "blocked") {
                $statistic->count_blocked = 0;
                $block_time = StaticModel::where("key", "Timeout for a blocked account")->first()->value;
                $account->count_blocked++;
                if ($account->count_blocked >= 2) {
                    $changed = true;
                    $this->sendMessageBot($res["message"]);
                    if ($need_to_change) $this->changeActiveAccount($account, strtotime("+$block_time hour"));
                } else {
                    $this->suspicion_ban = true;
                }
            }

            if (!$this->suspicion_ban) {
                $this->sendMessageDevBot($res['message']);
            }

        } else {
            $account->count_blocked = 0;
            $statistic->count_blocked = 0;
        }

        $account->count_requests++;

        var_dump('res', $account->count_requests);

        if (!$res['error'] && $account->count_requests >= $maxCountRequests) {
            //$block_time = random_int(1, 3);
            $block_time = 1;
            $this->sendMessageDevBot("User $account->email spend all hour requests. User will wait for $block_time hours!");
            if ($need_to_change) $this->changeActiveAccount($account, strtotime("+$block_time hour"));
            $changed = true;
        }

        $account->save();
        $statistic->save();
        return $changed;
    }

    public
    function base($account)
    {
        try {
            if (is_null($account)) {
                $account = Account::where("active_now", true)->first();
                if (!$account) {
                    $account = $this->getFirstAccount();
                    if (!$account) return false;
                    $this->setActiveAccount($account);
                }
            }

            $maxCountRequests = intval(StaticModel::where("key", "Max count requests")->first()->value);
            $changed = false;

            if (!$account->fetching_now) {
                $account->fetching_now = true;

                if (is_null($account->time_prev_reset_request_count)) $account->time_prev_reset_request_count = date('Y-m-d H:i:s');

                $account->save();
                $res = $this->main($account);
                var_dump("res: ", $res);

                if ($res["error"]) {
                    Log::create([
                        "account_id" => $account->id,
                        "success" => false,
                        "error_message" => $res["message"]
                    ]);
                } else {
                    Log::create([
                        "account_id" => $account->id,
                        "success" => true,
                        "available_date" => $res["new_date"],
                        "available_city" => $res["city"]
                    ]);
                }

                if (!$res["error"] && array_key_exists("message", $res)) $this->sendMessageBot($res["message"]);
                if (array_key_exists("new_date", $res)) $this->bookFirstPayedUserWithDateBefore($res["new_date"], $maxCountRequests);

                $account->fetching_now = false;
                $changed = $this->changeUserStatusByRes($res, $account, $maxCountRequests, true) ? true : $changed;
            }

            if (!$changed && $account->finish_activity < date('Y-m-d H:i:s', strtotime("+15 second"))) $this->changeActiveAccount($account);
            return true;
        } catch (\Exception $e) {
            $account->fetching_now = false;
            $account->save();
        }
    }
}
