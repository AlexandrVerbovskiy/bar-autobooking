<?php

namespace App\Traits;

use App\Jobs\ControllerJob;
use App\Models\Account;
use App\Models\Log;
use App\Models\StaticModel;
use App\Models\Statistic;
use GuzzleHttp\Cookie\CookieJar;
use GuzzleHttp\Cookie\SetCookie;
use Illuminate\Support\Facades\DB;

trait SearchDateTrait
{
    use TelegramTrait;
    use HelperTrait;
    use SiteOperationsTrait;

    private $suspicion_ban = false;

    private function convertCookieToJson($cookie)
    {
        $cookie = $cookie->getCookieByName("_yatri_session");
        $cookie_name = $cookie->getName();
        $cookie_value = $cookie->getValue();
        $cookie_domain = $cookie->getDomain();
        return json_encode(["cookie_name" => $cookie_name, "cookie_value" => $cookie_value, "cookie_domain" => $cookie_domain]);
    }

    public function saveCookieAndLinkForAccount($account, $cookie, $link)
    {
        if ($account->paid_type != "unpaid") return;
        $account->cookie = $this->convertCookieToJson($cookie);
        $account->start_point_link = $link;
        $account->save();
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

        return ["cookie" => $fifthResult["cookie"], "link" => $fourthResult["link"], "date" => $fifthResult['date'], "city" => $fifthResult["city"]];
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
                unset ($days[date('Y-m-d', $res_day)]);
                $new_days = [];
                foreach ($days as $day) {
                    $new_days[] = $day;
                }
                $days = $new_days;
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
        return ["cookie" => $cookie, "day" => $finded['day'], "time" => $higher_time];
    }

    public function findBestDate($fifthResult, $main_link, $city)
    {
        $cookie = $fifthResult['cookie'];
        $actual_cities = $fifthResult['cities'];

        if (is_null($city)) {
            $actual_city_id = null;
            foreach ($actual_cities as $key => $actual_city) {
                $actual_city_id = $actual_city["id"];
                $sixthResult = $this->findBestDateForCity($cookie, $main_link, $fifthResult['token'], $actual_city_id);
                if (array_key_exists("error", $sixthResult) && $sixthResult["error"]) return $sixthResult;
                $actual_cities[$key]['day'] = $sixthResult['day'];
                $actual_cities[$key]['time'] = $sixthResult['time'];
                $cookie = $sixthResult['cookie'];
            }
            usort($actual_cities, function ($a, $b) {
                return strtotime($a['day']) - strtotime($b['day']);
            });

            $finded = $actual_cities[0];

            if ($finded['id'] != $actual_city_id) {
                $res = $this->findBestDateForCity($cookie, $main_link, $fifthResult['token'], $finded['id']);
                if (array_key_exists("error", $res) && $res["error"]) return $res;
                $cookie = $res['cookie'];
                $finded['day'] = $res['day'];
                $finded['time'] = $res['time'];
            }
        } else {
            foreach ($actual_cities as $actual_city) {
                var_dump("Getted: ", $actual_city["name"], $this->getCity($city));

                if ($this->getCity($actual_city["name"]) == $this->getCity($city)) {
                    $finded = $actual_city;
                    $res = $this->findBestDateForCity($cookie, $main_link, $fifthResult['token'], $actual_city['id']);
                    if (array_key_exists("error", $res) && $res["error"]) return $res;
                    $cookie = $res['cookie'];
                    $finded['day'] = $res['day'];
                    $finded['time'] = $res['time'];
                }
            }
        }

        if (!isset($finded)) return ["error" => true, "page" => "city info error"];

        $new_url = explode('/times', $main_link)[0];
        return ['cookie' => $cookie, 'link' => $new_url, "date" => $finded['day'], 'time' => $finded['time'], 'city_id' => $finded['id'], 'city' => $finded['name'], 'token' => $fifthResult['token']];
    }

    public function paidUsersAlgorithm($cookie, $link, $schedule_type, $city = null)
    {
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

        return $this->findBestDate($fifthResult, $main_link, $city);
    }

    public function findDateMainAlgorythm($res, $account)
    {
        $type = "paid";
        if ($res['paid']) {
            $finded_res = $this->paidUsersAlgorithm($res['cookie'], $res['link'], $res['schedule_type'], $account->city);
            $account->schedule_type = $res['schedule_type'];
            $account->save();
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

        return ['type' => $type, 'res' => $finded_res];
    }

    public function siteActions($account)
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

        return $this->findDateMainAlgorythm($thirdResult, $account);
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

                    if ($res['type'] == "paid") $this->sendMessageBot($res["message"]);
                    else $this->sendMessageDevBot($res["message"]);

                    if ($need_to_change) $this->changeActiveAccount($account, "+$block_time hour");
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

        if (!$res['error'] && $account->count_requests > $maxCountRequests) {
            //$block_time = random_int(1, 3);
            $block_time = 1;
            //$this->sendMessageDevBot("User $account->email spend all hour requests. User will wait for $block_time hours!");
            if ($need_to_change) $this->changeActiveAccount($account, "+$block_time hour");
            $changed = true;
        }

        $account->save();
        $statistic->save();
        return $changed;
    }

    public function main($account)
    {
        $res = null;
        if (!is_null($account->cookie)) {
            $cookie_info = json_decode($account->cookie, true);
            $cookieJar = new CookieJar();
            $cookieJar->setCookie(new SetCookie([
                'Name' => $cookie_info['cookie_name'],
                'Value' => $cookie_info['cookie_value'],
                'Domain' => $cookie_info['cookie_domain'],
            ]));

            try {
                if ($account->paid_type == "paid") {
                    $account->cookie = null;
                    $thirdResult = $this->accountPageInfo($cookieJar);
                    var_dump("third: ");
                    if (!$thirdResult) {
                        $res = ["error" => true, 'type' => "unpredictable", "message" => "Problem with accessing the site (make sure the site is working). User: $account->email"];
                    } else {
                        $res = $this->findDateMainAlgorythm($thirdResult, $account);
                    }
                } else {
                    $res = $this->paymentPageInfo($cookieJar, $account->start_point_link);
                    if(is_array($res) && !array_key_exists("error", $res)){
                        $res = ['res' => $res];
                        var_dump("used");
                        var_dump("id1: ", $account->id);
                        var_dump("result: ", $res);
                    }
                }
            } catch (\Exception $e) {
                var_dump("use saved cookie point error");
                $res = null;
            }

            if (!$res) {
                var_dump("unused 1");
                $res = $this->siteActions($account);
                var_dump("id2: ", $account->id);
                var_dump("result: ", $res);
            }
        } else {
            var_dump("unused 2");
            $res = $this->siteActions($account);
            var_dump("id3: ", $account->id);
            var_dump("result: ", $res);
        }

        if (array_key_exists('res', $res) && array_key_exists('appointment_time', $res['res'])) {
            $account->appointment_time = $res['res']['appointment_time'];
        }

        if (array_key_exists('type', $res) && !($res['type'] == "unpredictable" && ($account->paid_type == "paid" || $account->paid_type == "unpaid"))) {
            $account->paid_type = $res['type'];
        }

        $account->save();

        if (array_key_exists("error", $res) && !array_key_exists("action_type", $res)) $res['action_type'] = null;
        if (array_key_exists("error", $res) && $res["error"]) return ["error" => true, "action_type" => $res['action_type'], "type" => $res['type'], "message" => $res['message']];
        if (!array_key_exists('res', $res)) return ["error" => false];

        $finded_date = $res['res']['date'];
        if (array_key_exists("time", $res['res'])) $finded_date = $finded_date . " " . $res['res']['time'];
        $finded_city = $res['res']['city'];

        $link = $res['res']['link'];
        if (!is_null($account->finded_date) && (strtotime($finded_date) >= strtotime($account->finded_date))) return ["error" => false, "link" => $link, "cookie" => $res['res']['cookie'], 'new_date' => $finded_date, 'city' => $finded_city];
        if (strtotime($account->date) < strtotime($finded_date)) return ["error" => false, "cookie" => $res['res']['cookie'], "link" => $link, "new_date" => $finded_date, "city" => $finded_city];

        $date = $account->finded_date;
        $account->finded_date = $finded_date;
        $account->finded_city = $finded_city;
        $account->save();

        if (!is_null($date))
            return ["error" => false, "link" => $link, "cookie" => $res['res']['cookie'], "city" => $finded_city, "new_date" => $finded_date, "message" => "For user \"$account->email\" with " . strtoupper($res['type']) . " status which is for NOTIFICATIONS with TARGET date \"$account->date\" was found new EARLIER date as \"$finded_date\" at the city $finded_city. Previous: $date"];
        if ($res['type'] == "unpaid")
            return ["error" => false, "link" => $link, "cookie" => $res['res']['cookie'], "city" => $finded_city, "new_date" => $finded_date, "message" => "For user \"$account->email\" with UNPAID type with TARGET date \"$account->date\" was found new EARLIER date as \"$finded_date\" at the city $finded_city"];

        if (!$account->booked) {
            $account->booked = true;
            $account->schedule_type = "reschedule";
            $account->save();
            //$this->saveNewDate($res['res']['cookie'], $res['res']['link'], $res['res']['date'], $res['res']['time'], $res['res']['city_id'], $res['res']['token']);
            return ["error" => false, "link" => $link, "cookie" => $res['res']['cookie'], "city" => $finded_city, "new_date" => $finded_date, "booked" => true, "message" => "For user \"$account->email\" with PAYED type and status BOOKING for TARGET date as \"$account->date\" was made a BOOKING for EARLIER date \"$finded_date\" at the city $finded_city and this user has been changed his status to NOTIFICATIONS"];
        } else {
            return ["error" => false, "link" => $link, "cookie" => $res['res']['cookie'], "city" => $finded_city, "new_date" => $finded_date, "message" => "For user \"$account->email\" with PAYED type which is for NOTIFICATIONS with TARGET date \"$account->date\" was found new EARLIER date as \"$finded_date\" at the city $finded_city"];
        }
    }

    public
    function bookFirstPayedUserWithDateBefore($date, $maxCountRequests)
    {
        $accounts = DB::table('accounts')
            ->whereRaw("count_requests < $maxCountRequests AND count_blocked < 2 AND booked=0 AND paid_type = 'paid' AND date > '$date' AND (finded_date is null or finded_date > '$date')")
            ->orderByRaw('ISNULL(priority), priority ASC')
            ->get();

        if (count($accounts) < 1) return;

        $accounts_to_send = [];
        foreach ($accounts as $obj_account) {
            $accounts_to_send[] = ["id" => $obj_account->id, "priority" => $obj_account->priority];
            var_dump("checker to: " . $obj_account->id);
        }
        $this->generateControllerTask(["accounts" => $accounts_to_send], "checker");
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
        $time = strtotime($this->start_time . ' ' . $next_time);
        var_dump("start: ", $this->start_time);
        var_dump("next_time: ", $next_time);
        var_dump("time: ", date('Y-m-d H:i:s', $time));

        $account->next_start_time = date('Y-m-d H:i:s', $time);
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
        $need_to_deactivate_proxy = true;
        if (is_null($account_id)) {
            $account = Account::where("active_now", true)->first();
            if (!$account) {
                $account = $this->getFirstAccount();
            }
            if (!$account) {
                $need_to_deactivate_proxy = false;
                $this->mainProxyDeactivate();
                return false;
            }
        } else {
            $account = Account::where("id", $account_id)->first();
        }

        $this->setActiveAccount($account);

        try {
            if (is_null($account->time_prev_reset_request_count)) $account->time_prev_reset_request_count = date('Y-m-d H:i:s');

            $maxCountRequests = intval(StaticModel::where("key", "Max count requests")->first()->value);
            if ($maxCountRequests < $account->count_requests) {
                $block_time = 1;
                $this->changeActiveAccount($account, "+$block_time hour");
                $this->sendMessageDevBot("User $account->email spend all hour requests. User will wait for $block_time hours!");
                $account->fetching_now = false;
                $account->save();
                $this->mainProxyDeactivate();
                return true;
            }

            var_dump("Searcher: " . $account->id);

            $res = $this->main($account);
            $this->mainProxyDeactivate();
            $need_to_deactivate_proxy = false;

            var_dump("Searcher. Account id: $account->id. Res: ", $res);

            $account->fetching_now = false;
            $account->save();

            if ($res["error"]) {
                $this->saveErrorLog($account->id, $account->email, $res["message"], $this->start_time);
            } else {
                $this->saveSuccessLog($account->id, $account->email, $res["new_date"], $res["city"], $this->start_time);
            }

            if (is_array($res) && array_key_exists("cookie", $res) && array_key_exists("link", $res)) {
                $this->saveCookieAndLinkForAccount($account, $res["cookie"], $res["link"]);
            }

            if (!$res["error"] && array_key_exists("message", $res)) $this->sendMessageBot($res["message"] . " Proxy: $this->selected_proxy");

            if (array_key_exists("new_date", $res)) {
                $this->bookFirstPayedUserWithDateBefore($res["new_date"], $maxCountRequests);
            }

            $changed = $this->changeUserStatusByRes($res, $account, $maxCountRequests, true);
            if (!$changed) $this->changeActiveAccount($account);
            return true;
        } catch (\Exception $e) {
            var_dump("Error: ", $e);
            $this->unpredictableError($account, $e, $this->start_time, "Searcher", $need_to_deactivate_proxy);
            return true;
        }
    }
}
