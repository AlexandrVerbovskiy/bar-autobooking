<?php

namespace App\Console\Commands;

use App\Models\Account;
use App\Models\StaticModel;
use App\Models\Statistic;
use Illuminate\Support\Facades\DB;

trait FindDateTrait
{
    private $curlHeaders = [];
    private $cutlToken = "";
    private $site_link = "https://ais.usvisa-info.com";
    private $suspicion_ban = false;
    private $userAgent = "User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/109.0.0.0 Safari/537.36";
    private $chat_id_dev = "-1001716757706";
    private $chat_id_main = '-1001530246231';
    private $send_message_link = "https://api.telegram.org/bot5878051876:AAFPUbc21So8OP7HFhqYagLadizacrCBSzc/sendMessage";

    private $curl_arr = array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 0,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1
    );

    private function curlGetArrOptions()
    {
        $arr = $this->curl_arr;
        $arr[CURLOPT_CUSTOMREQUEST] = 'GET';
        return $arr;
    }

    private function curlPostArrOptions()
    {
        $arr = $this->curl_arr;
        $arr[CURLOPT_CUSTOMREQUEST] = 'POST';
        return $arr;
    }

    public function curlResponseHeaderCallback($ch, $headerLine)
    {
        if (strpos($headerLine, ': ') !== false) {
            if (strpos($headerLine, 'Set-Cookie') !== false) {
                $str = explode('Set-Cookie: ', $headerLine);
                $str[0] = 'Set-Cookie';
                $str[1] = "_yatri_session=" . explode('_yatri_session=', $str[1])[1];
                $str[1] = explode('; ', $str[1])[0];
            } else {
                $str = explode(': ', $headerLine);
            }
            if (!isset($this->curlHeaders[$str[0]])) {
                $this->curlHeaders[$str[0]] = trim($str[1]);
            } else {
                if (!is_array($this->curlHeaders[$str[0]])) {
                    $this->curlHeaders[$str[0]] = [$this->curlHeaders[$str[0]]];
                }
                $this->curlHeaders[$str[0]] = trim($str[1]);
            }
        }

        return strlen($headerLine);
    }

    public function onFindNewDate($account, $date)
    {
        $prev_date = $account->finded_date;
        $account->finded_date = $date;
        $account->save();
        return $prev_date;
    }

    public function hasCookie()
    {
        if (isset($this->curlHeaders['Set-Cookie'])) {
            if ($this->curlHeaders['Set-Cookie'] != '') {
                return true;
            } else {
                return false;
            }
        } else {
            return false;
        }
    }

    private function sendMessageBotBase($message, $chat_id)
    {
        $message = urlencode($message);
        $curl = curl_init();
        $curl_array = $this->curlGetArrOptions();
        $curl_array[CURLOPT_URL] = $this->send_message_link . "?chat_id=$chat_id&text=$message";
        curl_setopt_array($curl, $curl_array);
        $response = curl_exec($curl);
        curl_close($curl);
    }

    private function sendMessageBot($message)
    {
        $this->sendMessageBotBase($message, $this->chat_id_dev);
        $this->sendMessageBotBase($message, $this->chat_id_main);
    }

    private function sendMessageDevBot($message)
    {
        $this->sendMessageBotBase($message, $this->chat_id_dev);
    }

    private function sendMessageUserBot($message)
    {
        var_dump("sended to user", $message);
        $this->sendMessageBotBase($message, $this->chat_id_main);
    }

    private function parseToken($response)
    {
        $token = explode('<meta name="csrf-token" content="', $response)[1];
        $token = explode('" />', $token)[0];
        $this->cutlToken = $token;
        return $token;
    }

    private function dateFromDateObj($date)
    {
        $res = str_replace('-', '/', $date);
        $res = strtotime($res);
        return $res;
    }

    private function curlGet($url, $cookie = null, $token = null)
    {
        $headers = [];
        $headers[] = $this->userAgent;

        if (isset($cookie)) $headers[] = "Cookie: $cookie";
        if (isset($token)) $headers[] = "X-CSRF-Token: $token";

        $curl_array = $this->curlGetArrOptions();
        $curl_array[CURLOPT_URL] = $url;
        $curl_array[CURLOPT_HEADERFUNCTION] = array($this, "curlResponseHeaderCallback");
        $curl_array[CURLOPT_HTTPHEADER] = $headers;

        $this->curlHeaders = [];
        $curl = curl_init();

        curl_setopt_array($curl, $curl_array);

        $response = curl_exec($curl);
        curl_close($curl);

        if (!$response) {
            var_dump(curl_error($curl), curl_errno($curl));
        }

        return $response;
    }

    public function signInFormInfo()
    {
        $response = $this->curlGet('https://ais.usvisa-info.com/en-il/niv/users/sign_in');
        if (!str_contains($response, '<meta name="csrf-token" content="')) return false;

        $token = $this->parseToken($response);
        if ($this->hasCookie() && isset($token)) return ['cookie' => $this->curlHeaders['Set-Cookie'], 'token' => $token];
        return false;
    }

    public function signIn($cookie, $token, $email, $password)
    {
        $curl = curl_init();
        $this->curlHeaders = [];

        $curl_array = $this->curlPostArrOptions();
        $curl_array[CURLOPT_URL] = 'https://ais.usvisa-info.com/en-il/niv/users/sign_in';
        $curl_array[CURLOPT_HEADERFUNCTION] = array($this, "curlResponseHeaderCallback");
        $curl_array[CURLOPT_HEADER] = 1;
        $curl_array[CURLOPT_POSTFIELDS] = "utf8=%E2%9C%93&user%5Bemail%5D=$email&user%5Bpassword%5D=$password&commit=Sign%20In&policy_confirmed=1";
        $curl_array[CURLOPT_HTTPHEADER] = array(
            'Content-Type: application/x-www-form-urlencoded; charset=UTF-8',
            "Cookie: $cookie",
            'x-csrf-token: ' . $token,
            'Connection: keep-alive',
            $this->userAgent);

        curl_setopt_array($curl, $curl_array);
        $response = curl_exec($curl);
        curl_close($curl);

        if (str_contains($response, 'window.location.pathname') && $this->hasCookie())
            return ["cookie" => $this->curlHeaders['Set-Cookie']];
        return false;
    }

    public function accountPageInfo($cookie)
    {
        $response = $this->curlGet('https://ais.usvisa-info.com/en-il/niv/account', $cookie);

        if (!str_contains($response, 'application attend_appointment card success') &&
            !str_contains($response, 'alert application card needs_payment')) return false;

        $filtered_date = null;

        if (str_contains($response, 'application attend_appointment card success')) {
            $link = explode('application attend_appointment card success', $response)[1];

            $date_string = explode('consular-appt', $response)[1];
            $date_string = explode('</strong>', $date_string)[1];
            $date_string = explode('<a', $date_string)[0];
            $date_parts = explode(' ', $date_string);

            if (count($date_parts) > 4) {
                $filtered_date = explode(',', $date_parts[0])[0] . ' ' . explode(',', $date_parts[1])[0] . ' ' . explode(',', $date_parts[2])[0] . ' ' . explode(',', $date_parts[3])[0];
                $filtered_date = date("Y-m-d H:i:s", strtotime($filtered_date));
            }
            $paid = true;
        }
        else if (str_contains($response, 'alert application card needs_payment')) {
            $link = explode('alert application card needs_payment', $response)[1];
            $paid = false;
        }

        $link = explode('">Continue', $link)[0];
        $link = explode('<a class="button primary small" href="', $link)[1];


        if ($this->hasCookie()) return ["cookie" => $this->curlHeaders["Set-Cookie"], "appointment_time" => $filtered_date, "link" => $link, "paid" => $paid];
        return false;
    }

    public function continueActionInfo($cookie, $link)
    {
        $response = $this->curlGet($this->site_link . $link, $cookie);

        if (!str_contains($response, '">Reschedule Appointment</a>')) return false;

        $link = explode('">Reschedule Appointment</a>', $response)[0];
        $link = explode('<p>Change the date and/or time of any existing appointments.</p>', $link)[1];
        $link = explode('href="', $link)[1];

        if ($this->hasCookie()) return ["cookie" => $this->curlHeaders["Set-Cookie"], "link" => $link];
        return false;
    }

    public function unpaidContinueActionInfo($cookie, $link)
    {
        $response = $this->curlGet($this->site_link . $link, $cookie);

        if (!str_contains($response, '">Pay Visa Fee</a>')) return false;

        $link = explode('">Pay Visa Fee</a>', $response)[0];
        $link = explode('<p>Pay the required visa application fee.</p>', $link)[1];
        $link = explode('href="', $link)[1];

        if ($this->hasCookie()) return ["cookie" => $this->curlHeaders["Set-Cookie"], "link" => $link];
        return false;
    }

    public function paymentPageInfo($cookie, $link)
    {
        $response = $this->curlGet($this->site_link . $link, $cookie);

        if (!str_contains($response, "First Available Appointments")) return false;

        $dates = explode("First Available Appointments", $response)[1];
        $dates = explode("<table class='for-layout'>", $dates)[1];
        $dates = explode("</table>", $dates)[0];
        $dates = explode("</tr>", $dates);

        $parsed_dates = [];
        foreach ($dates as $date) {
            if (str_contains($date, "<tr>")) {
                $date = explode("<tr>", $date)[1];
                $date = explode("</tr>", $date)[0];

                $tds = explode("</td>", $date);
                $td_key = explode('>', $tds[0])[1];
                $td_value = explode('>', $tds[1])[1];
                $td_value = trim($td_value);

                if ($td_value != 'No Appointments Available') {
                    $parsed_dates[$td_key] = date("Y-m-d", strtotime($td_value));
                }
            }
        }

        $keys = array_keys($parsed_dates);
        if (count($keys) < 1) return "banned";

        $base_city = 'Tel Aviv';
        if (in_array($base_city, $keys) && strtotime($parsed_dates[$base_city]) < strtotime("+1 month")) {
            $first_date = $parsed_dates[$base_city];
        } else {
            $temp = array();
            foreach ($parsed_dates as $key => $value) {
                $temp[$key] = date(strtotime($value));
            }
            array_multisort($temp, SORT_ASC, $parsed_dates);

            $new_keys = array_keys($parsed_dates);
            $first_date = $parsed_dates[$new_keys[0]];
        }

        if ($this->hasCookie()) return ["cookie" => $this->curlHeaders["Set-Cookie"], 'date' => $first_date];
        return false;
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

        return ["date" => $fifthResult['date']];
    }

    public function preappointmentForm($response, $cookie)
    {
        if (!$cookie || !str_contains($response, 'form action="')) return false;

        $link = explode('form action="', $response)[1];
        $link = explode('"', $link)[0];

        $dop_url = '?utf8=%E2%9C%93';
        $inputs = explode('<input type="checkbox" name="applicants[]" id="applicants_" value="', $response);

        foreach ($inputs as $input) {
            if (str_contains($input, 'checked="checked"')) {
                $input_id = explode('"', $input)[0];
                $dop_url .= '&applicants%5B%5D=' . $input_id;
            }
        }

        $dop_url .= '&confirmed_limit_message=1&commit=Continue';

        $response = $this->curlGet($this->site_link . $link . $dop_url, $cookie);
        if ($this->hasCookie()) return $response;
        return false;
    }

    public function appointmentPageInfo($cookie, $link)
    {
        $response = $this->curlGet($this->site_link . $link, $cookie);

        if (str_contains($response, 'method="get"')) {
            $response = $this->preappointmentForm($response, $this->curlHeaders["Set-Cookie"]);
            if (!$response) return false;
        }

        if (!str_contains($response, 'id="appointments_consulate_appointment_facility_id" class="required">')) return false;

        if (!str_contains($response, 'id="appointments_consulate_appointment_facility_id" class="required">')) return false;

        $country_id = explode('id="appointments_consulate_appointment_facility_id" class="required">', $response)[1];
        $country_id = explode('selected="selected" value="', $country_id)[1];
        $country_id = explode('"', $country_id)[0];
        $token = explode('name="authenticity_token" value="', $response)[1];
        $token = explode('"', $token)[0];
        if ($this->hasCookie()) return ["cookie" => $this->curlHeaders["Set-Cookie"], "country_id" => $country_id, 'token' => $token];
        return false;
    }

    public function freeDays($cookie, $parent_link, $id, $token)
    {
        $url = $this->site_link . $parent_link . '/days/' . $id . '.json?appointments[expedite]=false';
        $response = $this->curlGet($url, $cookie, $token);
        $days = json_decode($response);
        if ($this->hasCookie()) return ["cookie" => $this->curlHeaders["Set-Cookie"], "days" => $days];
        return false;
    }

    public function freeDayFreeTimes($cookie, $parent_link, $id, $day, $token)
    {
        $url = $this->site_link . $parent_link . '/times/' . $id . '.json?date=' . $day . '&appointments[expedite]=false';
        $response = $this->curlGet($url, $cookie, $token);
        $times = json_decode($response);
        if ($this->hasCookie()) return ["cookie" => $this->curlHeaders["Set-Cookie"], "times" => $times];
        return false;
    }

    public function findFirstFreeDay($cookie, $link, $country_id, $days, $token)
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

            $times_result = $this->freeDayFreeTimes($cookie, $link, $country_id, date('Y-m-d', $res_day), $token);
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

    public function paidUsersAlgorithm($cookie, $link)
    {
        $fourthResult = $this->continueActionInfo($cookie, $link);
        if (!$fourthResult)
            return ["error" => true, "page" => "continue_action_info"];

        $main_link = $fourthResult['link'];
        $fifthResult = $this->appointmentPageInfo($fourthResult['cookie'], $main_link);
        if (!$fifthResult)
            return ["error" => true, "page" => "appointment_page_info"];

        $actual_country_id = $fifthResult['country_id'];
        $sixthResult = $this->freeDays($fifthResult['cookie'], $main_link, $actual_country_id, $fifthResult['token']);
        if (!$sixthResult)
            return ["error" => true, "page" => "free_days"];

        $finded = $this->findFirstFreeDay($sixthResult['cookie'], $main_link, $actual_country_id, $sixthResult['days'], $fifthResult['token']);
        if (!$finded) {
            return ["error" => true, "banned" => true];
        } else {
            $lower_time = $finded['times'][0];

            foreach ($finded['times'] as $time) {
                $parts = explode(":", $time);
                $minutes = intval($parts[0]) * 60 + intval($parts[1]);

                $lower_parts = explode(":", $lower_time);
                $lower_minutes = intval($lower_parts[0]) * 60 + intval($lower_parts[1]);

                if ($lower_minutes > $minutes) {
                    $lower_time = $time;
                }
            }

            $new_url = explode('/times', $main_link)[0];
            $finded_date = $finded['day'] . " " . $lower_time;

            return ["date" => $finded_date, 'cookie' => $finded['cookie'], 'link' => $this->site_link . $new_url, $finded['day'], 'time' => $lower_time, 'country_id' => $actual_country_id, 'token' => $fifthResult['token']];
        }
    }

    public function findDateMainAlgorythm($res, $account)
    {
        $type = "paid";
        if ($res['paid']) {
            $finded_res = $this->paidUsersAlgorithm($res['cookie'], $res['link']);
        } else {
            $finded_res = $this->unpaidUsersAlgorithm($res['cookie'], $res['link']);
            $type = "unpaid";
        }

        if ($type == "unpaid") {
            if (array_key_exists("banned", $finded_res) && $finded_res['banned'])
                return ["error" => true, 'type'=>'unpaid',  'action_type' => "blocked", "message" => "For USER $account->email which is UNPAID for BOOKING status the site status is BLOCKED or HAS NO AVAILABLE DATE"];
        } else {
            if (array_key_exists("banned", $finded_res) && $finded_res['banned'])
                return ["error" => true, 'type'=>'paid', 'action_type' => "blocked", "message" => "For USER $account->email which is Paid for BOOKING status the site status is BLOCKED"];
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

        $res = $this->findDateMainAlgorythm($thirdResult, $account);
        return $res;
    }

    public function saveNewDate($cookie, $link, $date, $time, $country_id, $token)
    {
        $curl = curl_init();
        $this->curlHeaders = [];

        $data = array(
            "utf8" => "%E2%9C%93",
            "authenticity_token" => $token,
            "confirmed_limit_message" => "1",
            "use_consulate_appointment_capacity" => "true",
            "appointments[consulate_appointment][facility_id]" => $country_id,
            "appointments[consulate_appointment][date]" => $date,
            "appointments[consulate_appointment][time]" => $time
        );


        curl_setopt_array($curl, array(
            CURLOPT_URL => $link,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => http_build_query($data),
            CURLOPT_HTTPHEADER => array(
                'Content-Type: application/x-www-form-urlencoded; charset=UTF-8',
            ),
            CURLOPT_HEADER => 1,
            CURLOPT_HTTPHEADER => array(
                "Accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,image/apng,*/*;q=0.8,application/signed-exchange;v=b3;q=0.9",
                "Content-Type: application/x-www-form-urlencoded",
                "Cookie: $cookie;",
                $this->userAgent
            )
        ));

        $response = curl_exec($curl);

        curl_close($curl);
    }

    public function main($account)
    {
        $res = $this->siteActions($account);

        if (array_key_exists('res', $res) && array_key_exists('appointment_time', $res['res'])){
            $account->appointment_time = $res['res']['appointment_time'];
        }
        $account->paid_type = $res['type'];
        $account->save();

        if(array_key_exists("error", $res) && !array_key_exists("action_type", $res)) $res['action_type'] = null;
        if (array_key_exists("error", $res) && $res["error"]) return ["error" => true, "action_type" => $res['action_type'], "type" => $res['type'], "message" => $res['message']];
        if (!array_key_exists('res', $res)) return ["error" => false];

        $finded_date = $res['res']['date'];
        if (!is_null($account->finded_date) && (strtotime($finded_date) >= strtotime($account->finded_date))) return ["error" => false, 'new_date' => $finded_date];
        if (strtotime($account->date) < strtotime($finded_date)) return ["error" => false, 'new_date' => $finded_date];

        $date = $this->onFindNewDate($account, $finded_date);

        if (!is_null($date))
            return ["error" => false, 'new_date' => $finded_date, "message" => "For user \"$account->email\" with " . strtoupper($res['type']) . " status which is for NOTIFICATIONS with TARGET date \"$account->date\" was found new EARLIER date as \"$finded_date\". Previous: $date"];
        if ($res['type'] == "unpaid")
            return ["error" => false, 'new_date' => $finded_date, "message" => "For user \"$account->email\" with UNPAID type with TARGET date \"$account->date\" was found new EARLIER date as \"$finded_date\""];

        if (!$account->booked) {
            $account->booked = true;
            $account->save();
            $this->saveNewDate($res['res']['cookie'], $res['res']['link'], $res['res']['date'], $res['res']['time'], $res['res']['country_id'], $res['res']['token']);
            return ["error" => false, "booked" => true, "message" => "For user \"$account->email\" with PAYED type and status BOOKING for TARGET date as \"$account->date\" was made a BOOKING for EARILER date \"$finded_date\" and this user has been changed his status to NOTIFICATIONS"];
        } else {
            return ["error" => false, 'new_date' => $finded_date, "message" => "For user \"$account->email\" with PAYED type which is for NOTIFICATIONS with TARGET date \"$account->date\" was found new EARLIER date as \"$finded_date\""];
        }
    }

    public function bookFirstPayedUserWithDateBefore($date, $maxCountRequest)
    {
        $accounts = DB::table('accounts')
            ->whereRaw("count_requests < $maxCountRequest AND count_blocked < 2 AND booked=0 AND paid_type = 'paid' AND date > '$date' AND (finded_date is null or finded_date > '$date')")
            ->orderByRaw('ISNULL(priority), priority ASC')
            ->get();



        foreach ($accounts as $obj_account) {
            $this->sendMessageDevBot("User $obj_account->email was checked by bot for date $date");
            $account = Account::where("id", $obj_account->id)->first();
            $res = $this->main($account);

            if (is_null($account->time_prev_reset_request_count)) $account->time_prev_reset_request_count = date('Y-m-d H:i:s');

            $this->changeUserStatusByRes($res, $account, $maxCountRequest);

            if($account->count_blocked>=2){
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
    }

    private function getFirstAccount()
    {
        return Account::whereRaw("(next_start_time is NULL or next_start_time < now()) AND (avoid = false or (avoid = true AND (paid_type is null or paid_type='unpredictable')))")->first();
    }

    private function setActiveAccount($account)
    {
        $session_time = StaticModel::where("key", "Session time")->first()->value;
        $account->active_now = true;
        $account->start_activity = date("Y-m-d H:i:s");
        $account->finish_activity = date('Y-m-d H:i:s', strtotime("+$session_time minutes"));
        $account->save();
    }

    private function defaultBlockedSessionTime()
    {
        $accounts_count = Account::where("id", ">", "-1")->count();
        $session_time = StaticModel::where("key", "Session time")->first()->value;
        $blocked_account_duration = ($accounts_count - 1) * $session_time;
        $next_time = strtotime("+$blocked_account_duration minutes");
        return $next_time;
    }

    private function changeActiveAccount($account, $next_time = null)
    {
        if (is_null($next_time)) $next_time = $this->defaultBlockedSessionTime();
        $account->next_start_time = date('Y-m-d H:i:s', $next_time);
        $account->finish_activity = date('Y-m-d H:i:s');
        $account->active_now = false;
        $account->save();
        $next_account = Account::whereRaw("(next_start_time is NULL OR next_start_time < now() AND id >$account->id) AND (avoid = false or( avoid = true AND (paid_type is null or paid_type='unpredictable')))")->first();

        if($next_account) var_dump("2:",$next_account->id);

        if (!$next_account) {
            $next_account = $this->getFirstAccount();
            if($next_account) var_dump("1:", $next_account->id);
            if (!$next_account) return false;
        }

        $this->sendMessageDevBot("User changed from $account->email to $next_account->email");
        $this->setActiveAccount($next_account);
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

    public function base($account)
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
            var_dump($account->id);
            $changed = false;

            if (!$account->fetching_now) {
                $account->fetching_now = true;

                if (is_null($account->time_prev_reset_request_count)) $account->time_prev_reset_request_count = date('Y-m-d H:i:s');

                $account->save();
                $res = $this->main($account);

                var_dump("test", $res);

                if (!$res["error"] && array_key_exists("message", $res)) $this->sendMessageBot($res["message"]);
                if (array_key_exists("new_date", $res)) $this->bookFirstPayedUserWithDateBefore($res["new_date"], $maxCountRequests);

                $account->fetching_now = false;
                $changed = $this->changeUserStatusByRes($res, $account, $maxCountRequests, true) ? true : $changed;
            }

            if (!$changed && $account->finish_activity < date('Y-m-d H:i:s', strtotime("+15 second"))) $this->changeActiveAccount($account);
            return true;
        }catch(\Exception $e){
            $account->fetching_now = false;
            $account->save();
        }
    }
}
