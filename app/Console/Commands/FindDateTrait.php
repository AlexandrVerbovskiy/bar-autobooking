<?php

namespace App\Console\Commands;

use App\Models\Account;
use App\Models\StaticModel;

trait FindDateTrait
{
    public $curlHeaders = [];
    public $cutlToken = "";
    public $site_link = "https://ais.usvisa-info.com";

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
        return $response;
    }

    public function sign_up_form_info()
    {
        $response = $this->curl_get('https://ais.usvisa-info.com/en-il/niv/users/sign_in');
        $token = $this->parseToken($response);
        if ($this->hasCookie() && isset($token)) return ['cookie' => $this->curlHeaders['Set-Cookie'], 'token' => $token];
        return false;
    }

    public function sign_up($cookie, $token, $email, $password)
    {
        //$password = '21249384';
        //$email = 'anael5342%40gmail.com';
        //$password = '0544347444';
        //$email = 'Omerkahana15@gmail.com';
        //$email = 'ek@efi-kohani.co.il';
        //$password = '313547176';
        //$email = 'lincohen240701@gmail.com';
        //$password = '211539564';
        //$email = 'malidayan2512@gmail.com';
        //$password = '033356387';
        //$email = 'shellymoalem@gmail.com';
        //$password = 'Shelly1999';
        //$email = 'tamarunger111@gmail.com';
        //$password = 'Aa123456!';
        //$email = 'timor@shalem-law.co.il';
        //$password = '031698863';
        //$email = 'yuval.shushan@gmail.com';
        //$password = '029352325';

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
        $link = explode('">Continue', $response)[0];
        $link = explode('<a class="button primary small" href="', $link)[1];
        if ($this->hasCookie()) return ["cookie" => $this->curlHeaders["Set-Cookie"], "link" => $link];
        return false;
    }

    public function continue_action_info($cookie, $link)
    {
        $response = $this->curl_get($this->site_link . $link, $cookie);
        $link = explode('">Reschedule Appointment</a>', $response)[0];
        $link = explode('<p>Change the date and/or time of any existing appointments.</p>', $link)[1];
        $link = explode('href="', $link)[1];
        if ($this->hasCookie()) return ["cookie" => $this->curlHeaders["Set-Cookie"], "link" => $link];
        return false;
    }

    public function preappointment_form($response, $cookie)
    {
        if (!$cookie) return false;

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
        $country_id = explode('id="appointments_consulate_appointment_facility_id" class="required">', $response)[1];
        $country_id = explode('selected="selected" value="', $country_id)[1];
        $country_id = explode('"', $country_id)[0];
        $token = explode('name="authenticity_token" value="', $response)[1];
        $token = explode('"', $token)[0];
        if ($this->hasCookie()) return ["cookie" => $this->curlHeaders["Set-Cookie"], "country_id" => $country_id, 'token' => $token];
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

    public function action_aisAuth($account)
    {
        $firstResult = $this->sign_up_form_info();
        if (!$firstResult) return;
        $secondResult = $this->sign_up($firstResult['cookie'], $firstResult['token'], $account->email, $account->password);
        if (!$secondResult) return;
        $thirdResult = $this->account_page_info($secondResult['cookie']);
        if (!$thirdResult) return;
        $fourthResult = $this->continue_action_info($thirdResult['cookie'], $thirdResult['link']);
        if (!$fourthResult) return;

        $main_link = $fourthResult['link'];
        $fifthResult = $this->appointment_page_info($fourthResult['cookie'], $main_link);
        if (!$fifthResult) return;
        $actual_country_id = $fifthResult['country_id'];
        $sixthResult = $this->free_days($fifthResult['cookie'], $main_link, $actual_country_id);
        if (!$sixthResult) return;

        $finded = $this->find_first_free_day($fifthResult['cookie'], $main_link, $actual_country_id, $sixthResult['days']);

        if (!$finded) {
            var_dump("hasn't any");
            return;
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

            if (strtotime($account['date']) > strtotime($finded_date)) {
                var_dump($account['date'], $account['email'], $account['password']);
                var_dump($finded['cookie']);
                var_dump($main_link);
                var_dump($finded['day']);
                var_dump($lower_time);
                var_dump($actual_country_id);
                var_dump($fifthResult['token']);
            } else {
                var_dump("doen't need to update");
            }


            //var_dump($lower_time);
            //$this->save_new_date($finded['cookie'], $main_link, $finded['day'], $lower_time, $actual_country_id, $fifthResult['token']);
        }
    }

    public function main()
    {
        function get_first_account()
        {
            $block_time = StaticModel::where("key", "Timeout for a blocked account")->first()->value;
            return Account::whereRaw("finish_activity is NULL or date_add(finish_activity,interval $block_time hour)<now()")->first();
        }

        function set_active_account($account)
        {
            $session_time = StaticModel::where("key", "Session time")->first()->value;
            $account->active_now = true;
            $account->start_activity = date("Y-m-d H:i:s");
            $account->finish_activity = date('Y-m-d H:i:s', strtotime("+$session_time minutes"));
            $account->save();
        }

        $account = Account::where("active_now", true)->first();
        if (!$account) {
            $account = get_first_account();
            if (!$account) return false;
            set_active_account($account);
        }

        var_dump($account->id);

        if (!$account->fetching_now) {
            $account->fetching_now = true;
            $account->save();
            // $this->action_aisAuth($account)
            //$account->fetching_now=false;
            //send message to bot
        }

        $repeated_request = StaticModel::where("key", "Interval of sending requests")->first()->value;
        if ($account->finish_activity < date('Y-m-d H:i:s', strtotime("+$repeated_request minutes"))) {

            $account->active_now = false;
            $account->save();
            $next_account = Account::where("id", '>', $account->id)->first();

            if (!$next_account) {
                $next_account = get_first_account();
                if (!$next_account) return false;
            }

            set_active_account($next_account);
        }
    }
}
