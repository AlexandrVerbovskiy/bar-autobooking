<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class TestCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:test';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';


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

    private function dateFromDateObj($date){
        $res = str_replace('-', '/',$date);
        $res = strtotime($res);
        return $res;
    }

    private function getFirstFreeDate($days){
        $res = $days[0]->date;
        $res = $this->dateFromDateObj($res);

        foreach ($days as $day){
            if($day->business_day){
                $actual_day = $this->dateFromDateObj($day->date);
                $res = $res>$actual_day?$actual_day:$res;
            }
        }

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

    public function task1()
    {
        $response = $this->curl_get('https://ais.usvisa-info.com/en-il/niv/users/sign_in');
        $token = $this->parseToken($response);
        if ($this->hasCookie() && isset($token)) return ['cookie' => $this->curlHeaders['Set-Cookie'], 'token' => $token];
        return false;
    }

    public function task2($cookie, $token)
    {
        $password = '0544347444';
        $email = 'Omerkahana15%40gmail.com';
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

        curl_close($curl);

        if ($this->hasCookie()) {
            return ["cookie" => $this->curlHeaders['Set-Cookie']];
        }
        return false;
    }

    public function task3($cookie)
    {
        $response = $this->curl_get('https://ais.usvisa-info.com/en-il/niv/account', $cookie);
        $link = explode('">Continue', $response)[0];
        $link = explode('<a class="button primary small" href="', $link)[1];
        if ($this->hasCookie()) return ["cookie" => $this->curlHeaders["Set-Cookie"], "link" => $link];
        return false;
    }

    public function task4($cookie, $link)
    {
        $response = $this->curl_get($this->site_link . $link, $cookie);
        $link = explode('">Reschedule Appointment</a>', $response)[0];
        $link = explode('<p>Change the date and/or time of any existing appointments.</p>', $link)[1];
        $link = explode('href="', $link)[1];
        if ($this->hasCookie()) return ["cookie" => $this->curlHeaders["Set-Cookie"], "link" => $link];
        return false;
    }

    public function task5($cookie, $link)
    {
        $response = $this->curl_get($this->site_link . $link, $cookie);
        $country_id = explode('id="appointments_consulate_appointment_facility_id" class="required">', $response)[1];
        $country_id = explode('selected="selected" value="', $country_id)[1];
        $country_id = explode('"', $country_id)[0];
        if ($this->hasCookie()) return ["cookie" => $this->curlHeaders["Set-Cookie"], "country_id" => $country_id];
        return false;
    }

    public function task6($cookie, $parent_link, $id)
    {
        $url = $this->site_link . $parent_link . '/days/'.$id.'.json?appointments[expedite]=false';
        $response = $this->curl_get($url, $cookie);
        $days = json_decode($response);
        if ($this->hasCookie()) return ["cookie" => $this->curlHeaders["Set-Cookie"], "days" => $days];
        return false;
    }

    public function action_aisAuth()
    {
        $firstResult = $this->task1();
        if (!$firstResult) return;
        $secondResult = $this->task2($firstResult['cookie'], $firstResult['token']);
        if (!$secondResult) return;
        $thirdResult = $this->task3($secondResult['cookie']);
        if (!$thirdResult) return;
        $fourthResult = $this->task4($thirdResult['cookie'], $thirdResult['link']);
        if (!$fourthResult) return;
        $fifthResult = $this->task5($fourthResult['cookie'], $fourthResult['link']);
        if (!$fifthResult) return;
        $sixthResult = $this->task6($fifthResult['cookie'], $fourthResult['link'], $fifthResult['country_id']);
        $first_day = $this->getFirstFreeDate($sixthResult['days']);
        var_dump(date('Y-m-d',$first_day));
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $this->action_aisAuth();
    }
}
