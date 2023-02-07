<?php

namespace App\Console\Commands;

use App\Models\Account;
use App\Models\StaticModel;
use App\Models\Statistic;

trait FindDateTrait
{
    public $curlHeaders = [];
    public $cutlToken = "";
    public $site_link = "https://ais.usvisa-info.com";
    public $suspicion_ban = false;

    private function send_message_bot_base($message, $chat_id)
    {
        $curl = curl_init();

        curl_setopt_array($curl, array(
            CURLOPT_URL => "https://api.telegram.org/bot5878051876:AAFPUbc21So8OP7HFhqYagLadizacrCBSzc/sendMessage?chat_id=$chat_id&text=$message",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'GET',
        ));

        $response = curl_exec($curl);

        curl_close($curl);
    }

    private function send_message_bot($message)
    {
        $chat_id_dev = "-1001716757706";
        $chat_id_main = '-1001530246231';
        $this->send_message_bot_base($message, $chat_id_dev);
        //$this->send_message_bot_base($message, $chat_id_main);
    }

    private function send_message_dev_bot($message)
    {
        $chat_id_dev = "-1001716757706";
        $this->send_message_bot_base($message, $chat_id_dev);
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

    private function curl_get($url, $cookie = null)
    {
        $headers = [];
        $headers[] = "User-Agent: Mozilla/5.0 (Windows NT 10.0; WOW64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/109.0.0.0 Safari/537.36";

        if (isset($cookie)) $headers[] = "Cookie: $cookie";

        $curl = curl_init();
        $this->curlHeaders = [];
        curl_setopt_array($curl, array(
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HEADERFUNCTION => array($this, "curlResponseHeaderCallback"),
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'GET',
            CURLOPT_HTTPHEADER => $headers
        ));
        $response = curl_exec($curl);
        curl_close($curl);

        if (!$response) {
            var_dump(curl_error($curl), curl_errno($curl));
        }

        return $response;
    }

    public function sign_up_form_info()
    {
        $response = $this->curl_get('https://ais.usvisa-info.com/en-il/niv/users/sign_in');
        if (!str_contains($response, '<meta name="csrf-token" content="')) return false;

        $token = $this->parseToken($response);
        if ($this->hasCookie() && isset($token)) return ['cookie' => $this->curlHeaders['Set-Cookie'], 'token' => $token];
        return false;
    }

    public function sign_up($cookie, $token, $email, $password)
    {
        $curl = curl_init();
        $this->curlHeaders = [];

        curl_setopt_array($curl, array(
            CURLOPT_URL => 'https://ais.usvisa-info.com/en-il/niv/users/sign_in',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_HEADERFUNCTION => array($this, "curlResponseHeaderCallback"),
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => "utf8=%E2%9C%93&user%5Bemail%5D=$email&user%5Bpassword%5D=$password&commit=Sign%20In&policy_confirmed=1",
            CURLOPT_HTTPHEADER => array(
                'Content-Type: application/x-www-form-urlencoded; charset=UTF-8',
            ),
            CURLOPT_HEADER => 1,
            CURLOPT_HTTPHEADER => array(
                "Cookie: $cookie",
                'x-csrf-token: ' . $token,
                'Connection: keep-alive',
                'User-Agent: Mozilla/5.0 (Windows NT 10.0; WOW64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/109.0.0.0 Safari/537.36',
            )
        ));

        $response = curl_exec($curl);

        if (!str_contains($response, 'window.location.pathname')) return false;

        curl_close($curl);

        if ($this->hasCookie()) {
            return ["cookie" => $this->curlHeaders['Set-Cookie']];
        }
        return false;
    }

    public function account_page_info($cookie)
    {
        $response = $this->curl_get('https://ais.usvisa-info.com/en-il/niv/account', $cookie);

        if (!str_contains($response, '">Continue')) return false;

        $link = explode('">Continue', $response)[0];
        $link = explode('<a class="button primary small" href="', $link)[1];

        $paid = true;
        if (str_contains($response, 'Pay Visa Fee')) {
            $paid = false;
        }

        if ($this->hasCookie()) return ["cookie" => $this->curlHeaders["Set-Cookie"], "link" => $link, "paid" => $paid];
        return false;
    }

    public function continue_action_info($cookie, $link)
    {
        $response = $this->curl_get($this->site_link . $link, $cookie);

        if (!str_contains($response, '">Reschedule Appointment</a>')) return false;

        $link = explode('">Reschedule Appointment</a>', $response)[0];
        $link = explode('<p>Change the date and/or time of any existing appointments.</p>', $link)[1];
        $link = explode('href="', $link)[1];

        if ($this->hasCookie()) return ["cookie" => $this->curlHeaders["Set-Cookie"], "link" => $link];
        return false;
    }

    public function unpaid_continue_action_info($cookie, $link)
    {
        $response = $this->curl_get($this->site_link . $link, $cookie);

        if (!str_contains($response, '">Pay Visa Fee</a>')) return false;

        $link = explode('">Pay Visa Fee</a>', $response)[0];
        $link = explode('<p>Pay the required visa application fee.</p>', $link)[1];
        $link = explode('href="', $link)[1];

        if ($this->hasCookie()) return ["cookie" => $this->curlHeaders["Set-Cookie"], "link" => $link];
        return false;
    }

    public function preappointment_form($response, $cookie)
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

        $response = $this->curl_get($this->site_link . $link . $dop_url, $cookie);
        if ($this->hasCookie()) return $response;
        return false;
    }

    public function appointment_page_info($cookie, $link)
    {
        $response = $this->curl_get($this->site_link . $link, $cookie);

        if (str_contains($response, 'method="get"')) {
            $response = $this->preappointment_form($response, $this->curlHeaders["Set-Cookie"]);
            if (!$response) return false;
        }

        if (!str_contains($response, 'id="appointments_consulate_appointment_facility_id" class="required">')) {
            return false;
        }

        if (!str_contains($response, 'id="appointments_consulate_appointment_facility_id" class="required">')) return false;

        $country_id = explode('id="appointments_consulate_appointment_facility_id" class="required">', $response)[1];
        $country_id = explode('selected="selected" value="', $country_id)[1];
        $country_id = explode('"', $country_id)[0];
        $token = explode('name="authenticity_token" value="', $response)[1];
        $token = explode('"', $token)[0];
        if ($this->hasCookie()) return ["cookie" => $this->curlHeaders["Set-Cookie"], "country_id" => $country_id, 'token' => $token];
        return false;
    }

    public function payment_page_info($cookie, $link)
    {
        $response = $this->curl_get($this->site_link . $link, $cookie);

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

    public function free_days($cookie, $parent_link, $id)
    {
        $url = $this->site_link . $parent_link . '/days/' . $id . '.json?appointments[expedite]=false';
        $response = $this->curl_get($url, $cookie);
        $days = json_decode($response);
        if ($this->hasCookie()) return ["cookie" => $this->curlHeaders["Set-Cookie"], "days" => $days];
        return false;
    }

    public function free_day_free_times($cookie, $parent_link, $id, $day)
    {
        $url = $this->site_link . $parent_link . '/times/' . $id . '.json?date=' . $day . '&appointments[expedite]=false';
        var_dump($url);
        $response = $this->curl_get($url, $cookie);
        $times = json_decode($response);
        if ($this->hasCookie()) return ["cookie" => $this->curlHeaders["Set-Cookie"], "times" => $times];
        return false;
    }

    public function find_first_free_day($cookie, $link, $country_id, $days)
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

            $times_result = $this->free_day_free_times($cookie, $link, $country_id, date('Y-m-d', $res_day));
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

    //need to test
    public function save_new_date($cookie, $link, $date, $time, $country_id, $token)
    {
        $curl = curl_init();
        $this->curlHeaders = [];

        curl_setopt_array($curl, array(
            CURLOPT_URL => $this->site_link . $link,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => "utf8=%E2%9C%93&authenticity_token=$token&confirmed_limit_message=1&use_consulate_appointment_capacity=true&appointments%5Bconsulate_appointment%5D%5Bfacility_id%5D=$country_id&appointments%5Bconsulate_appointment%5D%5Bdate%5D=$date&appointments%5Bconsulate_appointment%5D%5Btime%5D=$time",
            CURLOPT_HTTPHEADER => array(
                'Content-Type: application/x-www-form-urlencoded; charset=UTF-8',
            ),
            CURLOPT_HEADER => 1,
            CURLOPT_HTTPHEADER => array(
                "Cookie: $cookie",
                'x-csrf-token: ' . $token,
                'Connection: keep-alive',
                'User-Agent: Mozilla/5.0 (Windows NT 10.0; WOW64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/109.0.0.0 Safari/537.36',
            )
        ));

        $response = curl_exec($curl);

        curl_close($curl);
    }

    public function paid_users_algorithm($cookie, $link)
    {
        $fourthResult = $this->continue_action_info($cookie, $link);
        if (!$fourthResult) {
            var_dump("continue_action_info error");
            $this->send_message_dev_bot("continue_action_info error");
            return false;
        }

        $main_link = $fourthResult['link'];
        $fifthResult = $this->appointment_page_info($fourthResult['cookie'], $main_link);
        if (!$fifthResult) {
            var_dump("appointment_page_info error");
            $this->send_message_dev_bot("appointment_page_info error");
            return false;
        }

        $actual_country_id = $fifthResult['country_id'];
        $sixthResult = $this->free_days($fifthResult['cookie'], $main_link, $actual_country_id);
        if (!$sixthResult) {
            var_dump("free_days error");
            $this->send_message_dev_bot("free_days error");
            return false;
        }

        $finded = $this->find_first_free_day($fifthResult['cookie'], $main_link, $actual_country_id, $sixthResult['days']);

        if (!$finded) {
            var_dump("hasn't any");
            return "banned";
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

            $finded_date = $finded['day'] . " " . $lower_time;

            return $finded_date;

            //var_dump($lower_time);
            //$this->save_new_date($finded['cookie'], $main_link, $finded['day'], $lower_time, $actual_country_id, $fifthResult['token']);
        }
    }

    public function unpaid_users_algorithm($cookie, $link)
    {
        $fourthResult = $this->unpaid_continue_action_info($cookie, $link);
        if (!$fourthResult) {
            var_dump("unpaid_continue_action_info error");
            return false;
        }

        $fifthResult = $this->payment_page_info($fourthResult['cookie'], $fourthResult['link']);
        if (!$fifthResult) {
            var_dump("payment_page_info error");
            return false;
        }

        if ($fifthResult == "banned") {
            var_dump("banned");
            return "banned";
        }

        return $fifthResult['date'];
    }

    private function get_first_account()
    {
        return Account::whereRaw("next_start_time is NULL or next_start_time < now()")->first();
    }

    private function set_active_account($account)
    {
        $session_time = StaticModel::where("key", "Session time")->first()->value;
        $account->active_now = true;
        $account->start_activity = date("Y-m-d H:i:s");
        $account->finish_activity = date('Y-m-d H:i:s', strtotime("+$session_time minutes"));
        $account->save();
    }

    private function change_active_account($account, $next_time = null)
    {
        if (is_null($next_time)) {
            $accounts_count = Account::where("id", ">", "-1")->count();
            $session_time = StaticModel::where("key", "Session time")->first()->value;
            $blocked_account_duration = ($accounts_count - 1) * $session_time;
            $next_time = strtotime("+$blocked_account_duration minutes");
        }

        $account->next_start_time = date('Y-m-d H:i:s', $next_time);
        var_dump( date('Y-m-d H:i:s', $next_time));

        $account->active_now = false;
        $account->save();
        $next_account = Account::whereRaw("next_start_time is NULL OR next_start_time < now() AND id>$account->id")->first();

        if (!$next_account) {
            $next_account = $this->get_first_account();
            if (!$next_account) return false;
        }

        $this->send_message_dev_bot("User changed from $account->email to $next_account->email");
        $this->set_active_account($next_account);
    }

    public function on_find_new_date($account, $date)
    {
        var_dump("ok");
        $prev_date = $account->date;
        $account->date = $date;
        $account->save();
        return $prev_date;
    }

    public function action_aisAuth($account, $statistic)
    {
        $firstResult = $this->sign_up_form_info();
        if (!$firstResult) {
            var_dump("sign_up_form_info error");
            $this->send_message_dev_bot("sign_up_form_info error. Email: $account->email");
            return "Problem with accessing the site (make sure the site is working). User: $account->email";
        }

        $secondResult = $this->sign_up($firstResult['cookie'], $firstResult['token'], $account->email, $account->password);
        if (!$secondResult) {
            var_dump("sign_up error");
            $this->send_message_dev_bot("sign_up error. Email: $account->email");
            return "Problem with accessing the account (make sure that the login and password match). User: $account->email";
        }

        $thirdResult = $this->account_page_info($secondResult['cookie']);
        if (!$thirdResult) {
            var_dump("account_page_info error");
            $this->send_message_dev_bot("account_page_info error. Email: $account->email");
            return "Problem with accessing the site (make sure the site is working). User: $account->email";
        }

        $type="paid";
        if ($thirdResult['paid']) {
            var_dump("paid");
            $finded_date = $this->paid_users_algorithm($thirdResult['cookie'], $thirdResult['link']);
        } else {
            $finded_date = $this->unpaid_users_algorithm($thirdResult['cookie'], $thirdResult['link']);
            $type="unpaid";
            if ($finded_date == "banned") {
                var_dump("user unpaid hasn't any dates");
                $this->send_message_dev_bot("user unpaid hasn't any dates. Email: $account->email");
                //$finded_date = false;
            }
        }

        if (!$finded_date) return false;

        if ($finded_date == "banned") {
            var_dump("banned");
            //$this->change_active_account($account);
            $hours = StaticModel::where("key", "Timeout for a blocked account")->first()->value;
            if($type=="unpaid"){
                $this->send_message_dev_bot("For unpaid user $account->email no dates available");
                return "For user $account->email no dates available - 2nd time. User will wait for $hours hours!";
            }else{
                $this->send_message_dev_bot("Paid user $account->email is blocked");
                return "User $account->email is blocked - 2nd time. User will wait for $hours hours!";
            }
        }

        if (strtotime($account->date) > strtotime($finded_date)) {
            $date = $this->on_find_new_date($account, $finded_date);
            return "A new date of \"$finded_date\" was found for user with email \"$account->email\". Previous: $date";
        } else {
            var_dump($account->date, $finded_date);
            var_dump("doen't need to update");
        }
        return false;
    }

    public function main($account = null)
    {
        if (is_null($account)) {
            $account = Account::where("active_now", true)->first();
            if (!$account) {
                $account = $this->get_first_account();
                if (!$account) return false;
                $this->set_active_account($account);
            }
        }

        var_dump($account->id);

        if (!$account->fetching_now) {
            $account->fetching_now = true;

            if (is_null($account->time_prev_reset_request_count)) {
                $account->time_prev_reset_request_count = date('Y-m-d H:i:s');
            }

            $statistic = Statistic::where("id", ">", "-1")->firstOrNew();
            $account->save();
            $res = $this->action_aisAuth($account, $statistic);
            $account->fetching_now = false;

            if ($res) {
                if (str_contains($res, "Problem with accessing the")) {
                    $this->change_active_account($account);
                    $statistic->count_blocked = $statistic->count_blocked + 1;
                    if ($statistic->count_blocked >= 10 || $statistic->count_blocked >= Account::where("id", ">", "-1")->count()) {
                        $statistic->unblocked_time = date('Y-m-d H:i:s', strtotime('+10 minute'));
                        $this->send_message_dev_bot("It looks like the site is down, if not please report the error to the developer");
                    }
                } else {
                    if (!str_contains($res, "User will wait for")) {
                        $statistic->count_blocked = 0;
                        $account->count_blocked = 0;

                        $this->send_message_bot($res);
                    } else {
                        $block_time = StaticModel::where("key", "Timeout for a blocked account")->first()->value;
                        $account->count_blocked++;

                        if ($account->count_blocked >= 2) {
                            $this->change_active_account($account, strtotime("+$block_time hour"));
                        }else{
                            $this->suspicion_ban = true;
                        }

                    }
                }
                if (!$this->suspicion_ban) {
                    $this->send_message_dev_bot($res);
                }
            } else {
                $account->count_blocked = 0;
                $statistic->count_blocked = 0;
            }

            $account->count_requests++;

            var_dump('res', $account->count_requests);

            if (!$res && $account->count_requests >= intval(StaticModel::where("key", "Max count requests")->first()->value)) {
                $block_time = random_int(1, 3);
                $this->send_message_dev_bot("User $account->email spend all hour requests. User will wait for $block_time hours!");
                $this->change_active_account($account, strtotime("+$block_time hour"));
            }

            $account->save();
            $statistic->save();
        }

        if ($account->finish_activity < date('Y-m-d H:i:s', strtotime("+15 second"))) {
            $this->change_active_account($account);
        }
        return true;
    }
}
