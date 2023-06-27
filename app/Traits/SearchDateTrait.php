<?php

namespace App\Traits;

use App\Models\Account;
use App\Models\StaticModel;
use App\Models\Statistic;
use Illuminate\Support\Facades\DB;

trait SearchDateTrait
{
    use TelegramTrait;
    use SiteOperationsTrait;

    public $block_time = null;
    public $max_count_requests = null;
    public $count_visited = null;

    public function bindConstants()
    {
        $this->block_time = StaticModel::where("key", "Timeout for a blocked account")->first()->value;
        $this->max_count_requests = intval(StaticModel::where("key", "Max count requests")->first()->value);
        $this->count_visited = StaticModel::where("key", "Number of visits by paid users")->first()->value;

    }

    public function unpaidUsersAlgorithm($appointment_info, $account)
    {
        $cookie = $appointment_info['cookie'];
        $link = $appointment_info['link'];

        $fourthResult = $this->unpaidContinueActionInfo($cookie, $link);
        if (!$fourthResult) return ["error" => true, "page" => "unpaid_continue_action_info"];

        $fifthResult = $this->paymentPageInfo($fourthResult['cookie'], $fourthResult['link']);
        if (!$fifthResult) return ["error" => true, "page" => "payment_page_info"];
        if ($fifthResult == "banned") return ["error" => true, "action_type" => "blocked", "type" => "unpaid"];

        $finded_res = ["cookie" => $fifthResult["cookie"], "link" => $fourthResult["link"], "date" => $fifthResult['date'], "city" => $fifthResult["city"]];
        return $this->onFindDateForUnpaid($finded_res, $account);
    }

    public function onFindDateForUnpaid($operation_res, $account)
    {
        $link = $operation_res['link'];
        $finded_date = $operation_res['date'];
        $finded_city = $operation_res['city'];

        $account->paid_type = "unpaid";
        $account->count_requests++;
        $account->save();

        $this->saveCookieAndLinkForAccount($account, $operation_res["cookie"], $link);
        $this->bookFirstPayedUserWithDateBefore($finded_date);

        return ["error" => false, "cookie" => $operation_res['cookie'], "link" => $link, "city" => $finded_city, "new_date" => $finded_date];
    }

    public function findFirstFreeDay($cookie, $link, $city_id, $days, $token, $target_date)
    {
        if (count($days) < 1) return false;

        $res_day = $this->dateFromDateObj($days[0]->date);
        foreach ($days as $day) {
            if (!$day->business_day) continue;
            $actual_day = $this->dateFromDateObj($day->date);
            $res_day = min($res_day, $actual_day);
        }

        if (strtotime($target_date) < $res_day)
            return ['day' => date('Y-m-d', $res_day), 'cookie' => $cookie];

        $times_result = $this->freeDayFreeTimes($cookie, $link, $city_id, date('Y-m-d', $res_day), $token);
        $cookie = $times_result["cookie"];
        $free_times = $times_result["times"]->available_times;

        if (count($free_times) > 0)
            return ['day' => date('Y-m-d', $res_day), 'times' => $free_times, 'cookie' => $cookie];

        unset ($days[date('Y-m-d', $res_day)]);
        $new_days = [];
        foreach ($days as $day) $new_days[] = $day;
        $days = $new_days;

        return $this->findFirstFreeDay($cookie, $link, $city_id, $days, $token, $target_date);
    }

    public
    function findBestDateForCity($cookie, $main_link, $token, $actual_city_id, $target_date)
    {
        $sixthResult = $this->freeDays($cookie, $main_link, $actual_city_id, $token);
        if (!$sixthResult || is_null($sixthResult['days']))
            return ["error" => true, "page" => "free_days"];

        $cookie = $sixthResult['cookie'];
        $finded = $this->findFirstFreeDay($cookie, $main_link, $actual_city_id, $sixthResult['days'], $token, $target_date);

        if (!$finded)
            return ["error" => true, "banned" => true];

        if (!array_key_exists("times", $finded))
            return ["cookie" => $finded['cookie'], "day" => $finded['day']];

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

    public
    function findBestDate($cookie, $actual_cities, $token, $account)
    {
        $main_link = $account->start_point_link;
        $target_city = $account->city;
        $target_date = $account->date;
        if (is_null($target_city)) {
            foreach ($actual_cities as $key => $actual_city) {
                $actual_city_id = $actual_city["id"];
                $sixthResult = $this->findBestDateForCity($cookie, $main_link, $token, $actual_city_id, $target_date);
                if (array_key_exists("error", $sixthResult) && $sixthResult["error"]) return $sixthResult;

                $actual_cities[$key]['day'] = $sixthResult['day'];
                $cookie = $sixthResult['cookie'];
                if (array_key_exists('time', $sixthResult)) $actual_cities[$key]['time'] = $sixthResult['time'];
            }
            usort($actual_cities, function ($a, $b) {
                return strtotime($a['day']) - strtotime($b['day']);
            });

            $finded = $actual_cities[0];
        } else {
            foreach ($actual_cities as $actual_city) {
                if ($this->getCity($actual_city["name"]) != $this->getCity($target_city)) continue;
                $finded = $actual_city;
                $res = $this->findBestDateForCity($cookie, $main_link, $token, $actual_city['id'], $target_date);
                if (array_key_exists("error", $res) && $res["error"]) return $res;

                $cookie = $res['cookie'];
                $finded['day'] = $res['day'];
                if (array_key_exists('time', $res)) $finded['time'] = $res['time'];
            }
        }

        if (!isset($finded)) return ["error" => true, "page" => "city_info_error"];

        $new_url = explode('/times', $main_link)[0];
        $res = ['cookie' => $cookie, 'link' => $new_url, "date" => $finded['day'], 'city_id' => $finded['id'], 'city' => $finded['name'], 'token' => $token];
        if (array_key_exists('time', $finded)) $res['time'] = $finded['time'];
        return $res;
    }

    public
    function paidUsersAlgorithm($appointment_info, $account, $saved_schedule_before = false)
    {
        $saved_schedule = false;
        $schedule_type = $appointment_info['schedule_type'];
        $cookie = $appointment_info['cookie'];
        $link = $appointment_info['link'];
        $appointment_time = $appointment_info['appointment_time'];

        if (!$saved_schedule_before) {
            if ($schedule_type) {
                $saved_schedule = true;
                if ($appointment_time) $account->appointment_time = $appointment_time;
                $account->schedule_type = $schedule_type;
            }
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

        $data = [
            "cookie" => $fourthResult['cookie'],
            "link" => $fourthResult['link'],
            "schedule_type" => $schedule_type,
            "appointment_time" => $appointment_time,
        ];

        $res = $this->paidUsersAlgorithmFromAppointmentPage($data, $account);
        if (is_array($res)) $res["saved_schedule"] = $saved_schedule;
        return $res;
    }

    public
    function paidUsersAlgorithmFromAppointmentPage($data, $account)
    {
        $cookie = $data['cookie'];
        $main_link = $data['link'];
        $schedule_type = $data['schedule_type'];
        $appointment_time = $data['appointment_time'];

        $fifthResult = $this->appointmentPageInfo($cookie, $main_link);
        if (!$fifthResult)
            return ["error" => true, "page" => "appointment_page_info"];

        if (strpos($main_link, 'continue') !== false) $main_link = str_replace('continue', 'appointment', $main_link);

        $this->saveCookieAndLinkForAccount($account, $fifthResult["cookie"], $main_link);
        $account->saved_login_details = json_encode(['cities' => $fifthResult["cities"], 'token' => $fifthResult["token"]]);
        $account->save();

        $data = [
            "schedule_type" => $schedule_type,
            "appointment_time" => $appointment_time,
            "cookie" => $fifthResult["cookie"],
            "cities" => $fifthResult["cities"],
            "token" => $fifthResult["token"]
        ];

        return $this->paidUsersAlgorithmFromBestTime($data, $account);
    }

    public
    function paidUsersAlgorithmFromBestTime($data, $account)
    {
        $schedule_type = $data["schedule_type"];
        $appointment_time = $data["appointment_time"];
        $cookie = $data['cookie'];
        $actual_cities = $data['cities'];
        $token = $data['token'];

        $res = null;
        for ($i = 0; $i < $this->count_visited; $i++) {
            $iteration_res = $this->findBestDate($cookie, $actual_cities, $token, $account);

            $iteration_res["appointment_time"] = $appointment_time;
            $iteration_res["schedule_type"] = $schedule_type;

            if (array_key_exists("banned", $iteration_res) && $iteration_res['banned'])
                return ["error" => true, /*"show_client" => true,*/ "action_type" => "blocked", "type" => "paid"];

            if (array_key_exists("error", $iteration_res) && $iteration_res["error"]) {
                if (array_key_exists("message", $iteration_res))
                    return ["error" => true, /*"show_client" => true,*/ "message" => $iteration_res['message']];

                if (array_key_exists("page", $iteration_res))
                    return ["error" => true, "page" => $iteration_res['page']];
            }

            $res = $this->onFindDateForPaid($iteration_res, $account);
            if ($account->count_requests >= $this->max_count_requests) break;
            if (array_key_exists("message", $res)) break;
        }
        return $res;
    }

    public
    function onFindDateForPaid($operation_res, $account)
    {
        $finded_date = $operation_res['date'];
        if (array_key_exists("time", $operation_res)) $finded_date = $finded_date . " " . $operation_res['time'];
        $finded_city = $operation_res['city'];

        $res = [
            "error" => false,
            "cookie" => $operation_res['cookie'],
            "city" => $finded_city,
            "new_date" => $finded_date
        ];

        if (strtotime($account->date) < strtotime($finded_date) || !array_key_exists("time", $operation_res)) return $res;
        if (!is_null($account->finded_date) && (strtotime($finded_date) >= strtotime($account->finded_date))) return $res;

        $date = $account->finded_date;
        $prev_date = $account->finded_date;
        $prev_city = $account->finded_city;
        $prev_schedule = $account->schedule_type;
        $account->finded_date = $finded_date;
        $account->finded_city = $finded_city;
        $account->count_requests++;

        if (!$account->booked) {
            $res["booked"] = true;

            $account->booked = true;
            $account->schedule_type = "reschedule";

            try {
                $this->saveNewDate($operation_res['cookie'], $operation_res['link'], $operation_res['date'], $operation_res['time'], $operation_res['city_id'], $operation_res['token']);
            } catch (\Exception $e) {
                $account->finded_date = $prev_date;
                $account->finded_city = $prev_city;
                $account->booked = false;
                $account->schedule_type = $prev_schedule;
                $account->save();
                throw $e;
            }
            $message = "For user \"$account->email\" with PAYED type and status BOOKING for TARGET date as \"$account->date\" was made a BOOKING for EARLIER date \"$finded_date\" at the city $finded_city and this user has been changed his status to NOTIFICATIONS";
        } else {
            $message = !is_null($date) ?
                "For user \"$account->email\" with PAYED status which is for NOTIFICATIONS with TARGET date \"$account->date\" was found new EARLIER date as \"$finded_date\" at the city $finded_city. Previous: $date"
                :
                "For user \"$account->email\" with PAYED type which is for NOTIFICATIONS with TARGET date \"$account->date\" was found new date as \"$finded_date\" at the city $finded_city";
        }

        $account->save();

        $res["message"] = $message;
        $res["show_client"] = true;
        return $res;
    }

    public
    function findDateMainAlgorythm($appointments_info, $account)
    {
        $appointments = $appointments_info["appointments"];
        $res = null;

        $saved_schedule_info = false;
        foreach ($appointments as $appointment) {
            if ($appointment['paid']) {
                $appointment_info = [
                    'cookie' => $appointments_info['cookie'],
                    'link' => $appointment['link'],
                    'schedule_type' => $appointment["schedule_type"],
                    'appointment_time' => $appointment["appointment_time"] ?? null
                ];
                $res = $this->paidUsersAlgorithm($appointment_info, $account, $saved_schedule_info);
                $saved_schedule_info = $res["saved_schedule"];
            } else {
                $appointment_info = ['cookie' => $appointments_info['cookie'], 'link' => $appointment['link']];
                $res = $this->unpaidUsersAlgorithm($appointment_info, $account);
                break;
            }
        }
        return $res;
    }

    function updateCookiesForPaid($account)
    {
        $saved_login_details = json_decode($account->saved_login_details, true);
        $actual_cities = $saved_login_details["cities"];
        $token = $saved_login_details["token"];

        try {
            if (is_null($account->cookie)) throw new \Exception("401 unauthorized");
            $cookie = $this->cookieJarFromJson($account->cookie);
            $res = $this->findBestDate($cookie, $actual_cities, $token, $account);
        } catch (\Exception $e) {
            if (!str_contains(strtolower($e->getMessage()), "401 unauthorized"))
                return ["error" => true, 'type' => "unpredictable", "message" => $e->getMessage()];

            $this->sendMessageDevBot("Cookies error: $account->email");
            $res_getting_form = $this->signInFormInfo();
            if (!$res_getting_form)
                return ["error" => true, /*"show_client" => true, */ 'type' => "unpredictable", "message" => "Problem with accessing the site (make sure the site is working). User: $account->email"];

            $res = $this->signIn($res_getting_form["cookie"], $res_getting_form["token"], $account->email, $account->password);
            if (!$res) return ["error" => true, 'type' => "unpredictable", "message" => "Problem with accessing the account (make sure that the login and password match). User: $account->email"];

            $cookie = $res["cookie"];
            $res = $this->findBestDate($cookie, $actual_cities, $token, $account);
        }

        if (isset($res) && is_array($res)) {
            if (array_key_exists("banned", $res) && $res["banned"])
                return ["error" => true, /*"show_client" => true,*/ "action_type" => "blocked", "type" => "paid"];

            if (array_key_exists("error", $res) && $res["error"]) {
                if (array_key_exists("message", $res))
                    return ["error" => true, /*"show_client" => true,*/ "message" => $res['message']];

                if (array_key_exists("page", $res))
                    return ["error" => true, "page" => $res['page']];
            }

            $res["appointment_time"] = $account->appointment_time;
            $res["schedule_type"] = $account->schedule_type;

            if (array_key_exists("cookie", $res)) {
                $account->cookie = $this->convertCookieToJson($res["cookie"]);
                $account->save();
            }

            $res = $this->onFindDateForPaid($res, $account);
        }
        return $res ?? [];
    }

    public
    function main($account)
    {
        $res = null;
        if ($account->paid_type == "unpaid" && !is_null($account->cookie)) {
            try {
                $cookieJar = $this->cookieJarFromJson($account->cookie);
                $payment_page_res = $this->paymentPageInfo($cookieJar, $account->start_point_link);

                if (!$payment_page_res) {
                    $res = null;
                } else {
                    if ($payment_page_res == "banned") return ["error" => true, "action_type" => "blocked", "type" => "unpaid"];

                    $payment_page_res = ["cookie" => $payment_page_res["cookie"], "link" => $payment_page_res["link"],
                        "date" => $payment_page_res['date'], "city" => $payment_page_res["city"]];
                    $res = $this->onFindDateForUnpaid($payment_page_res, $account);
                }

            } catch (\Exception $e) {
                var_dump("use saved cookie point error: ", $e->getMessage());
                $res = null;
            }
        }

        if ($account->paid_type == "paid" && !is_null($account->start_point_link) && !is_null($account->cookie) && !is_null($account->saved_login_details)) {
            try {
                var_dump(1);
                if($account->turbo_mode_duration_hours==0){
                    var_dump(11);
                    $firstResult = $this->signInFormInfo();
                    if (!$firstResult)
                        return ["error" => true, "show_client" => true, 'type' => "unpredictable", "message" => "Problem with accessing the site (make sure the site is working). User: $account->email"];

                    $secondResult = $this->signIn($firstResult['cookie'], $firstResult['token'], $account->email, $account->password);
                    if (!$secondResult) {
                        //$this->sendMessageUserBot("Problem with accessing the account (make sure that the login and password match). User: $account->email");
                        return ["error" => true, 'type' => "unpredictable", "message" => "Problem with accessing the account (make sure that the login and password match). User: $account->email"];
                    }

                    $data = json_decode($account->saved_login_details, true);
                    $data["schedule_type"] = $account->schedule_type;
                    $data["appointment_time"] = $account->appointment_time;
                    $data["cookie"] = $secondResult['cookie'];
                    //$data["cookie"] = $this->cookieJarFromJson($account->cookie);
                    $res = $this->paidUsersAlgorithmFromBestTime($data, $account);
                }else {
                    var_dump(12);
                    $res = $this->updateCookiesForPaid($account);
                }
            } catch (\Exception $e) {
                var_dump("use saved link point error: ", $e->getMessage());
                $res = null;
            }
        }

        if (!$res) {
            var_dump(2);
            $firstResult = $this->signInFormInfo();
            if (!$firstResult)
                return ["error" => true, /*"show_client" => true,*/ 'type' => "unpredictable", "server_blocked" => true, "message" => "Problem with accessing the site (make sure the site is working). User: $account->email"];

            $secondResult = $this->signIn($firstResult['cookie'], $firstResult['token'], $account->email, $account->password);
            if (!$secondResult) {
                return ["error" => true, /*"show_client" => true,*/ 'type' => "unpredictable", "server_blocked" => true, "message" => "Problem with accessing the account (make sure that the login and password match). User: $account->email"];
            }

            $thirdResult = $this->accountPageInfo($secondResult['cookie']);
            if (is_array($thirdResult) && array_key_exists("error", $thirdResult)) {
                if ($thirdResult["error_type"] == "inactive") {
                    return ["error" => true, /*"show_client" => true,*/ 'type' => "unpredictable", "message" => "The site made the account $account->email inactive"];
                }
            }

            if (!$thirdResult || !array_key_exists("appointments", $thirdResult))
                return ["error" => true, 'type' => "unpredictable", "server_blocked" => true, "message" => "Problem with accessing the site (make sure the site is working). User: $account->email"];

            if (count($thirdResult["appointments"]) < 1)
                return ["error" => true, 'type' => "unpredictable", /*"show_client" => true,*/ "message" => "No appointments were found for the account $account->email"];

            $res = $this->findDateMainAlgorythm($thirdResult, $account);
        }
        return $res;
    }

    public
    function bookFirstPayedUserWithDateBefore($date)
    {
        $accounts = DB::table('accounts')
            ->whereRaw("count_requests < $this->max_count_requests AND count_blocked < 2 AND booked=0 AND paid_type = 'paid' AND date > '$date' AND (finded_date is null or finded_date > '$date')")
            ->orderByRaw('ISNULL(priority), priority ASC')
            ->get();

        if (count($accounts) < 1) return;

        $accounts_to_send = [];
        foreach ($accounts as $key => $obj_account) {
            $accounts_to_send[] = ["id" => $obj_account->id, "priority" => $obj_account->priority];
        }

        var_dump($accounts_to_send);

        $this->generateControllerTask(["accounts" => $accounts_to_send], "checker");
    }

    private
    function changeActiveAccount($account, $next_time = null)
    {
        if (is_null($next_time)) {
            if ($account->paid_type != "paid" || $account->booked) {
                $next_time = $this->defaultBlockedSessionTime();
                $time = strtotime($this->start_time . ' ' . $next_time);
                $account->next_start_time = date('Y-m-d H:i:s', $time);
            }
        } else {
            $time = strtotime($this->start_time . ' ' . $next_time);
            $account->next_start_time = date('Y-m-d H:i:s', $time);
        }

        $account->finish_activity = date('Y-m-d H:i:s');
        $account->save();
    }

    private
    function changeUserStatusByRes($res, $account, $need_to_change = false)
    {
        $statistic = Statistic::where("id", ">", "-1")->firstOrNew();
        $changed = false;

        if ($res["error"]) {
            if (array_key_exists('type', $res) && $res['type'] == "unpredictable") {
                $changed = true;
                if ($need_to_change) $this->changeActiveAccount($account);
            }

            if (array_key_exists('server_blocked', $res) && $res["server_blocked"]) {
                $statistic->count_blocked = $statistic->count_blocked + 1;
                if ($statistic->count_blocked >= 10 || $statistic->count_blocked >= Account::where("id", ">", "-1")->count()) {
                    $statistic->unblocked_time = date('Y-m-d H:i:s', strtotime('+10 minute'));
                    $this->sendMessageDevBot("It looks like the site is down, if not please report the error to the developer");
                }
            } else {
                $statistic->count_blocked = 0;
            }

            if (array_key_exists('action_type', $res) && $res['action_type'] == "blocked") {
                $account->count_blocked++;
                if ($account->count_blocked >= 2) {
                    $changed = true;

                    //if ($res['type'] == "paid") $this->sendMessageUserBot($res["message"]);

                    if ($need_to_change) $this->changeActiveAccount($account, "+$this->block_time hour");
                }
            }
        } else {
            $account->count_blocked = 0;
            $statistic->count_blocked = 0;
        }

        if (!$res['error'] && $account->count_requests >= $this->max_count_requests) {
            $block_time = 1;
            if ($need_to_change) $this->changeActiveAccount($account, "+$block_time hour");
            $changed = true;
            if ($account->paid_type === "paid") $this->sendMessageDevBot("Paid account $account->email spend all hours requests");
        }

        $account->save();
        $statistic->save();
        return $changed;
    }

    public function logByRes($res, $account)
    {
        $error = $this->generateErrorMessage($res, $account->email);
        $mode_type = ($account->paid_type == "paid" && $account->turbo_mode_duration_hours > 0 && $account->normal_mode == 0) ? "turbo" : "normal";
        var_dump($mode_type);
        if ($error) {
            $this->saveErrorLog($account->id, $account->email, $error, $this->start_time, $mode_type);
            $res["message"] = $error;
        } else {
            $this->saveSuccessLog($account->id, $account->email, $res["new_date"], $res["city"], $this->start_time, $mode_type);
        }
    }

    public function sendMessageByRes($res)
    {
        if (array_key_exists("message", $res)) {
            $proxy_ip = $this->selected_proxy ? $this->selected_proxy['ip'] : "server proxy";
            if (array_key_exists("show_client", $res) && $res["show_client"]) {
                $this->sendMessageBot($res["message"]);
            } else {
                $this->sendMessageDevBot($res["message"] . " Proxy: " . $proxy_ip);
            }
        }
    }

    public function base($account_id)
    {
        $account = $this->onSelectAccount($account_id);
        if (!$account) return false;

        try {
            if (is_null($account->time_prev_reset_request_count)) $account->time_prev_reset_request_count = date('Y-m-d H:i:s');

            if ($this->max_count_requests < $account->count_requests) {
                $block_time = 1;
                $this->changeActiveAccount($account, "+$block_time hour");
                $this->sendMessageDevBot("User $account->email spend all hour requests. User will wait for $block_time hours!");
                $account->fetching_now = false;
                $account->save();
                return true;
            }

            var_dump("Searcher: " . $account->id);

            $res = $this->main($account);
            $account->fetching_now = false;
            $account->save();

            $this->logByRes($res, $account);
            $this->sendMessageByRes($res);

            $changed = $this->changeUserStatusByRes($res, $account, true);
            if (!$changed) $this->changeActiveAccount($account);
            return $res;
        } catch (\Exception $e) {
            var_dump("Error: ", $e);
            $this->unpredictableError($account, $e, $this->start_time, "Searcher");
            return true;
        }

    }
}
