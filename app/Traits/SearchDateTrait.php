<?php

namespace App\Traits;

use App\Models\Account;
use App\Models\StaticModel;
use App\Models\Statistic;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Mockery\Exception;
use App\Exceptions\Exception502;

trait SearchDateTrait
{
    use TelegramTrait;
    use SiteOperationsTrait;

    public $account = null;
    public $event_type = null;

    public function unpaidUsersAlgorithm($appointment_info)
    {
        $cookie = $appointment_info['cookie'];
        $link = $appointment_info['link'];

        $fourthResult = $this->unpaidContinueActionInfo($cookie, $link);
        if (!$fourthResult) return ["error" => true, "page" => "unpaid_continue_action_info"];

        $fifthResult = $this->paymentPageInfo($fourthResult['cookie'], $fourthResult['link']);
        if (!$fifthResult) return ["error" => true, "page" => "payment_page_info"];
        if ($fifthResult == "banned") return ["error" => true, "action_type" => "blocked", "type" => "unpaid"];

        $finded_res = ["cookie" => $fifthResult["cookie"], "link" => $fourthResult["link"], "date" => $fifthResult['date'], "city" => $fifthResult["city"]];
        return $this->onFindDateForUnpaid($finded_res);
    }

    public function onFindDateForUnpaid($operation_res)
    {
        $account = $this->account;
        $link = $operation_res['link'];
        $finded_date = $operation_res['date'];
        $finded_city = $operation_res['city'];

        $account->paid_type = "unpaid";
        $account->count_requests++;
        $account->save();

        $this->saveCookieAndLinkForAccount($operation_res["cookie"], $link);
        $this->bookFirstPayedUserWithDateBefore($finded_date);
        var_dump("Sended: " . date("Y-m-d H:i:s", time()));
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
    function findBestDate($cookie, $actual_cities, $token)
    {
        $account = $this->account;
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
    function paidUsersAlgorithm($appointment_info, $saved_schedule_before = false)
    {
        $account = $this->account;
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

        $res = $this->paidUsersAlgorithmFromAppointmentPage($data);
        if (is_array($res)) $res["saved_schedule"] = $saved_schedule;
        return $res;
    }

    public
    function paidUsersAlgorithmFromAppointmentPage($data)
    {
        $account = $this->account;
        $cookie = $data['cookie'];
        $main_link = $data['link'];
        $schedule_type = $data['schedule_type'];
        $appointment_time = $data['appointment_time'];

        $fifthResult = $this->appointmentPageInfo($cookie, $main_link);
        if (!$fifthResult)
            return ["error" => true, "page" => "appointment_page_info"];

        if (strpos($main_link, 'continue') !== false) $main_link = str_replace('continue', 'appointment', $main_link);

        $this->saveCookieAndLinkForAccount($fifthResult["cookie"], $main_link);
        $account->saved_login_details = json_encode(['cities' => $fifthResult["cities"], 'token' => $fifthResult["token"]]);
        $account->save();

        $data = [
            "schedule_type" => $schedule_type,
            "appointment_time" => $appointment_time,
            "cookie" => $fifthResult["cookie"],
            "cities" => $fifthResult["cities"],
            "token" => $fifthResult["token"]
        ];

        return $this->paidUsersAlgorithmFromBestTime($data);
    }

    public
    function paidUsersAlgorithmFromBestTime($data)
    {
        $account = $this->account;
        $schedule_type = $data["schedule_type"];
        $appointment_time = $data["appointment_time"];
        $cookie = $data['cookie'];
        $actual_cities = $data['cities'];
        $token = $data['token'];

        $res = null;
        for ($i = 0; $i < $this->count_visited; $i++) {
            $iteration_res = $this->findBestDate($cookie, $actual_cities, $token);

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

            $res = $this->onFindDateForPaid($iteration_res);
            if ($account->count_requests >= $this->max_count_requests) break;
            if (array_key_exists("message", $res)) break;
        }
        return $res;
    }

    private $max_count_booking_tries = 3;


    public
    function onFindDateForPaid($operation_res)
    {
        $account = $this->account;
        $finded_date = $operation_res['date'];
        if (array_key_exists("time", $operation_res)) $finded_date = $finded_date . " " . $operation_res['time'];
        $finded_city = $operation_res['city'];

        $res = [
            "error" => false,
            "cookie" => $operation_res['cookie'],
            "city" => $finded_city,
            "new_date" => $finded_date
        ];

        $account->count_requests++;
        $account->save();

        if (strtotime($account->date) < strtotime($finded_date) || !array_key_exists("time", $operation_res)) return $res;
        if (!is_null($account->finded_date) && (strtotime($finded_date) >= strtotime($account->finded_date))) return $res;

        $date = $account->finded_date;
        $prev_date = $account->finded_date;
        $prev_city = $account->finded_city;
        $prev_schedule = $account->schedule_type;
        $account->finded_date = $finded_date;
        $account->finded_city = $finded_city;

        if (!$account->booked) {
            $res["booked"] = true;

            $account->booked = true;
            $account->schedule_type = "reschedule";

            try {
                $count_tries = 0;
                var_dump($operation_res['cookie'], $operation_res['link'], $operation_res['date'], $operation_res['time'], $operation_res['city_id'], $operation_res['token'], $account->email);
                $success_booked = $this->saveNewDate($operation_res['cookie'], $operation_res['link'], $operation_res['date'], $operation_res['time'], $operation_res['city_id'], $operation_res['token'], $account->email);

                /*do {
                    $success_booked = $this->saveNewDate($operation_res['cookie'], $operation_res['link'], $operation_res['date'], $operation_res['time'], $operation_res['city_id'], $operation_res['token'], $account->email);
                    $count_tries++;
                    if (!$success_booked) $this->saveErrorLog($this->account . " was tried to booked but it was redirected to the appointment page so there was an attempt to log in again. Field tries $count_tries", $this->getAccountMode($this->account));
                } while (!$success_booked || $count_tries < $this->max_count_booking_tries);*/

                if (!$success_booked)
                    throw new Exception("When booking, you were redirected to the appointment page, but the booking was not completed. Field tries 2");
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
    function findDateMainAlgorythm($appointments_info)
    {
        $account = $this->account;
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
                $res = $this->paidUsersAlgorithm($appointment_info, $saved_schedule_info);
                $saved_schedule_info = $res["saved_schedule"];
            } else {
                $appointment_info = ['cookie' => $appointments_info['cookie'], 'link' => $appointment['link']];
                $res = $this->unpaidUsersAlgorithm($appointment_info);
                break;
            }
        }
        return $res;
    }

    function updateCookiesForPaid()
    {
        $account = $this->account;
        $saved_login_details = json_decode($account->saved_login_details, true);
        $actual_cities = $saved_login_details["cities"];
        $token = $saved_login_details["token"];

        try {
            if (is_null($account->cookie)) throw new \Exception("401 unauthorized");
            $cookie = $this->cookieJarFromJson($account->cookie);
            $res = $this->findBestDate($cookie, $actual_cities, $token);
        } catch (\Exception $e) {
            if (!str_contains(strtolower($e->getMessage()), "401 unauthorized"))
                return ["error" => true, 'type' => "unpredictable", "message" => "12" . $e->getMessage()];

            $this->sendMessageDevBot("Cookies error: $account->email");
            $res_getting_form = $this->signInFormInfo();
            if (!$res_getting_form)
                return ["error" => true, /*"show_client" => true, */ 'type' => "unpredictable", "message" => "Problem with accessing the site (make sure the site is working). User: $account->email"];

            $res = $this->signIn($res_getting_form["cookie"], $res_getting_form["token"], $account->email, $account->password);
            if (!$res) return ["error" => true, 'type' => "unpredictable", "message" => "Problem with accessing the account (make sure that the login and password match). User: $account->email"];

            $cookie = $res["cookie"];
            $res = $this->findBestDate($cookie, $actual_cities, $token);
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

            $res = $this->onFindDateForPaid($res);
        }
        return $res ?? [];
    }

    public
    function main()
    {
        $account = $this->account;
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
                    $res = $this->onFindDateForUnpaid($payment_page_res);
                }
            } catch (Exception502 $e) {
                throw new Exception502($e->getMessage());
            } catch (\Exception $e) {
                $this->saveErrorLog("Unpaid user error before full restart: " . $e->getMessage(), $this->getAccountMode($this->account));
                var_dump("use saved cookie point error: ", $e->getMessage());
                $res = null;
            }
        }

//        if ($account->paid_type == "paid" && !is_null($account->start_point_link) && !is_null($account->cookie) && !is_null($account->saved_login_details)) {
//            try {
//                if ($account->turbo_mode_duration_hours == 0) {
//                    $firstResult = $this->signInFormInfo();
//                    if (!$firstResult)
//                        return ["error" => true, "show_client" => true, 'type' => "unpredictable", "message" => "Problem with accessing the site (make sure the site is working). User: $account->email"];
//
//                    $secondResult = $this->signIn($firstResult['cookie'], $firstResult['token'], $account->email, $account->password);
//                    if (!$secondResult) {
//                        //$this->sendMessageUserBot("Problem with accessing the account (make sure that the login and password match). User: $account->email");
//                        return ["error" => true, 'type' => "unpredictable", "message" => "Problem with accessing the account (make sure that the login and password match). User: $account->email"];
//                    }
//
//                    $data = json_decode($account->saved_login_details, true);
//                    $data["schedule_type"] = $account->schedule_type;
//                    $data["appointment_time"] = $account->appointment_time;
//                    $data["cookie"] = $secondResult['cookie'];
//                    //$data["cookie"] = $this->cookieJarFromJson($account->cookie);
//                    $res = $this->paidUsersAlgorithmFromBestTime($data);
//                } else {
//                    $res = $this->updateCookiesForPaid();
//                }
//            } catch (Exception502 $e) {
//                throw new Exception502($e->getMessage());
//            } catch (\Exception $e) {
//                $this->saveErrorLog("Paid user error before full restart: " . $e->getMessage(), $this->getAccountMode($this->account));
//                var_dump("use saved link point error: ", $e->getMessage());
//                $res = null;
//            }
//        }

        if (!$res) {
            $firstResult = $this->signInFormInfo();
            if (!$firstResult)
                return ["error" => true, /*"show_client" => true,*/ 'type' => "unpredictable", "server_blocked" => true, "message" => "Problem with accessing the site (make sure the site is working). User: $account->email"];

            $secondResult = $this->signIn($firstResult['cookie'], $firstResult['token'], $account->email, $account->password);
            if (!$secondResult) {
                return ["error" => true, /*"show_client" => true,*/ 'type' => "unpredictable", "server_blocked" => true, "message" => "Problem with accessing the account (make sure that the login and password match). User: $account->email"];
            }

            $thirdResult = $this->accountPageInfo($secondResult['cookie']);

            if (is_array($thirdResult) && array_key_exists("error", $thirdResult)) {
                if ($thirdResult["error_type"] == "inactive")
                    return ["error" => true, /*"show_client" => true,*/ 'type' => "inactive", "message" => "The site made the account $account->email inactive"];

                if ($thirdResult["error_type"] == "signin_page")
                    return ["error" => true, /*"show_client" => true,*/ 'type' => "inactive", "message" => "Problem with accessing the account (make sure that the login and password match). User: $account->email"];
            }

            if (!$thirdResult || !array_key_exists("appointments", $thirdResult))
                return ["error" => true, 'type' => "unpredictable", "server_blocked" => true, "message" => "Problem with accessing the site (make sure the site is working). User: $account->email"];

            if (count($thirdResult["appointments"]) < 1)
                return ["error" => true, 'type' => "unpredictable", /*"show_client" => true,*/ "message" => "No appointments were found for the account $account->email", "no_appointments" => true];

            $res = $this->findDateMainAlgorythm($thirdResult);
        }
        return $res;
    }

    public
    function bookFirstPayedUserWithDateBefore($date)
    {
        $statistic = Statistic::where("id", ">", 0)->first();
        if ($statistic->prev_available_date_changed == $date) {
            //$this->withoutAccountsError("The check was not started because the previous date is the same as the new one $date");
            return;
        }

        $current_date = Carbon::now();
        $compare_date = Carbon::createFromFormat('Y-m-d', $date);
        if ($current_date->gte($compare_date)) return;

        $time_available_date_changed = date('Y-m-d H:i:s');
        $statistic->prev_available_date_changed = $date;
        $statistic->time_available_date_changed = $time_available_date_changed;
        $statistic->save();

        $relevant_date_accounts = DB::table('accounts')
            ->where("paid_type", "paid")
            ->where("date", ">", $date)
            ->orderByRaw('ISNULL(priority), priority ASC')
            ->get();

        $accounts = [];
        $account_email_list = [];

        foreach ($relevant_date_accounts as $account) {
            $res_checking = $this->checkAccountToBookingBeforeTrying($account, $date);
            if (!$res_checking) {
                var_dump($account->id, $res_checking);
                continue;
            }

            if ($account->deactivated_on_site) {
                $this->saveNowStartedError("Account: $account->email was not start checking because the site made it inactive", $this->getAccountMode($account), $account);
                continue;
            }

            if ($account->next_start_time > date('Y-m-d H:i:s')) {
                $this->saveNowStartedError("'Next start time' higher than now. Account: $account->email", $this->getAccountMode($account), $account);
                continue;
            }

            $accounts[] = $account;
            $account_email_list[] = $account->email;
        }

        $count_accounts = count($accounts);

        if ($count_accounts < 1) return;

        $emails = implode(", ", $account_email_list);
        $this->sendMessageBot("Book date was found for $count_accounts accounts($emails). Date $date");

        $accounts_to_send = [];
        foreach ($accounts as $key => $obj_account) {
            var_dump("Checker started: ", $obj_account->id);
            $accounts_to_send[] = ["id" => $obj_account->id, "priority" => $obj_account->priority];
        }

        $triggered_id = $this->account ? $this->account->id : null;
        $this->generateControllerTask(["accounts" => $accounts_to_send, "triggered_id" => $triggered_id, "triggered_date" => $date, "start_date" => date('Y-m-d H:i:s'), "time_available_date_changed" => $time_available_date_changed], "checker");
    }

    private function changeUserStatusByRes($res)
    {
        $statistic = Statistic::where("id", ">", "-1")->firstOrNew();
        $account = $this->account;

        if ($res["error"]) {
            /*if (array_key_exists('type', $res) && $res['type'] == "unpredictable") {
                $this->changeActiveAccount($account);
            }*/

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
                if ($account->count_blocked >= 2) $this->changeActiveAccount($account, $this->start_time, "+$this->block_time hour");
            }

            if (array_key_exists('type', $res) && $res['type'] == "inactive") $account->deactivated_on_site = true;
            if (array_key_exists('no_appointments', $res) && $res["no_appointments"]) $this->changeActiveAccount($account, $this->start_time, "+12 hour");
        } else {
            $account->count_blocked = 0;
            $statistic->count_blocked = 0;
        }

        $account->save();
        $statistic->save();
    }

    public function logByRes($res)
    {
        $account = $this->account;
        $error = $this->generateErrorMessage($res, $account->email);
        $mode_type = ($account->paid_type == "paid" && $account->turbo_mode_duration_hours > 0 && $account->normal_mode == 0) ? "turbo" : "normal";
        if ($error) {
            $this->saveErrorLog($error, $mode_type);
            $res["message"] = $error;
        } else {
            $this->saveSuccessLog($res["new_date"], $res["city"], $mode_type);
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

    public function base()
    {
        $account = $this->account;
        if (!$account) return true;

        $this->setMaxRequestTimeByAccountType($account->paid_type);
        if (!isset($this->start_time)) $this->start_time = date("Y-m-d H:i:s", time());

        if ($account->count_requests >= $this->max_count_requests) {
            $block_time = 1;
            $this->changeActiveAccount($account, $this->start_time, "+$block_time hour");
            $this->sendMessageDevBot("User $account->email spend all hour requests. User will wait for $block_time hours!");
            $this->saveNowStartedError("Account $account->email has spent all hours on requests, so the booking attempt was skipped", $this->getAccountMode($account), $account);
            $account->fetching_now = false;
            $account->save();
            return true;
        }

        var_dump("Base: " . $account->id);

        try {
            $res = $this->main();
            var_dump($res);
            $this->logByRes($res);
            $this->sendMessageByRes($res);
            $this->changeUserStatusByRes($res);

            return $res;
        } catch (Exception502 $e) {
            $proxy_ip = $this->selected_proxy ? $this->selected_proxy['ip'] : "server proxy";

            $account_id = $this->account->id;
            $account_email = $this->account->email;

            $message = "Error 502. Account(id $account_id) $account_email. Proxy $proxy_ip.";
            $this->saveErrorLog("$message Account was resended to contoller to restart operation with other proxy");
            $this->sendMessageDevBot($message);

            if ($this->event_type == "searcher") {
                $this->generateControllerTask(["account_id" => $account_id, "account_start_time" => date("Y-m-d H:i:s", time())], "searcher");
            } else if ($this->event_type == "checker") {
                $this->generateControllerTask(["accounts" => ["id" => $account_id, "priority" => 1], "triggered_id" => null, "triggered_date" => null, "start_date" => date('Y-m-d H:i:s'), "time_available_date_changed" => $time_available_date_changed], "checker");
            } else if ($this->event_type == "paid-update") {
                $this->generateControllerTask(["account_id" => $account_id], "update-paid-cookies");
            }

            return null;
        }
    }
}
