<?php

namespace App\Traits;

use App\Jobs\CheckerBookedDateJob;
use App\Models\Account;
use App\Models\Log;
use App\Models\StaticModel;
use App\Models\Statistic;
use Illuminate\Support\Facades\DB;

trait SearchDateTrait
{
    use TelegramTrait;
    use SiteOperationsTrait;

    private $suspicion_ban = false;
    private $site_link = "https://ais.usvisa-info.com";

    private function saveSuccessLog($account_id, $new_date, $city)
    {
        Log::create([
            "account_id" => $account_id,
            "success" => true,
            "available_date" => $new_date,
            "available_city" => $city
        ]);
    }

    private function saveErrorLog($account_id, $message)
    {
        Log::create([
            "account_id" => $account_id,
            "success" => false,
            "error_message" => $message
        ]);
    }

    private function unpredictableError($account, $content, $type="Unpredictable"){
        $message = $type."!";
        $has_account = isset($account)&& $account;

        if($has_account) $message.=" Account: ".$account->id;
        if($this->selected_proxy) $message.=" Proxy: ".$this->selected_proxy;

        $message.=" Error: ".$content;

        if ($has_account) {
            $this->sendMessageDevBot("Searcher: "."Account: "." Proxy: $this->selected_proxy".$account->id." ". $message);
            $this->saveErrorLog($account->id, $message);
            $account->fetching_now = false;
            $account->save();
        }else{
            $this->sendMessageDevBot("Searcher: ". $message);
        }
    }

    private function defaultBlockedSessionTime()
    {
        $accounts_count = Account::where("id", ">", "-1")->where("avoid", "0")->count();
        $frequency = StaticModel::where("key", "Execution frequency")->first()->value;
        $frequency = intval($frequency);
        $blocked_account_duration = ($accounts_count - 1) * $frequency;
        return strtotime("+$blocked_account_duration seconds");
    }

    private function dateFromDateObj($date)
    {
        $res = str_replace('-', '/', $date);
        $res = strtotime($res);
        return $res;
    }

    public function unpaidUsersAlgorithm($cookie, $link, $account)
    {
        var_dump("unpayed continue started: ".$account->id);
        $fourthResult = $this->unpaidContinueActionInfo($cookie, $link);
        var_dump("unpayed continue ended: ".$account->id);

        if (!$fourthResult)
            return ["error" => true, "page" => "unpaid_continue_action_info"];

        var_dump("unpayed payment page started: ".$account->id);
        $fifthResult = $this->paymentPageInfo($fourthResult['cookie'], $fourthResult['link']);
        var_dump("unpayed payment page ended: ".$account->id);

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

    public function findBestDateForCity($cookie, $main_link, $token, $actual_city_id)
    {
        $sixthResult = $this->freeDays($cookie, $main_link, $actual_city_id, $token);
        if (!$sixthResult || is_null($sixthResult['days']))
            return ["error" => true, "page" => "free_days"];

        $cookie = $sixthResult['cookie'];
        $finded = $this->findFirstFreeDay($cookie, $main_link, $actual_city_id, $sixthResult['days'], $token);

        if (!$finded) return ["error" => true, "banned" => true];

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

        $cookie = $finded['cookie'];
        $actual_cities['date'] = $finded['day'];
        $actual_cities['time'] = $higher_time;
        return ["cookie" => $cookie, "day" => $finded['day'], "time" => $higher_time];
    }

    public function paidUsersAlgorithm($cookie, $link, $account, $city = null)
    {
        var_dump("continue started: ".$account->id);
        $fourthResult = $this->continueActionInfo($cookie, $link);
        var_dump("continue ended: ".$account->id);
        if (!$fourthResult)
            return ["error" => true, "page" => "continue_action_info"];

        $main_link = $fourthResult['link'];
        var_dump("appointmentPageInfo started: ".$account->id);
        $fifthResult = $this->appointmentPageInfo($fourthResult['cookie'], $main_link, $city);
        var_dump("appointmentPageInfo started: ".$account->id);
        if (!$fifthResult)
            return ["error" => true, "page" => "appointment_page_info"];

        $cookie = $fifthResult['cookie'];
        $actual_cities = $fifthResult['cities'];
        $actual_city_id = null;
        var_dump("find best city started: ".$account->id);
        foreach ($actual_cities as $key => $actual_city) {
            $actual_city_id = $actual_city["id"];
            $sixthResult = $this->findBestDateForCity($cookie, $main_link, $fifthResult['token'], $actual_city_id);

            if (array_key_exists("error", $sixthResult) && $sixthResult["error"]) return $sixthResult;
            $actual_cities[$key]['day'] = $sixthResult['day'];
            $actual_cities[$key]['time'] = $sixthResult['time'];
            $cookie = $sixthResult['cookie'];
        }
        var_dump("find best city ended 1: ".$account->id);

        usort($actual_cities, function ($a, $b) {
            return strtotime($a['day']) - strtotime($b['day']);
        });
        $finded = $actual_cities[0];

        if ($finded['id'] != $actual_city_id) {
            $res = $this->findBestDateForCity($cookie, $main_link, $fifthResult['token'], $finded['id']);
            $cookie = $res['cookie'];
            $finded['day'] = $res['day'];
            $finded['time'] = $res['time'];
        }
        var_dump("find best city ended 2: ".$account->id);

        $new_url = explode('/times', $main_link)[0];

        return ['cookie' => $cookie, 'link' => $this->site_link . $new_url, "date" => $finded['day'], 'time' => $finded['time'], 'city_id' => $finded['id'], 'city' => $finded['name'], 'token' => $fifthResult['token']];
    }

    public function findDateMainAlgorythm($res, $account)
    {
        $type = "paid";
        if ($res['paid']) {
            var_dump("payed started: ".$account->id);
            $finded_res = $this->paidUsersAlgorithm($res['cookie'], $res['link'], $account/*, $account->city*/);
            var_dump("payed ended: ".$account->id);
        } else {
            var_dump("unpayed started: ".$account->id);
            $finded_res = $this->unpaidUsersAlgorithm($res['cookie'], $res['link'], $account);
            var_dump("unpayed ended: ".$account->id);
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

        return ['type' => $type, 'res' => $finded_res];
    }

    public function siteActions($account)
    {
        var_dump("sign in form started: ", $account->id);
        $firstResult = $this->signInFormInfo();
        var_dump("sign in form ended: ", $account->id);
        if (!$firstResult)
            return ["error" => true, 'type' => "unpredictable", "message" => "Problem with accessing the site (make sure the site is working). User: $account->email"];

        var_dump("sign in started: ", $account->id);
        $secondResult = $this->signIn($firstResult['cookie'], $firstResult['token'], $account->email, $account->password);
        var_dump("sign in ended: ", $account->id);

        if (!$secondResult) {
            $this->sendMessageUserBot("Problem with accessing the account (make sure that the login and password match). User: $account->email");
            return ["error" => true, 'type' => "unpredictable", "message" => "Problem with accessing the account (make sure that the login and password match). User: $account->email"];
        }

        var_dump("accountPageInfo started: ", $account->id);
        $thirdResult = $this->accountPageInfo($secondResult['cookie']);
        var_dump("accountPageInfo ended: ", $account->id);
        if (!$thirdResult)
            return ["error" => true, 'type' => "unpredictable", "message" => "Problem with accessing the site (make sure the site is working). User: $account->email"];

        var_dump("main algo started: ", $account->id);
        $res = $this->findDateMainAlgorythm($thirdResult, $account);
        var_dump("main algo ended: ", $account->id);
        return $res;
    }

    private function changeUserStatusByRes($res, $account, $maxCountRequests, $need_to_change = false)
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

    public function main($account)
    {
        var_dump("site actions started: ".$account->id);

        $res = $this->siteActions($account);

        var_dump("site actions ended: ".$account->id);

        if (array_key_exists('res', $res) && array_key_exists('appointment_time', $res['res'])) {
            $account->appointment_time = $res['res']['appointment_time'];
        }
        if (!($res['type'] == "unpredictable" && ($account->paid_type == "paid" || $account->paid_type == "unpaid"))) {
            $account->paid_type = $res['type'];
        }

        $account->save();

        var_dump("appointment and time saved ended: ".$account->id);

        if (array_key_exists("error", $res) && !array_key_exists("action_type", $res)) $res['action_type'] = null;
        if (array_key_exists("error", $res) && $res["error"]) return ["error" => true, "action_type" => $res['action_type'], "type" => $res['type'], "message" => $res['message']];
        if (!array_key_exists('res', $res)) return ["error" => false];

        $finded_date = $res['res']['date'];
        $finded_city = $res['res']['city'];

        var_dump("Finded date: $finded_date. Finded city: $finded_city: ".$account->id);

        if (!is_null($account->finded_date) && (strtotime($finded_date) >= strtotime($account->finded_date))) return ["error" => false, 'new_date' => $finded_date, 'city' => $finded_city];
        if (strtotime($account->date) < strtotime($finded_date)) return ["error" => false, "new_date" => $finded_date, "city" => $finded_city];

        $date = $account->finded_date;
        $account->finded_date = $finded_date;
        $account->finded_city = $finded_city;
        $account->save();

        var_dump("Finded saved: ".$account->id);

        if (!is_null($date))
            return ["error" => false, "city" => $finded_city, "new_date" => $finded_date, "message" => "For user \"$account->email\" with " . strtoupper($res['type']) . " status which is for NOTIFICATIONS with TARGET date \"$account->date\" was found new EARLIER date as \"$finded_date\" at the city $finded_city. Previous: $date"];
        if ($res['type'] == "unpaid")
            return ["error" => false, "city" => $finded_city, "new_date" => $finded_date, "message" => "For user \"$account->email\" with UNPAID type with TARGET date \"$account->date\" was found new EARLIER date as \"$finded_date\" at the city $finded_city"];

        if (!$account->booked) {
            $account->booked = true;
            $account->save();
            //$this->saveNewDate($res['res']['cookie'], $res['res']['link'], $res['res']['date'], $res['res']['time'], $res['res']['city_id'], $res['res']['token']);
            return ["error" => false, "city" => $finded_city, "new_date" => $finded_date, "booked" => true, "message" => "For user \"$account->email\" with PAYED type and status BOOKING for TARGET date as \"$account->date\" was made a BOOKING for EARLIER date \"$finded_date\" at the city $finded_city and this user has been changed his status to NOTIFICATIONS"];
        } else {
            return ["error" => false, "city" => $finded_city, "new_date" => $finded_date, "message" => "For user \"$account->email\" with PAYED type which is for NOTIFICATIONS with TARGET date \"$account->date\" was found new EARLIER date as \"$finded_date\" at the city $finded_city"];
        }
    }

    public
    function bookFirstPayedUserWithDateBefore($date, $maxCountRequests)
    {
        $count_visited = StaticModel::where("key", "Number of visits by paid users")->first()->value;

        $i = 0;
        while ($i < $count_visited) {
            //->whereRaw("count_requests < $maxCountRequests AND count_blocked < 2 AND booked=0 AND paid_type = 'paid' AND date > '$date' AND (finded_date is null or finded_date > '$date')")
            $accounts = DB::table('accounts')
                ->whereRaw("count_requests < $maxCountRequests AND count_blocked < 2 AND booked=0 AND paid_type = 'paid' AND (finded_date is null or finded_date > '$date')")
                ->orderByRaw('ISNULL(priority), priority ASC')
                ->get();

            foreach ($accounts as $obj_account) {
                CheckerBookedDateJob::dispatch(["account_id" => $obj_account->id])->onQueue("worker");
            }
            $i++;
        }
    }

    private function getFirstAccount()
    {
        return Account::whereRaw("!fetching_now AND (next_start_time is NULL or next_start_time < now()) AND (avoid = false or (avoid = true AND (paid_type is null or paid_type='unpredictable')))")->orderByRaw('IFNULL(priority, 999999999) ASC, id ASC')->first();
    }

    private function getNextAccount($account_id)
    {
        return Account::whereRaw("!fetching_now AND (next_start_time is NULL OR next_start_time < now() AND id >$account_id) AND (avoid = false or( avoid = true AND (paid_type is null or paid_type='unpredictable')))")->orderByRaw('IFNULL(priority, 999999999) ASC, id ASC')->first();
    }

    private function changeActiveAccount($account, $next_time = null)
    {
        if (is_null($next_time)) $next_time = $this->defaultBlockedSessionTime();
        $account->next_start_time = date('Y-m-d H:i:s', $next_time);
        $account->finish_activity = date('Y-m-d H:i:s');
        $account->save();
    }

    private function setActiveAccount($account)
    {
        $account->start_activity = date("Y-m-d H:i:s");
        $account->finish_activity = null;
        $account->active_now = false;
        $account->fetching_now = true;
        $account->save();

        $next_account = $this->getNextAccount($account->id);
        if (!$next_account) $next_account = $this->getFirstAccount();
        if (!$next_account) return false;

        $next_account->active_now = true;
        $next_account->save();
        return $next_account;
    }

    public function base($account_id)
    {
        if (is_null($account_id)) {
            $account = Account::where("active_now", true)->first();
            if (!$account) $account = $this->getFirstAccount();
            if (!$account) return false;
        } else {
            $account = Account::where("id", $account_id)->first();
        }

        $this->setActiveAccount($account);

        try {
            var_dump("Active id: $account->id");

            $maxCountRequests = intval(StaticModel::where("key", "Max count requests")->first()->value);
            if (is_null($account->time_prev_reset_request_count)) {
                $account->time_prev_reset_request_count = date('Y-m-d H:i:s');
            }
            var_dump("searcher: " . $account->id);

            $res = $this->main($account);

            var_dump('searcher res: ', $res);

            $account->fetching_now = false;
            $account->save();

            if ($res["error"]) {
                $this->saveErrorLog($account->id, $res["message"]);
            } else {
                $this->saveSuccessLog($account->id, $res["new_date"], $res["city"]);
            }

            if (!$res["error"] && array_key_exists("message", $res)) $this->sendMessageBot($res["message"]." Proxy: $this->selected_proxy");
            if (array_key_exists("new_date", $res)) {
                $this->bookFirstPayedUserWithDateBefore($res["new_date"], $maxCountRequests);
            }

            $changed = $this->changeUserStatusByRes($res, $account, $maxCountRequests, true);
            if (!$changed) $this->changeActiveAccount($account);
            return true;
        } catch (\Exception $e) {
            $this->unpredictableError($account, $e->getMessage());
            return true;
        }
    }
}
